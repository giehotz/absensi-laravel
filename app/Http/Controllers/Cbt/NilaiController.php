<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Cbt\Concerns\ResolvesCbtScheduleScope;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Cbt\CbtGradeAudit;
use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentDuration;
use App\Models\Cbt\CbtStudentQuestion;
use App\Models\Cbt\CbtStudentScore;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Cbt\CbtRekapScopeService;
use App\Services\Cbt\ExcelExportService;
use App\Services\Cbt\KatrolService;
use App\Services\Cbt\ScoringService;
use App\Services\Ujian\ClassLabelResolver;
use App\Services\Ujian\TingkatParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NilaiController extends Controller
{
    use ResolvesCbtScheduleScope;

    public function index(Request $request, KatrolService $katrolService, CbtRekapScopeService $scopeService): View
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

        $classList = collect();
        $selectedClassId = $request->filled('school_class_id') ? $request->integer('school_class_id') : null;
        $search = trim((string) $request->query('search', ''));
        $statusFilter = (string) $request->query('status_filter', 'all');
        if (! in_array($statusFilter, ['all', 'remedial', 'not_started'], true)) {
            $statusFilter = 'all';
        }
        $sort = (string) $request->query('sort', 'class_name_asc');
        if (! in_array($sort, ['class_name_asc', 'name_asc', 'score_desc'], true)) {
            $sort = 'class_name_asc';
        }

        $scores = collect();
        $notStartedStudents = collect();
        $katrolSummary = [
            'count' => 0,
            'actual_min' => 0.0,
            'actual_max' => 0.0,
            'avg' => 0.0,
        ];
        $kkm = 75.0;
        $manualTotalCount = 0;
        $manualPendingCount = 0;
        $remedialCount = 0;
        $notStartedCount = 0;
        $gradeAudits = collect();
        $canWrite = false;

        if ($selectedSchedule) {
            $selectedSchedule->loadMissing(['questionBank', 'ujianJadwal']);
            $kkm = (float) ($selectedSchedule->questionBank?->kkm ?? 75);

            $targetClassIds = $this->resolveTargetClassIds($selectedSchedule);
            $user = $request->user();
            $isPureGuru = (bool) ($user && $user->isGuru() && ! $user->isAdmin() && ! $user->isPanitiaUjian() && ! $user->isKepala());
            if ($isPureGuru && $user->teacher?->hasTeachingRestrictions()) {
                $allowedClassIds = $scopeService->getAllowedClassIdsForSubject(
                    $user,
                    (int) ($selectedSchedule->questionBank?->subject_id ?? 0)
                );
                if ($allowedClassIds !== null) {
                    $targetClassIds = array_values(array_intersect($targetClassIds, $allowedClassIds->all()));
                }
            }

            $classList = empty($targetClassIds)
                ? collect()
                : SchoolClass::ordered()->whereIn('id', $targetClassIds)->get();

            // Reset filter kelas lama bila tidak termasuk kelas relevan jadwal terpilih.
            if ($selectedClassId !== null && ! in_array($selectedClassId, $targetClassIds, true)) {
                $selectedClassId = null;
            }

            $allScores = CbtStudentScore::query()
                ->where('cbt_schedule_id', $selectedSchedule->id)
                ->when(
                    ! empty($targetClassIds),
                    fn ($q) => $q->whereHas('student', fn ($sq) => $sq->whereIn('school_class_id', $targetClassIds)),
                    fn ($q) => $q->whereRaw('1 = 0')
                )
                ->get();
            $katrolSummary = $katrolService->summarize($allScores);
            $remedialCount = $allScores->filter(function (CbtStudentScore $s) use ($kkm): bool {
                $final = $s->katrol_score !== null ? (float) $s->katrol_score : (float) $s->total_score;

                return $final < $kkm;
            })->count();

            $manualQuery = CbtStudentQuestion::query()
                ->where('cbt_schedule_id', $selectedSchedule->id)
                ->whereIn('question_type', [CbtQuestion::TYPE_ISIAN, CbtQuestion::TYPE_ESAI]);
            $manualTotalCount = (clone $manualQuery)->count();
            $manualPendingCount = (clone $manualQuery)->where('is_manual_graded', false)->count();

            $finishedIds = CbtStudentDuration::query()
                ->where('cbt_schedule_id', $selectedSchedule->id)
                ->where('status', CbtStudentDuration::STATUS_FINISHED)
                ->pluck('student_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $notStartedQuery = Student::query()
                ->with(['user', 'schoolClass'])
                ->when(! empty($targetClassIds), fn ($q) => $q->whereIn('school_class_id', $targetClassIds), fn ($q) => $q->whereRaw('1 = 0'))
                ->whereNotIn('id', $finishedIds)
                ->when($selectedClassId, fn ($q) => $q->where('school_class_id', $selectedClassId))
                ->when($search !== '', function ($q) use ($search): void {
                    $q->where(function ($sq) use ($search): void {
                        $sq->where('nisn', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
                    });
                });
            $notStartedCount = (clone $notStartedQuery)->count();
            if ($statusFilter === 'not_started') {
                $notStartedStudents = $notStartedQuery->get();
                $notStartedStudents = $sort === 'name_asc'
                    ? $notStartedStudents->sortBy(fn (Student $st): string => $st->user?->name ?? '', SORT_NATURAL | SORT_FLAG_CASE)->values()
                    : $notStartedStudents->sortBy(fn (Student $st): string => ($st->schoolClass?->name ?? '').'|'.($st->user?->name ?? ''), SORT_NATURAL | SORT_FLAG_CASE)->values();
            } else {
                $scores = CbtStudentScore::query()
                    ->with(['student.schoolClass', 'student.user'])
                    ->where('cbt_schedule_id', $selectedSchedule->id)
                    ->when(
                        ! empty($targetClassIds),
                        fn ($q) => $q->whereHas('student', fn ($sq) => $sq->whereIn('school_class_id', $targetClassIds)),
                        fn ($q) => $q->whereRaw('1 = 0')
                    )
                    ->when($selectedClassId, function ($q) use ($selectedClassId): void {
                        $q->whereHas('student', fn ($sq) => $sq->where('school_class_id', $selectedClassId));
                    })
                    ->when($search !== '', function ($q) use ($search): void {
                        $q->whereHas('student', function ($sq) use ($search): void {
                            $sq->where('nisn', 'like', "%{$search}%")
                                ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
                        });
                    })
                    ->when($statusFilter === 'remedial', function ($q) use ($kkm): void {
                        $q->whereRaw('COALESCE(katrol_score, total_score) < ?', [$kkm]);
                    })
                    ->get();

                $scores = match ($sort) {
                    'name_asc' => $scores->sortBy(
                        fn (CbtStudentScore $s): string => $s->student?->user?->name ?? '',
                        SORT_NATURAL | SORT_FLAG_CASE
                    )->values(),
                    'score_desc' => $scores->sortByDesc(
                        fn (CbtStudentScore $s): float => (float) $s->total_score
                    )->values(),
                    default => $scores->sortBy(
                        fn (CbtStudentScore $s): string => ($s->student?->schoolClass?->name ?? '').'|'.($s->student?->user?->name ?? ''),
                        SORT_NATURAL | SORT_FLAG_CASE
                    )->values(),
                };
            }

            $gradeAudits = CbtGradeAudit::query()
                ->with('actor')
                ->where('cbt_schedule_id', $selectedSchedule->id)
                ->latest()
                ->limit(8)
                ->get();

            $canWrite = $this->canMutateSchedule($request, $selectedSchedule) && ! $selectedSchedule->is_recapped;
        }

        $lockContext = $this->buildLockBannerContext($request, $selectedSchedule);

        return view('cbt.nilai.index', compact(
            'schedules',
            'selectedSchedule',
            'classList',
            'selectedClassId',
            'search',
            'statusFilter',
            'sort',
            'scores',
            'notStartedStudents',
            'katrolSummary',
            'kkm',
            'manualTotalCount',
            'manualPendingCount',
            'remedialCount',
            'notStartedCount',
            'gradeAudits',
            'canWrite',
            'lockContext'
        ));
    }

    public function recalculate(Request $request, CbtSchedule $schedule, ScoringService $scoringService): RedirectResponse
    {
        $this->authorizeScheduleWrite($request, $schedule);

        if ($schedule->is_recapped) {
            return back()->with('error', 'Nilai jadwal ini sudah dikunci/direkap dan tidak dapat diubah.');
        }

        $count = $scoringService->recalculateSchedule($schedule);

        return redirect()
            ->route('cbt.manage.nilai.index', ['cbt_schedule_id' => $schedule->id])
            ->with('success', "Berhasil menghitung ulang nilai untuk {$count} peserta.");
    }

    public function previewKatrol(Request $request, CbtSchedule $schedule, KatrolService $katrolService): JsonResponse
    {
        $this->authorizeScheduleRead($request, $schedule);
        $schedule->loadMissing('questionBank');

        $validated = $request->validate([
            'method' => ['required', 'in:linear,add,sqrt,floor'],
            'target_min' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'target_max' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'points' => ['nullable', 'numeric', 'min:-100', 'max:100'],
            'floor_min' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $kkm = (float) ($schedule->questionBank?->kkm ?? 75);
        $preview = $katrolService->previewForSchedule($schedule, $validated['method'], $validated, $kkm);

        return response()->json(['ok' => true, 'preview' => $preview]);
    }

    public function katrol(Request $request, CbtSchedule $schedule, KatrolService $katrolService): RedirectResponse
    {
        $this->authorizeScheduleWrite($request, $schedule);

        if ($schedule->is_recapped) {
            return back()->with('error', 'Nilai jadwal ini sudah dikunci/direkap dan tidak dapat dikatrol.');
        }

        $method = (string) $request->input('method', KatrolService::METHOD_LINEAR);
        $validated = $request->validate([
            'method' => ['nullable', 'in:linear,add,sqrt,floor'],
            'target_min' => ['required_if:method,linear', 'nullable', 'numeric', 'min:0', 'max:100'],
            'target_max' => ['required_if:method,linear', 'nullable', 'numeric', 'gte:target_min', 'max:100'],
            'points' => ['required_if:method,add', 'nullable', 'numeric', 'min:-100', 'max:100'],
            'floor_min' => ['required_if:method,floor', 'nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $count = $katrolService->applyToSchedule(
            $schedule,
            (float) ($validated['target_min'] ?? 75),
            (float) ($validated['target_max'] ?? 100),
            $method,
            $validated,
            $request->user()
        );

        return redirect()
            ->route('cbt.manage.nilai.index', ['cbt_schedule_id' => $schedule->id])
            ->with('success', "Berhasil menerapkan katrol nilai ({$method}) pada {$count} peserta.");
    }

    public function resetKatrol(Request $request, CbtSchedule $schedule, KatrolService $katrolService): RedirectResponse
    {
        $this->authorizeScheduleWrite($request, $schedule);

        if ($schedule->is_recapped) {
            return back()->with('error', 'Nilai jadwal ini sudah dikunci/direkap dan tidak dapat di-reset.');
        }

        $count = $katrolService->resetSchedule($schedule, $request->user());

        return redirect()
            ->route('cbt.manage.nilai.index', ['cbt_schedule_id' => $schedule->id])
            ->with('success', "Berhasil mengembalikan {$count} nilai peserta ke nilai asli.");
    }

    public function export(Request $request, CbtSchedule $schedule, ExcelExportService $excelExportService): StreamedResponse
    {
        $this->authorizeScheduleRead($request, $schedule);

        return $excelExportService->exportScheduleScores($schedule);
    }

    public function exportRemedial(Request $request, CbtSchedule $schedule, ExcelExportService $excelExportService): StreamedResponse
    {
        $this->authorizeScheduleRead($request, $schedule);

        return $excelExportService->exportRemedialAndSusulan($schedule);
    }

    /**
     * @return array<int, int>
     */
    private function resolveTargetClassIds(CbtSchedule $schedule): array
    {
        $jadwal = $schedule->ujianJadwal;
        if ($jadwal) {
            if ($jadwal->school_class_id !== null) {
                return [(int) $jadwal->school_class_id];
            }
            $levels = $jadwal->getTargetLevels();

            return SchoolClass::query()
                ->when($schedule->academic_year_id, fn ($q) => $q->where('academic_year_id', $schedule->academic_year_id))
                ->get()
                ->filter(function (SchoolClass $c) use ($levels): bool {
                    $lvl = ClassLabelResolver::levelFromName($c->name) ?? TingkatParser::parseSingle((string) $c->level);

                    return $lvl !== null && in_array($lvl, $levels, true);
                })
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->values()
                ->all();
        }

        $bankClassIds = array_values(array_filter(array_map('intval', $schedule->questionBank?->target_class_ids ?? [])));

        $scoreClassIds = CbtStudentScore::query()
            ->join('students', 'students.id', '=', 'cbt_student_scores.student_id')
            ->where('cbt_student_scores.cbt_schedule_id', $schedule->id)
            ->whereNotNull('students.school_class_id')
            ->distinct()
            ->pluck('students.school_class_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $durationClassIds = CbtStudentDuration::query()
            ->join('students', 'students.id', '=', 'cbt_student_durations.student_id')
            ->where('cbt_student_durations.cbt_schedule_id', $schedule->id)
            ->whereNotNull('students.school_class_id')
            ->distinct()
            ->pluck('students.school_class_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $combined = array_values(array_unique(array_merge($bankClassIds, $scoreClassIds, $durationClassIds)));
        if (! empty($combined)) {
            return $combined;
        }

        $fallbackYearId = $schedule->academic_year_id ?: AcademicYear::activeSemester()?->id;

        return SchoolClass::query()
            ->when($fallbackYearId, fn ($q) => $q->where('academic_year_id', $fallbackYearId))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }
}
