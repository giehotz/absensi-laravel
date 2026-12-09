<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Cbt\Concerns\ResolvesCbtScheduleScope;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cbt\FilterRekapRequest;
use App\Models\Cbt\CbtRecap;
use App\Models\Cbt\CbtSchedule;
use App\Models\SchoolClass;
use App\Models\Ujian\UjianPeriode;
use App\Services\Cbt\CbtRekapScopeService;
use App\Services\Cbt\ExcelExportService;
use App\Services\Cbt\KatrolService;
use App\Services\Cbt\RecapService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapController extends Controller
{
    use ResolvesCbtScheduleScope;

    public function index(FilterRekapRequest $request, RecapService $recapService, CbtRekapScopeService $scopeService): View
    {
        $user = $request->user();
        $schedules = $this->accessibleSchedulesQuery($request)
            ->orderByDesc('start_date')
            ->get();

        $periodes = UjianPeriode::orderByDesc('id')->get();
        $selectedPeriodeId = $request->filled('periode_id')
            ? $request->integer('periode_id')
            : ($periodes->firstWhere('is_active', true)?->id ?? $periodes->first()?->id);
        $activePeriode = $periodes->firstWhere('id', $selectedPeriodeId);
        $readinessRows = $scopeService->filterReadinessRows(
            $recapService->buildReadinessMatrix($activePeriode),
            $user
        );

        $subjects = $scopeService->getFilterableSubjects($user);
        $selectedSubjectId = $request->filled('subject_id') ? $request->integer('subject_id') : null;
        $classes = $scopeService->getFilterableClasses($user, $selectedSubjectId);
        $selectedClassId = $request->filled('school_class_id') ? $request->integer('school_class_id') : null;

        $recapsQuery = CbtRecap::query()
            ->with(['subject', 'ujianJenis', 'teacher.user', 'recappedBy'])
            ->orderByDesc('created_at');

        $scopeService->scopeRecapsQuery($recapsQuery, $user);

        if ($selectedSubjectId !== null) {
            if (! $subjects->contains('id', $selectedSubjectId)) {
                $recapsQuery->whereRaw('1 = 0');
            } else {
                $recapsQuery->where('subject_id', $selectedSubjectId);
            }
        }

        if ($selectedClassId !== null) {
            if (! $classes->contains('id', $selectedClassId)) {
                $recapsQuery->whereRaw('1 = 0');
            } else {
                $recapsQuery->whereHas('scores.student', fn (Builder $sq) => $sq->where('school_class_id', $selectedClassId));
            }
        }

        $recaps = $recapsQuery->paginate(20)->withQueryString();
        $visibilityMeta = $scopeService->buildRecapVisibilityMeta($recaps->getCollection(), $user);

        $canCreate = $user && ! $user->isKepala() && ($user->isAdmin() || $user->isPanitiaUjian() || $user->isGuru());
        $canLock = $user && ($user->isAdmin() || $user->isPanitiaUjian());

        return view('cbt.rekap.index', compact(
            'schedules',
            'periodes',
            'activePeriode',
            'selectedPeriodeId',
            'readinessRows',
            'subjects',
            'classes',
            'selectedSubjectId',
            'selectedClassId',
            'recaps',
            'visibilityMeta',
            'canCreate',
            'canLock'
        ));
    }

    public function leger(Request $request, RecapService $recapService, CbtRekapScopeService $scopeService): View
    {
        $periodes = UjianPeriode::orderByDesc('id')->get();
        $selectedPeriodeId = $request->query('periode_id', $periodes->firstWhere('is_active', true)?->id ?? $periodes->first()?->id);
        $activePeriode = $periodes->firstWhere('id', $selectedPeriodeId);

        $classes = $scopeService->getFilterableClasses($request->user());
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

    public function exportLeger(Request $request, ExcelExportService $excelExportService, CbtRekapScopeService $scopeService): StreamedResponse
    {
        $periode = UjianPeriode::findOrFail($request->integer('ujian_periode_id'));
        $schoolClass = SchoolClass::findOrFail($request->integer('school_class_id'));
        abort_unless($scopeService->getFilterableClasses($request->user())->contains('id', $schoolClass->id), 403);
        $source = (string) $request->query('source', 'final');

        return $excelExportService->exportClassLeger($periode, $schoolClass, in_array($source, ['final', 'raw'], true) ? $source : 'final');
    }

    public function lockSchedule(Request $request, CbtSchedule $schedule, RecapService $recapService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ! $user->isKepala() && ($user->isAdmin() || $user->isPanitiaUjian()), 403);

        $recapService->lockSchedule($schedule, $user);

        return $this->redirectAfterLockChange($request, 'Rekap jadwal CBT berhasil dikunci (Final).');
    }

    public function unlockSchedule(Request $request, CbtSchedule $schedule, RecapService $recapService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ! $user->isKepala() && ($user->isAdmin() || $user->isPanitiaUjian()), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'reason.required' => 'Alasan buka kunci wajib diisi.',
            'reason.string' => 'Alasan buka kunci harus berupa teks yang valid.',
            'reason.min' => 'Alasan buka kunci minimal 3 karakter (contoh: Revisi nilai).',
            'reason.max' => 'Alasan buka kunci maksimal 255 karakter.',
        ]);

        $recapService->unlockSchedule($schedule, $user, trim($validated['reason']));

        return $this->redirectAfterLockChange($request, 'Kunci rekap jadwal CBT berhasil dibuka.');
    }

    private function redirectAfterLockChange(Request $request, string $message): RedirectResponse
    {
        $target = trim((string) $request->input('redirect_to', ''));
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $targetHost = $target !== '' ? parse_url($target, PHP_URL_HOST) : null;

        $isSafeLocalUrl = $target !== '' && (
            (str_starts_with($target, '/') && ! str_starts_with($target, '//'))
            || ($appHost && $targetHost && strcasecmp($targetHost, $appHost) === 0)
        );

        return ($isSafeLocalUrl ? redirect($target) : back())->with('success', $message);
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

    public function show(Request $request, CbtRecap $recap, KatrolService $katrolService, CbtRekapScopeService $scopeService): View
    {
        Gate::authorize('view', $recap);

        $recap->load(['subject', 'ujianJenis', 'academicYear', 'teacher.user', 'recappedBy']);

        $allScores = $scopeService
            ->scopeRecapScoresQuery($recap->scores()->getQuery(), $request->user(), $recap)
            ->get()
            ->sortBy('student_name')
            ->values();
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
        $canWrite = Gate::allows('katrol', $recap);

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

    public function katrol(Request $request, CbtRecap $recap, KatrolService $katrolService, CbtRekapScopeService $scopeService): RedirectResponse
    {
        Gate::authorize('katrol', $recap);

        $validated = $request->validate([
            'target_min' => ['required', 'numeric', 'min:0', 'max:100'],
            'target_max' => ['required', 'numeric', 'gte:target_min', 'max:100'],
            'rombel' => ['nullable', 'string', 'max:100'],
        ]);

        $rombel = trim((string) ($validated['rombel'] ?? ''));
        $user = $request->user();
        $allowedClassIds = $scopeService->getAllowedClassIdsForSubject($user, (int) $recap->subject_id);

        if ($rombel !== '' && $allowedClassIds !== null) {
            $allowedClassNames = $scopeService->getAllowedClassNamesForSubject($user, (int) $recap->subject_id);
            abort_unless($allowedClassNames && $allowedClassNames->contains($rombel), 403);
        }

        $count = $katrolService->applyToRecap(
            $recap,
            (float) $validated['target_min'],
            (float) $validated['target_max'],
            $rombel !== '' ? $rombel : null,
            $allowedClassIds
        );

        $scopeLabel = $rombel !== '' ? " ({$rombel})" : '';

        return redirect()
            ->route('cbt.manage.rekap.show', array_filter(['recap' => $recap->id, 'rombel' => $rombel !== '' ? $rombel : null]))
            ->with('success', "Berhasil menerapkan katrol nilai rekap{$scopeLabel} pada {$count} peserta.");
    }

    public function export(Request $request, CbtRecap $recap, ExcelExportService $excelExportService, CbtRekapScopeService $scopeService): StreamedResponse
    {
        Gate::authorize('export', $recap);

        $rombel = trim((string) $request->query('rombel', ''));
        $user = $request->user();
        $allowedClassIds = $scopeService->getAllowedClassIdsForSubject($user, (int) $recap->subject_id);

        if ($rombel !== '' && $allowedClassIds !== null) {
            $allowedClassNames = $scopeService->getAllowedClassNamesForSubject($user, (int) $recap->subject_id);
            abort_unless($allowedClassNames && $allowedClassNames->contains($rombel), 403);
        }

        return $excelExportService->exportRecap($recap, $rombel !== '' ? $rombel : null, $allowedClassIds);
    }

    public function destroy(CbtRecap $recap, RecapService $recapService): RedirectResponse
    {
        Gate::authorize('delete', $recap);

        $recapService->deleteRecap($recap);

        return redirect()
            ->route('cbt.manage.rekap.index')
            ->with('success', 'Data rekap nilai berhasil dihapus.');
    }
}
