<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Cbt\Concerns\ResolvesCbtScheduleScope;
use App\Http\Controllers\Controller;
use App\Models\Cbt\CbtRecap;
use App\Models\Cbt\CbtSchedule;
use App\Models\SchoolClass;
use App\Models\Ujian\UjianPeriode;
use App\Services\Cbt\ExcelExportService;
use App\Services\Cbt\KatrolService;
use App\Services\Cbt\RecapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapController extends Controller
{
    use ResolvesCbtScheduleScope;

    public function index(Request $request, RecapService $recapService): View
    {
        $schedules = $this->accessibleSchedulesQuery($request)
            ->orderByDesc('start_date')
            ->get();

        $periodes = UjianPeriode::orderByDesc('id')->get();
        $selectedPeriodeId = $request->query('periode_id', $periodes->firstWhere('is_active', true)?->id ?? $periodes->first()?->id);
        $activePeriode = $periodes->firstWhere('id', $selectedPeriodeId);
        $readinessRows = $recapService->buildReadinessMatrix($activePeriode);
        $classes = SchoolClass::ordered()->get();

        $user = $request->user();
        $recapsQuery = CbtRecap::query()
            ->with(['subject', 'ujianJenis', 'teacher.user', 'recappedBy'])
            ->withCount('scores')
            ->orderByDesc('created_at');

        if ($user && $user->isGuru() && ! $user->isAdmin() && ! $user->isPanitiaUjian() && ! $user->isKepala()) {
            $recapsQuery->where('teacher_id', $user->teacher?->id ?? 0);
        }

        $recaps = $recapsQuery->paginate(20)->withQueryString();
        $canCreate = $user && ! $user->isKepala() && ($user->isAdmin() || $user->isPanitiaUjian() || $user->isGuru());
        $canLock = $user && ($user->isAdmin() || $user->isPanitiaUjian());

        return view('cbt.rekap.index', compact(
            'schedules',
            'periodes',
            'activePeriode',
            'readinessRows',
            'classes',
            'recaps',
            'canCreate',
            'canLock'
        ));
    }

    public function leger(Request $request, RecapService $recapService): View
    {
        $periodes = UjianPeriode::orderByDesc('id')->get();
        $selectedPeriodeId = $request->query('periode_id', $periodes->firstWhere('is_active', true)?->id ?? $periodes->first()?->id);
        $activePeriode = $periodes->firstWhere('id', $selectedPeriodeId);

        $classes = SchoolClass::ordered()->get();
        $selectedClassId = $request->filled('school_class_id') ? $request->integer('school_class_id') : $classes->first()?->id;
        $selectedClass = $selectedClassId ? $classes->firstWhere('id', $selectedClassId) : null;

        $source = (string) $request->query('source', 'final');
        if (! in_array($source, ['final', 'raw'], true)) {
            $source = 'final';
        }

        $leger = ($activePeriode && $selectedClass)
            ? $recapService->buildClassLeger($activePeriode, $selectedClass, $source)
            : ['subjects' => [], 'rows' => [], 'summary' => ['student_count' => 0, 'pass_count' => 0, 'class_avg' => 0.0]];

        return view('cbt.rekap.leger', compact(
            'periodes',
            'activePeriode',
            'classes',
            'selectedClass',
            'source',
            'leger'
        ));
    }

    public function exportLeger(Request $request, ExcelExportService $excelExportService): StreamedResponse
    {
        $periode = UjianPeriode::findOrFail($request->integer('ujian_periode_id'));
        $schoolClass = SchoolClass::findOrFail($request->integer('school_class_id'));
        $source = (string) $request->query('source', 'final');

        return $excelExportService->exportClassLeger($periode, $schoolClass, in_array($source, ['final', 'raw'], true) ? $source : 'final');
    }

    public function lockSchedule(Request $request, CbtSchedule $schedule, RecapService $recapService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->isAdmin() || $user->isPanitiaUjian()), 403);

        $recapService->lockSchedule($schedule, $user);

        return back()->with('success', 'Rekap jadwal CBT berhasil dikunci (Final).');
    }

    public function unlockSchedule(Request $request, CbtSchedule $schedule, RecapService $recapService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->isAdmin() || $user->isPanitiaUjian()), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $recapService->unlockSchedule($schedule, $user, trim($validated['reason']));

        return back()->with('success', 'Kunci rekap jadwal CBT berhasil dibuka.');
    }

    public function store(Request $request, RecapService $recapService): RedirectResponse
    {
        $validated = $request->validate([
            'cbt_schedule_id' => ['required', 'integer', 'exists:cbt_schedules,id'],
        ]);

        $schedule = CbtSchedule::query()->with('questionBank')->findOrFail($validated['cbt_schedule_id']);
        $this->authorizeScheduleWrite($request, $schedule);

        $recap = $recapService->createSnapshot($schedule, $request->user());

        return redirect()
            ->route('cbt.manage.rekap.show', $recap)
            ->with('success', 'Snapshot rekap nilai berhasil dibuat.');
    }

    public function show(Request $request, CbtRecap $recap, KatrolService $katrolService): View
    {
        $this->authorizeRecapRead($request, $recap);

        $recap->load(['subject', 'ujianJenis', 'academicYear', 'teacher.user', 'recappedBy', 'scores']);

        $allScores = $recap->scores->sortBy('student_name')->values();
        $groupedByRombel = $allScores
            ->groupBy(fn ($row): string => trim((string) ($row->school_class_name ?: '-')) ?: '-')
            ->sortKeys(SORT_NATURAL | SORT_FLAG_CASE);

        $rombelTabs = $groupedByRombel->map(fn ($items, string $rombelName): array => [
            'name' => $rombelName,
            'count' => $items->count(),
            'summary' => $katrolService->summarize($items),
            'scores' => $items->values(),
        ]);

        $requestedRombel = trim((string) $request->query('rombel', ''));
        $selectedRombel = ($requestedRombel !== '' && $rombelTabs->has($requestedRombel)) ? $requestedRombel : '';

        $displayedGroups = $selectedRombel !== ''
            ? $rombelTabs->only([$selectedRombel])
            : $rombelTabs;

        $katrolSummary = $selectedRombel !== ''
            ? $rombelTabs->get($selectedRombel)['summary']
            : $katrolService->summarize($allScores);

        $totalParticipants = $allScores->count();
        $canWrite = $this->canMutateRecap($request, $recap);

        return view('cbt.rekap.show', compact(
            'recap',
            'katrolSummary',
            'rombelTabs',
            'selectedRombel',
            'displayedGroups',
            'totalParticipants',
            'canWrite'
        ));
    }

    public function katrol(Request $request, CbtRecap $recap, KatrolService $katrolService): RedirectResponse
    {
        abort_unless($this->canMutateRecap($request, $recap), 403);

        $validated = $request->validate([
            'target_min' => ['required', 'numeric', 'min:0', 'max:100'],
            'target_max' => ['required', 'numeric', 'gte:target_min', 'max:100'],
            'rombel' => ['nullable', 'string', 'max:100'],
        ]);

        $rombel = trim((string) ($validated['rombel'] ?? ''));

        $count = $katrolService->applyToRecap(
            $recap,
            (float) $validated['target_min'],
            (float) $validated['target_max'],
            $rombel !== '' ? $rombel : null
        );

        $scopeLabel = $rombel !== '' ? " ({$rombel})" : '';

        return redirect()
            ->route('cbt.manage.rekap.show', array_filter(['recap' => $recap->id, 'rombel' => $rombel !== '' ? $rombel : null]))
            ->with('success', "Berhasil menerapkan katrol nilai rekap{$scopeLabel} pada {$count} peserta.");
    }

    public function export(Request $request, CbtRecap $recap, ExcelExportService $excelExportService): StreamedResponse
    {
        $this->authorizeRecapRead($request, $recap);

        $rombel = trim((string) $request->query('rombel', ''));

        return $excelExportService->exportRecap($recap, $rombel !== '' ? $rombel : null);
    }

    public function destroy(Request $request, CbtRecap $recap, RecapService $recapService): RedirectResponse
    {
        abort_unless($this->canMutateRecap($request, $recap), 403);

        $recapService->deleteRecap($recap);

        return redirect()
            ->route('cbt.manage.rekap.index')
            ->with('success', 'Data rekap nilai berhasil dihapus.');
    }

    private function authorizeRecapRead(Request $request, CbtRecap $recap): void
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        if ($user->isAdmin() || $user->isPanitiaUjian() || $user->isKepala()) {
            return;
        }

        if ($user->isGuru() && $recap->teacher_id === $user->teacher?->id) {
            return;
        }

        abort(403);
    }

    private function canMutateRecap(Request $request, CbtRecap $recap): bool
    {
        $user = $request->user();
        if (! $user || $user->isKepala()) {
            return false;
        }

        if ($user->isAdmin() || $user->isPanitiaUjian()) {
            return true;
        }

        return $user->isGuru() && $recap->teacher_id === $user->teacher?->id;
    }
}
