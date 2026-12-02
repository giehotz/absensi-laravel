<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Cbt\Concerns\ResolvesCbtScheduleScope;
use App\Http\Controllers\Controller;
use App\Models\Cbt\CbtRecap;
use App\Models\Cbt\CbtSchedule;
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

    public function index(Request $request): View
    {
        $schedules = $this->accessibleSchedulesQuery($request)
            ->orderByDesc('start_date')
            ->get();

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

        return view('cbt.rekap.index', compact('schedules', 'recaps', 'canCreate'));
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
        $katrolSummary = $katrolService->summarize($recap->scores);
        $canWrite = $this->canMutateRecap($request, $recap);

        return view('cbt.rekap.show', compact('recap', 'katrolSummary', 'canWrite'));
    }

    public function katrol(Request $request, CbtRecap $recap, KatrolService $katrolService): RedirectResponse
    {
        abort_unless($this->canMutateRecap($request, $recap), 403);

        $validated = $request->validate([
            'target_min' => ['required', 'numeric', 'min:0', 'max:100'],
            'target_max' => ['required', 'numeric', 'gte:target_min', 'max:100'],
        ]);

        $count = $katrolService->applyToRecap(
            $recap,
            (float) $validated['target_min'],
            (float) $validated['target_max']
        );

        return redirect()
            ->route('cbt.manage.rekap.show', $recap)
            ->with('success', "Berhasil menerapkan katrol nilai rekap pada {$count} peserta.");
    }

    public function export(Request $request, CbtRecap $recap, ExcelExportService $excelExportService): StreamedResponse
    {
        $this->authorizeRecapRead($request, $recap);

        return $excelExportService->exportRecap($recap);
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
