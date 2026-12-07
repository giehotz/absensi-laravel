<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Controller;
use App\Models\Cbt\CbtExamLog;
use App\Models\Cbt\CbtQuestionBank;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentDuration;
use App\Services\Cbt\ExamEligibilityService;
use App\Services\Cbt\TokenService;
use App\Services\Ujian\ExamPreflightService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CbtPortalController extends Controller
{
    public function __construct(
        private readonly ExamEligibilityService $eligibilityService,
        private readonly TokenService $tokenService,
        private readonly ExamPreflightService $preflightService,
    ) {}

    public function manageIndex(Request $request): JsonResponse|View
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'area' => 'manage',
            ]);
        }

        $user = $request->user();
        $isKepala = (bool) $user?->isKepala();
        $isGuruOnly = (bool) ($user && $user->isGuru() && ! $user->isAdmin() && ! $user->isPanitiaUjian() && ! $isKepala);
        $teacherId = $isGuruOnly ? ($user->teacher?->id ?? 0) : null;

        $bankQuery = CbtQuestionBank::query()
            ->when($teacherId !== null, fn (Builder $q) => $q->where('teacher_id', $teacherId));

        $totalBanks = (clone $bankQuery)->count();
        $readyBanks = (clone $bankQuery)->where('is_questions_ready', true)->count();

        $scheduleQuery = CbtSchedule::query()
            ->when($teacherId !== null, function (Builder $q) use ($teacherId): void {
                $q->whereHas('questionBank', fn (Builder $bq) => $bq->where('teacher_id', $teacherId));
            });

        $activeSchedules = (clone $scheduleQuery)->where('is_active', true)->count();

        $durationQuery = CbtStudentDuration::query()
            ->when($teacherId !== null, function (Builder $q) use ($teacherId): void {
                $q->whereHas('schedule.questionBank', fn (Builder $bq) => $bq->where('teacher_id', $teacherId));
            });

        $inProgressCount = (clone $durationQuery)->where('status', CbtStudentDuration::STATUS_IN_PROGRESS)->count();
        $finishedCount = (clone $durationQuery)->where('status', CbtStudentDuration::STATUS_FINISHED)->count();

        $examLogQuery = CbtExamLog::query()
            ->when($teacherId !== null, function (Builder $q) use ($teacherId): void {
                $q->whereHas('schedule.questionBank', fn (Builder $bq) => $bq->where('teacher_id', $teacherId));
            });

        $violationCount = (clone $examLogQuery)->whereNotNull('violation_reason')->count();

        $activeScheduleRows = (clone $scheduleQuery)
            ->with(['questionBank.subject', 'questionBank.teacher.user', 'ujianJenis', 'ujianPeriode'])
            ->withCount([
                'studentDurations as in_progress_count' => fn (Builder $q) => $q->where('status', CbtStudentDuration::STATUS_IN_PROGRESS),
                'studentDurations as finished_count' => fn (Builder $q) => $q->where('status', CbtStudentDuration::STATUS_FINISHED),
                'studentScores as scores_count',
            ])
            ->where('is_active', true)
            ->orderByDesc('start_date')
            ->limit(10)
            ->get();

        $recentViolations = (clone $examLogQuery)
            ->with(['student.user', 'student.schoolClass', 'schedule.questionBank.subject'])
            ->where(function (Builder $q): void {
                $q->whereNotNull('violation_reason')
                    ->orWhere('is_reset', true);
            })
            ->orderByDesc('logged_at')
            ->limit(6)
            ->get();

        $activeToken = $this->tokenService->getValidToken();
        $canMutate = ! $isKepala;
        $preflight = ! $isGuruOnly
            ? $this->preflightService->evaluate()
            : ['has_periode' => false, 'periode' => null, 'is_ready' => true, 'issue_count' => 0, 'checks' => []];

        return view('cbt.manage.index', compact(
            'totalBanks',
            'readyBanks',
            'activeSchedules',
            'inProgressCount',
            'finishedCount',
            'violationCount',
            'activeScheduleRows',
            'recentViolations',
            'activeToken',
            'isKepala',
            'isGuruOnly',
            'canMutate',
            'preflight'
        ));
    }

    public function siswaIndex(Request $request): JsonResponse|View
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'area' => 'siswa',
            ]);
        }

        $student = $request->user()?->student()->with(['user', 'schoolClass'])->firstOrFail();
        $portalData = $this->eligibilityService->getStudentPortalScheduleData($student);

        return view('cbt.siswa.index', [
            'student' => $student,
            'examItems' => $portalData['items'],
            'readyItems' => $portalData['ready_items'],
            'nextUpcomingItem' => $portalData['next_upcoming_item'],
            'periode' => $portalData['periode'],
            'peserta' => $portalData['peserta'],
            'sesi' => $portalData['sesi'],
            'groupedByDate' => $portalData['grouped_by_date'],
            'counts' => $portalData['counts'],
            'defaultTab' => $portalData['default_tab'],
        ]);
    }
}
