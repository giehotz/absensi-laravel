<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Cbt\Concerns\ResolvesCbtScheduleScope;
use App\Http\Controllers\Controller;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentScore;
use App\Models\SchoolClass;
use App\Services\Cbt\ExcelExportService;
use App\Services\Cbt\KatrolService;
use App\Services\Cbt\ScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NilaiController extends Controller
{
    use ResolvesCbtScheduleScope;

    public function index(Request $request, KatrolService $katrolService): View
    {
        $schedules = $this->accessibleSchedulesQuery($request)
            ->orderByDesc('start_date')
            ->get();

        $selectedScheduleId = $request->filled('cbt_schedule_id')
            ? $request->integer('cbt_schedule_id')
            : $schedules->first()?->id;

        $selectedSchedule = $selectedScheduleId
            ? $schedules->firstWhere('id', $selectedScheduleId)
            : null;

        if ($selectedSchedule) {
            $this->authorizeScheduleRead($request, $selectedSchedule);
        }

        $classList = SchoolClass::ordered()->get();
        $selectedClassId = $request->filled('school_class_id') ? $request->integer('school_class_id') : null;
        $search = trim((string) $request->query('search', ''));

        $scores = collect();
        $katrolSummary = [
            'count' => 0,
            'actual_min' => 0.0,
            'actual_max' => 0.0,
            'avg' => 0.0,
        ];
        $canWrite = false;

        if ($selectedSchedule) {
            $allScores = CbtStudentScore::query()
                ->where('cbt_schedule_id', $selectedSchedule->id)
                ->get();
            $katrolSummary = $katrolService->summarize($allScores);

            $scores = CbtStudentScore::query()
                ->with(['student.schoolClass', 'student.user'])
                ->where('cbt_schedule_id', $selectedSchedule->id)
                ->when($selectedClassId, function ($q) use ($selectedClassId): void {
                    $q->whereHas('student', fn ($sq) => $sq->where('school_class_id', $selectedClassId));
                })
                ->when($search !== '', function ($q) use ($search): void {
                    $q->whereHas('student', function ($sq) use ($search): void {
                        $sq->where('nisn', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
                    });
                })
                ->orderByDesc('total_score')
                ->get();

            $canWrite = $this->canMutateSchedule($request, $selectedSchedule);
        }

        return view('cbt.nilai.index', compact(
            'schedules',
            'selectedSchedule',
            'classList',
            'selectedClassId',
            'search',
            'scores',
            'katrolSummary',
            'canWrite'
        ));
    }

    public function recalculate(Request $request, CbtSchedule $schedule, ScoringService $scoringService): RedirectResponse
    {
        $this->authorizeScheduleWrite($request, $schedule);

        $count = $scoringService->recalculateSchedule($schedule);

        return redirect()
            ->route('cbt.manage.nilai.index', ['cbt_schedule_id' => $schedule->id])
            ->with('success', "Berhasil menghitung ulang nilai untuk {$count} peserta.");
    }

    public function katrol(Request $request, CbtSchedule $schedule, KatrolService $katrolService): RedirectResponse
    {
        $this->authorizeScheduleWrite($request, $schedule);

        $validated = $request->validate([
            'target_min' => ['required', 'numeric', 'min:0', 'max:100'],
            'target_max' => ['required', 'numeric', 'gte:target_min', 'max:100'],
        ]);

        $count = $katrolService->applyToSchedule(
            $schedule,
            (float) $validated['target_min'],
            (float) $validated['target_max']
        );

        return redirect()
            ->route('cbt.manage.nilai.index', ['cbt_schedule_id' => $schedule->id])
            ->with('success', "Berhasil menerapkan katrol nilai pada {$count} peserta.");
    }

    public function export(Request $request, CbtSchedule $schedule, ExcelExportService $excelExportService): StreamedResponse
    {
        $this->authorizeScheduleRead($request, $schedule);

        return $excelExportService->exportScheduleScores($schedule);
    }
}
