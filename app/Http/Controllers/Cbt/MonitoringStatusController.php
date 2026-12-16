<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Cbt\CbtExamLog;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentDuration;
use App\Models\Cbt\CbtStudentQuestion;
use App\Models\Cbt\CbtStudentScore;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Ujian\UjianJadwalPengawas;
use App\Models\Ujian\UjianPeserta;
use App\Models\Ujian\UjianRuang;
use App\Models\Ujian\UjianSesi;
use App\Services\Cbt\ExamTimerService;
use App\Services\Ujian\ClassLabelResolver;
use App\Services\Ujian\TingkatParser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MonitoringStatusController extends Controller
{
    public function index(Request $request, ExamTimerService $timerService): View
    {
        $schedules = $this->accessibleMonitoringSchedulesQuery($request)
            ->orderByDesc('start_date')
            ->get();

        $selectedScheduleId = $request->filled('cbt_schedule_id')
            ? $request->integer('cbt_schedule_id')
            : ($schedules->first()?->id ?? null);

        $selectedSchedule = $selectedScheduleId
            ? $schedules->firstWhere('id', $selectedScheduleId)
            : null;

        if ($request->filled('cbt_schedule_id') && ! $selectedSchedule) {
            $requestedSchedule = CbtSchedule::query()
                ->with(['questionBank', 'ujianJadwal'])
                ->find($selectedScheduleId);

            if ($requestedSchedule && ! $this->canViewMonitoringSchedule($request, $requestedSchedule)) {
                abort(403, 'Anda tidak memiliki hak akses untuk memantau jadwal CBT ini.');
            }
        }

        $ruangList = collect();
        $sesiList = UjianSesi::query()->where('is_active', true)->orderBy('sesi_ke')->get();
        $classList = collect();

        $selectedRuangId = $request->filled('ujian_ruang_id') ? $request->integer('ujian_ruang_id') : null;
        $selectedSesi = $request->filled('sesi') ? $request->integer('sesi') : null;
        $selectedClassId = $request->filled('school_class_id') ? $request->integer('school_class_id') : null;
        $selectedStatus = (string) $request->query('status', 'all');

        $rows = collect();

        if ($selectedSchedule) {
            $targetClassIds = $this->resolveBankTargetClassIds($selectedSchedule);
            $classList = empty($targetClassIds)
                ? collect()
                : SchoolClass::ordered()->whereIn('id', $targetClassIds)->get();

            // Reset filter kelas lama bila berpindah ke jadwal dengan target kelas berbeda.
            if ($selectedClassId !== null && ! in_array($selectedClassId, $targetClassIds, true)) {
                $selectedClassId = null;
            }

            $ruangFilterClassIds = $selectedClassId ? [$selectedClassId] : $targetClassIds;
            $plottedRuangIds = ($selectedSchedule->ujian_periode_id && ! empty($ruangFilterClassIds))
                ? UjianPeserta::query()
                    ->where('ujian_periode_id', $selectedSchedule->ujian_periode_id)
                    ->whereIn('school_class_id', $ruangFilterClassIds)
                    ->whereNotNull('ujian_ruang_id')
                    ->distinct()
                    ->pluck('ujian_ruang_id')
                    ->map(fn ($id): int => (int) $id)
                    ->values()
                    ->all()
                : [];

            $allowedRuangIds = $this->resolveAllowedRuangIdsForSchedule($request, $selectedSchedule);
            if ($allowedRuangIds !== null) {
                $effectiveRuangIds = ! empty($plottedRuangIds)
                    ? array_values(array_intersect($plottedRuangIds, $allowedRuangIds))
                    : $allowedRuangIds;

                $ruangList = empty($effectiveRuangIds)
                    ? collect()
                    : UjianRuang::query()->whereIn('id', $effectiveRuangIds)->orderBy('nama_ruang')->get();

                if ($selectedRuangId === null || ! in_array($selectedRuangId, $allowedRuangIds, true)) {
                    $selectedRuangId = $allowedRuangIds[0] ?? -1;
                }
            } else {
                $ruangList = empty($plottedRuangIds)
                    ? collect()
                    : UjianRuang::query()->whereIn('id', $plottedRuangIds)->orderBy('nama_ruang')->get();

                if ($selectedRuangId !== null && ! in_array($selectedRuangId, $plottedRuangIds, true)) {
                    $selectedRuangId = null;
                }
            }

            $rows = $this->buildMonitoringRows(
                $selectedSchedule,
                $timerService,
                $targetClassIds,
                $selectedClassId,
                $selectedRuangId,
                $selectedSesi,
                $selectedStatus
            );
        }

        $canManage = $this->canOperateMonitoring($request);
        $canUnlock = (bool) ($request->user() && ! $request->user()->isKepala() && ($request->user()->isAdmin() || $request->user()->isPanitiaUjian()));

        return view('cbt.monitoring.index', compact(
            'schedules',
            'selectedSchedule',
            'selectedScheduleId',
            'ruangList',
            'sesiList',
            'classList',
            'selectedRuangId',
            'selectedSesi',
            'selectedClassId',
            'selectedStatus',
            'rows',
            'canManage',
            'canUnlock'
        ));
    }

    public function live(Request $request, ExamTimerService $timerService): JsonResponse
    {
        $scheduleId = $request->integer('cbt_schedule_id');
        $schedule = CbtSchedule::query()->with(['questionBank', 'ujianJadwal'])->findOrFail($scheduleId);

        abort_unless(
            $this->canViewMonitoringSchedule($request, $schedule),
            403,
            'Anda tidak memiliki hak akses untuk memantau jadwal CBT ini.'
        );

        $targetClassIds = $this->resolveBankTargetClassIds($schedule);
        $selectedRuangId = $request->filled('ujian_ruang_id') ? $request->integer('ujian_ruang_id') : null;
        $selectedSesi = $request->filled('sesi') ? $request->integer('sesi') : null;
        $selectedClassId = $request->filled('school_class_id') ? $request->integer('school_class_id') : null;
        if ($selectedClassId !== null && ! in_array($selectedClassId, $targetClassIds, true)) {
            $selectedClassId = null;
        }
        $selectedStatus = (string) $request->query('status', 'all');

        $allowedRuangIds = $this->resolveAllowedRuangIdsForSchedule($request, $schedule);
        if ($allowedRuangIds !== null && ($selectedRuangId === null || ! in_array($selectedRuangId, $allowedRuangIds, true))) {
            $selectedRuangId = $allowedRuangIds[0] ?? -1;
        }

        $rows = $this->buildMonitoringRows(
            $schedule,
            $timerService,
            $targetClassIds,
            $selectedClassId,
            $selectedRuangId,
            $selectedSesi,
            $selectedStatus
        );

        return response()->json([
            'ok' => true,
            'server_time' => now()->format('H:i:s'),
            'rows' => $rows->map(fn (array $r): array => [
                'student_id' => (int) $r['student']->id,
                'status_code' => $r['status_code'],
                'answered_count' => $r['answered_count'],
                'started_at' => $r['duration']?->started_at?->format('H:i:s'),
                'elapsed_seconds' => $r['elapsed_seconds'],
                'remaining_seconds' => $r['remaining_seconds'],
                'total_seconds' => $r['total_seconds'],
                'is_locked' => $r['is_locked'],
                'violation_reason' => $r['log']?->violation_reason,
            ])->values(),
        ]);
    }

    /**
     * @param  array<int, int>  $targetClassIds
     * @return Collection<int, array<string, mixed>>
     */
    private function buildMonitoringRows(
        CbtSchedule $schedule,
        ExamTimerService $timerService,
        array $targetClassIds,
        ?int $selectedClassId,
        ?int $selectedRuangId,
        ?int $selectedSesi,
        string $selectedStatus
    ): Collection {
        if (empty($targetClassIds)) {
            return collect();
        }

        $students = Student::query()
            ->with(['user', 'schoolClass'])
            ->whereIn('school_class_id', $targetClassIds)
            ->when($selectedClassId, fn ($q) => $q->where('school_class_id', $selectedClassId))
            ->get()
            ->sortBy(fn (Student $s): string => $s->user?->name ?? '')
            ->values();

        $studentIds = $students->pluck('id')->all();

        $pesertaMap = $schedule->ujian_periode_id
            ? UjianPeserta::with('ruang')
                ->where('ujian_periode_id', $schedule->ujian_periode_id)
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id')
            : collect();

        $durationsMap = CbtStudentDuration::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->keyBy('student_id');

        $logsMap = CbtExamLog::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('log_type', CbtExamLog::LOG_TYPE_START)
            ->whereIn('student_id', $studentIds)
            ->orderByDesc('id')
            ->get()
            ->unique('student_id')
            ->keyBy('student_id');

        $answeredCounts = CbtStudentQuestion::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->whereIn('student_id', $studentIds)
            ->whereNotNull('student_answer')
            ->selectRaw('student_id, COUNT(*) as answered_total')
            ->groupBy('student_id')
            ->pluck('answered_total', 'student_id');

        return $students->map(function (Student $student) use ($schedule, $timerService, $pesertaMap, $durationsMap, $logsMap, $answeredCounts): array {
            /** @var UjianPeserta|null $peserta */
            $peserta = $pesertaMap->get($student->id);
            /** @var CbtStudentDuration|null $duration */
            $duration = $durationsMap->get($student->id);
            /** @var CbtExamLog|null $log */
            $log = $logsMap->get($student->id);

            $isLocked = $log !== null && ! $log->is_reset && ($log->user_agent === 'illegal agent' || filled($log->violation_reason));

            if ($duration && $duration->status === CbtStudentDuration::STATUS_FINISHED) {
                $statusCode = 'SELESAI';
            } elseif ($isLocked) {
                $statusCode = 'TERKUNCI';
            } elseif ($duration && $duration->status === CbtStudentDuration::STATUS_IN_PROGRESS) {
                $statusCode = 'SEDANG';
            } else {
                $statusCode = 'BELUM';
            }

            $timer = $timerService->checkTimer($schedule, $duration);

            return [
                'student' => $student,
                'peserta' => $peserta,
                'duration' => $duration,
                'log' => $log,
                'answered_count' => (int) ($answeredCounts[$student->id] ?? 0),
                'status_code' => $statusCode,
                'is_locked' => $isLocked,
                'elapsed_seconds' => $timer['elapsed_seconds'],
                'remaining_seconds' => $timer['remaining_seconds'],
                'total_seconds' => $timer['total_seconds'],
                'elapsed_hms' => $timerService->formatHms($timer['elapsed_seconds']),
            ];
        })->filter(function (array $row) use ($selectedRuangId, $selectedSesi, $selectedStatus): bool {
            if ($selectedRuangId && (int) ($row['peserta']?->ujian_ruang_id ?? 0) !== $selectedRuangId) {
                return false;
            }
            if ($selectedSesi && (int) ($row['peserta']?->sesi ?? 0) !== $selectedSesi) {
                return false;
            }
            if ($selectedStatus !== 'all' && $row['status_code'] !== $selectedStatus) {
                return false;
            }

            return true;
        })->values();
    }

    public function applyAction(Request $request): RedirectResponse
    {
        if (! $this->canOperateMonitoring($request)) {
            abort(403, 'Anda tidak memiliki wewenang melakukan tindakan monitoring CBT.');
        }

        $validated = $request->validate([
            'cbt_schedule_id' => ['required', 'exists:cbt_schedules,id'],
            'action' => ['required', 'in:reset_login,reset_timer_zero,reset_timer_continue,repeat_exam,force_finish'],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
        ], [
            'student_ids.required' => 'Pilih minimal 1 peserta untuk menerapkan aksi.',
        ]);

        $scheduleId = (int) $validated['cbt_schedule_id'];
        $studentIds = array_values(array_unique(array_map('intval', $validated['student_ids'])));
        $action = $validated['action'];

        $schedule = CbtSchedule::with(['questionBank', 'ujianJadwal'])->findOrFail($scheduleId);

        abort_unless(
            $this->canViewMonitoringSchedule($request, $schedule),
            403,
            'Anda tidak memiliki hak akses untuk mengelola jadwal CBT ini.'
        );

        $targetClassIds = $this->resolveBankTargetClassIds($schedule);
        $inTargetCount = empty($targetClassIds)
            ? 0
            : Student::query()
                ->whereIn('id', $studentIds)
                ->whereIn('school_class_id', $targetClassIds)
                ->count();

        if ($inTargetCount !== count($studentIds)) {
            abort(403, 'Sebagian peserta berada di luar kelas target Bank Soal pada jadwal ini.');
        }

        $allowedRuangIds = $this->resolveAllowedRuangIdsForSchedule($request, $schedule);
        if ($allowedRuangIds !== null) {
            if (empty($allowedRuangIds) || ! $schedule->ujian_periode_id) {
                abort(403, 'Anda hanya dapat mengelola peserta di ruang yang Anda awasi.');
            }

            $authorizedCount = UjianPeserta::query()
                ->where('ujian_periode_id', $schedule->ujian_periode_id)
                ->whereIn('ujian_ruang_id', $allowedRuangIds)
                ->whereIn('student_id', $studentIds)
                ->count();

            if ($authorizedCount !== count($studentIds)) {
                abort(403, 'Sebagian peserta berada di luar ruang tugas pengawasan Anda.');
            }
        }

        DB::transaction(function () use ($scheduleId, $studentIds, $action): void {
            if ($action === 'reset_login') {
                CbtExamLog::query()
                    ->where('cbt_schedule_id', $scheduleId)
                    ->whereIn('student_id', $studentIds)
                    ->update([
                        'is_reset' => true,
                        'user_agent' => null,
                        'device' => null,
                        'violation_reason' => null,
                    ]);

                return;
            }

            if ($action === 'reset_timer_zero') {
                CbtStudentDuration::query()
                    ->where('cbt_schedule_id', $scheduleId)
                    ->whereIn('student_id', $studentIds)
                    ->update([
                        'status' => CbtStudentDuration::STATUS_IN_PROGRESS,
                        'started_at' => now(),
                        'finished_at' => null,
                        'elapsed_seconds' => 0,
                        'elapsed_time' => '00:00:00',
                        'reset_mode' => CbtStudentDuration::RESET_FROM_ZERO,
                    ]);

                return;
            }

            if ($action === 'reset_timer_continue') {
                $durations = CbtStudentDuration::query()
                    ->where('cbt_schedule_id', $scheduleId)
                    ->whereIn('student_id', $studentIds)
                    ->get();

                foreach ($durations as $duration) {
                    $savedElapsed = max(0, (int) $duration->elapsed_seconds);
                    $duration->update([
                        'status' => CbtStudentDuration::STATUS_IN_PROGRESS,
                        'started_at' => now()->subSeconds($savedElapsed),
                        'finished_at' => null,
                        'reset_mode' => CbtStudentDuration::RESET_CONTINUE_REMAINING,
                    ]);
                }

                return;
            }

            if ($action === 'repeat_exam') {
                CbtStudentQuestion::query()
                    ->where('cbt_schedule_id', $scheduleId)
                    ->whereIn('student_id', $studentIds)
                    ->delete();

                CbtStudentScore::query()
                    ->where('cbt_schedule_id', $scheduleId)
                    ->whereIn('student_id', $studentIds)
                    ->delete();

                CbtStudentDuration::query()
                    ->where('cbt_schedule_id', $scheduleId)
                    ->whereIn('student_id', $studentIds)
                    ->update([
                        'status' => CbtStudentDuration::STATUS_NOT_STARTED,
                        'started_at' => null,
                        'finished_at' => null,
                        'elapsed_seconds' => 0,
                        'elapsed_time' => '00:00:00',
                        'reset_mode' => CbtStudentDuration::RESET_REPEAT_ALL,
                    ]);

                CbtExamLog::query()
                    ->where('cbt_schedule_id', $scheduleId)
                    ->whereIn('student_id', $studentIds)
                    ->update([
                        'is_reset' => true,
                        'user_agent' => null,
                        'device' => null,
                        'violation_reason' => null,
                    ]);

                return;
            }

            if ($action === 'force_finish') {
                CbtStudentDuration::query()
                    ->where('cbt_schedule_id', $scheduleId)
                    ->whereIn('student_id', $studentIds)
                    ->update([
                        'status' => CbtStudentDuration::STATUS_FINISHED,
                        'finished_at' => now(),
                    ]);

                foreach ($studentIds as $sid) {
                    CbtExamLog::create([
                        'cbt_schedule_id' => $scheduleId,
                        'student_id' => $sid,
                        'log_type' => CbtExamLog::LOG_TYPE_FINISH,
                        'violation_reason' => 'force_finish_by_proctor',
                        'logged_at' => now(),
                    ]);
                }
            }
        });

        $labels = [
            'reset_login' => 'Reset Login',
            'reset_timer_zero' => 'Reset Timer dari 0',
            'reset_timer_continue' => 'Lanjutkan Sisa Waktu',
            'repeat_exam' => 'Ulangi Ujian (Acak Ulang)',
            'force_finish' => 'Paksa Selesai',
        ];

        return back()->with('success', "Aksi '{$labels[$action]}' berhasil diterapkan pada ".count($studentIds).' peserta.');
    }

    private function canOperateMonitoring(Request $request): bool
    {
        $user = $request->user();
        if (! $user || $user->isKepala()) {
            return false;
        }

        if ($user->isAdmin() || $user->isPanitiaUjian()) {
            return true;
        }

        return $user->isGuru() && $user->teacher !== null;
    }

    /**
     * @return Builder<CbtSchedule>
     */
    private function accessibleMonitoringSchedulesQuery(Request $request): Builder
    {
        $query = CbtSchedule::query()
            ->with(['questionBank.subject', 'ujianJenis', 'ujianPeriode', 'ujianJadwal'])
            ->where('is_active', true);

        $user = $request->user();
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin() || $user->isPanitiaUjian() || $user->isKepala()) {
            return $query;
        }

        $teacherId = $user->teacher?->id;
        if (! $user->isGuru() || ! $teacherId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $scope) use ($teacherId): void {
            $scope->whereHas('questionBank', fn (Builder $bq) => $bq->where('teacher_id', $teacherId))
                ->orWhere(function (Builder $pengawasScope) use ($teacherId): void {
                    $pengawasScope->where(function (Builder $linked) use ($teacherId): void {
                        $linked->whereNotNull('ujian_jadwal_id')
                            ->whereHas('ujianJadwal.pengawas', function (Builder $pq) use ($teacherId): void {
                                $pq->where('pengawas_1_id', $teacherId)
                                    ->orWhere('pengawas_2_id', $teacherId);
                            });
                    })->orWhere(function (Builder $standalone) use ($teacherId): void {
                        $standalone->whereNull('ujian_jadwal_id')
                            ->whereNotNull('ujian_periode_id')
                            ->whereExists(function ($sub) use ($teacherId): void {
                                $sub->selectRaw('1')
                                    ->from('ujian_jadwal_pengawas as ujp')
                                    ->join('ujian_jadwal as uj', 'uj.id', '=', 'ujp.ujian_jadwal_id')
                                    ->whereColumn('uj.ujian_periode_id', 'cbt_schedules.ujian_periode_id')
                                    ->where(function ($w) use ($teacherId): void {
                                        $w->where('ujp.pengawas_1_id', $teacherId)
                                            ->orWhere('ujp.pengawas_2_id', $teacherId);
                                    });
                            });
                    });
                });
        });
    }

    private function canViewMonitoringSchedule(Request $request, CbtSchedule $schedule): bool
    {
        $user = $request->user();
        if (! $user) {
            return false;
        }

        if ($user->isAdmin() || $user->isPanitiaUjian() || $user->isKepala()) {
            return true;
        }

        if (! $user->isGuru() || ! $user->teacher) {
            return false;
        }

        $schedule->loadMissing('questionBank');
        if ($schedule->questionBank?->teacher_id === $user->teacher->id) {
            return true;
        }

        return ! empty($this->resolveAllowedRuangIdsForSchedule($request, $schedule));
    }

    /**
     * Tentukan daftar ID kelas yang relevan dengan Bank Soal (dan jadwal ujian terkait bila ada).
     *
     * @return array<int, int>
     */
    private function resolveBankTargetClassIds(CbtSchedule $schedule): array
    {
        $schedule->loadMissing(['questionBank', 'ujianJadwal']);
        $bank = $schedule->questionBank;
        if (! $bank) {
            return [];
        }

        $academicYearId = $schedule->academic_year_id
            ?: $bank->academic_year_id
            ?: AcademicYear::activeSemester()?->id;

        $bankTargetIds = array_values(array_unique(array_filter(array_map('intval', $bank->target_class_ids ?? []))));

        if (! empty($bankTargetIds)) {
            $classIds = SchoolClass::query()
                ->whereIn('id', $bankTargetIds)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        } else {
            $bankLevels = TingkatParser::parse((string) $bank->level);
            $levels = ! empty($bankLevels)
                ? $bankLevels
                : ($schedule->ujianJadwal ? $schedule->ujianJadwal->getTargetLevels() : []);

            if (empty($levels)) {
                return [];
            }

            $classIds = $this->resolveClassIdsByLevels($levels, $academicYearId);
        }

        $ujianJadwal = $schedule->ujianJadwal;
        if (! $ujianJadwal) {
            return $classIds;
        }

        if ($ujianJadwal->school_class_id !== null) {
            return array_values(array_intersect($classIds, [(int) $ujianJadwal->school_class_id]));
        }

        $jadwalLevels = $ujianJadwal->getTargetLevels();
        if (empty($jadwalLevels)) {
            return $classIds;
        }

        $jadwalClassIds = $this->resolveClassIdsByLevels($jadwalLevels, $academicYearId);

        return array_values(array_intersect($classIds, $jadwalClassIds));
    }

    /**
     * @param  array<int, string>  $levels
     * @return array<int, int>
     */
    private function resolveClassIdsByLevels(array $levels, ?int $academicYearId): array
    {
        return SchoolClass::query()
            ->when($academicYearId, fn ($q) => $q->where('academic_year_id', $academicYearId))
            ->get()
            ->filter(function (SchoolClass $c) use ($levels): bool {
                $lvl = ClassLabelResolver::levelFromName($c->name)
                    ?? TingkatParser::parseSingle((string) $c->level);

                return $lvl !== null && in_array($lvl, $levels, true);
            })
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Batasi akses pengawas ruang hanya ke ruang tugasnya (null = akses penuh semua ruang).
     *
     * @return array<int, int>|null
     */
    private function resolveAllowedRuangIdsForSchedule(Request $request, CbtSchedule $schedule): ?array
    {
        $user = $request->user();
        if (! $user) {
            return [];
        }

        if ($user->isAdmin() || $user->isPanitiaUjian() || $user->isKepala()) {
            return null;
        }

        $teacherId = $user->teacher?->id;
        if (! $teacherId) {
            return [];
        }

        $schedule->loadMissing('questionBank');
        if ($schedule->questionBank?->teacher_id === $teacherId) {
            return null;
        }

        return UjianJadwalPengawas::query()
            ->when(
                $schedule->ujian_jadwal_id,
                fn ($q) => $q->where('ujian_jadwal_id', $schedule->ujian_jadwal_id),
                fn ($q) => $q->when(
                    $schedule->ujian_periode_id,
                    fn ($jq) => $jq->whereHas('jadwal', fn ($sub) => $sub->where('ujian_periode_id', $schedule->ujian_periode_id)),
                    fn ($jq) => $jq->whereRaw('1 = 0')
                )
            )
            ->where(function ($q) use ($teacherId): void {
                $q->where('pengawas_1_id', $teacherId)
                    ->orWhere('pengawas_2_id', $teacherId);
            })
            ->pluck('ujian_ruang_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }
}
