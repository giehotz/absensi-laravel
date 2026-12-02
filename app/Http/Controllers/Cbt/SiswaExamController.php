<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Controller;
use App\Models\Cbt\CbtExamLog;
use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentDuration;
use App\Models\Cbt\CbtStudentQuestion;
use App\Models\Cbt\CbtStudentScore;
use App\Models\Student;
use App\Models\Ujian\UjianJadwalPengawas;
use App\Services\Cbt\ExamEligibilityService;
use App\Services\Cbt\ExamQueueService;
use App\Services\Cbt\ExamTimerService;
use App\Services\Cbt\ScoringService;
use App\Services\Cbt\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SiswaExamController extends Controller
{
    public function __construct(
        private readonly ExamEligibilityService $eligibilityService,
        private readonly ExamQueueService $queueService,
        private readonly ExamTimerService $timerService,
        private readonly TokenService $tokenService,
    ) {}

    public function konfirmasi(Request $request, CbtSchedule $schedule): View|RedirectResponse
    {
        $student = $this->resolveStudent($request);
        $entry = $this->eligibilityService->findEligibleScheduleForStudent($student, $schedule);

        if (! $entry) {
            abort(403, 'Anda tidak terdaftar atau tidak berhak mengikuti jadwal ujian ini.');
        }

        if ($entry['state']['code'] === ExamEligibilityService::STATE_FINISHED) {
            return redirect()->route('cbt.siswa.ujian.hasil', $schedule);
        }

        if (! $entry['state']['can_enter']) {
            return redirect()->route('cbt.siswa.index')
                ->with('error', $entry['state']['reason'] ?? 'Ujian belum dapat diakses saat ini.');
        }

        $schedule->load(['questionBank.subject', 'questionBank.teacher.user', 'ujianJenis', 'ujianPeriode']);
        $peserta = $entry['peserta'];
        $sesi = $entry['sesi'];

        $pengawasNames = [];
        if ($schedule->ujian_jadwal_id && $peserta?->ujian_ruang_id) {
            $pengawasNames = UjianJadwalPengawas::with('teacher.user')
                ->where('ujian_jadwal_id', $schedule->ujian_jadwal_id)
                ->where('ujian_ruang_id', $peserta->ujian_ruang_id)
                ->get()
                ->map(fn ($p) => $p->teacher?->user?->name)
                ->filter()
                ->values()
                ->all();
        }

        return view('cbt.siswa.konfirmasi', compact(
            'schedule',
            'student',
            'peserta',
            'sesi',
            'pengawasNames'
        ));
    }

    public function validasiSiswa(Request $request, CbtSchedule $schedule): JsonResponse
    {
        $student = $this->resolveStudent($request);
        $entry = $this->eligibilityService->findEligibleScheduleForStudent($student, $schedule);

        if (! $entry || ! $entry['state']['can_enter']) {
            return response()->json([
                'ok' => false,
                'message' => $entry['state']['reason'] ?? 'Jadwal ujian tidak aktif atau Anda tidak berhak mengaksesnya.',
            ], 403);
        }

        $userAgent = trim((string) $request->userAgent());
        if ($userAgent === '' || strtolower($userAgent) === 'unknown') {
            return response()->json([
                'ok' => false,
                'message' => 'Perangkat / browser tidak dikenali.',
            ], 403);
        }

        if ($schedule->require_token) {
            $inputToken = (string) $request->input('token', '');
            if (! $this->tokenService->validateInput($inputToken, $schedule->ujian_periode_id)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Token ujian tidak valid atau sudah kedaluwarsa. Hubungi pengawas ruang.',
                ], 422);
            }
        }

        $deviceSignature = $this->buildDeviceSignature($request);

        if ($schedule->reset_login_lock) {
            $latestLog = CbtExamLog::query()
                ->where('cbt_schedule_id', $schedule->id)
                ->where('student_id', $student->id)
                ->where('log_type', CbtExamLog::LOG_TYPE_START)
                ->latest('id')
                ->first();

            if ($latestLog && ! $latestLog->is_reset) {
                if ($latestLog->user_agent === 'illegal agent' || filled($latestLog->violation_reason)) {
                    return response()->json([
                        'ok' => false,
                        'message' => 'Sesi ujian Anda terkunci karena terdeteksi berpindah tab/perangkat. Hubungi pengawas ruang untuk Reset Login.',
                    ], 423);
                }

                if ($latestLog->device && $latestLog->device !== $deviceSignature) {
                    return response()->json([
                        'ok' => false,
                        'message' => 'Akun Anda sedang aktif di perangkat/browser lain. Hubungi pengawas ruang untuk Reset Login.',
                    ], 423);
                }
            }
        }

        $duration = $this->queueService->createQueue($schedule, $student);
        $timer = $this->timerService->checkTimer($schedule, $duration);
        if ($timer['is_time_up']) {
            return response()->json([
                'ok' => false,
                'message' => 'Waktu pengerjaan ujian Anda telah habis.',
            ], 403);
        }

        CbtExamLog::updateOrCreate(
            [
                'cbt_schedule_id' => $schedule->id,
                'student_id' => $student->id,
                'log_type' => CbtExamLog::LOG_TYPE_START,
            ],
            [
                'ip_address' => $request->ip(),
                'user_agent' => substr($userAgent, 0, 255),
                'device' => $deviceSignature,
                'is_reset' => false,
                'violation_reason' => null,
                'logged_at' => now(),
            ]
        );

        return response()->json([
            'ok' => true,
            'redirect_url' => route('cbt.siswa.ujian.kerjakan', $schedule),
        ]);
    }

    public function kerjakan(Request $request, CbtSchedule $schedule): View|RedirectResponse
    {
        $student = $this->resolveStudent($request);
        $entry = $this->eligibilityService->findEligibleScheduleForStudent($student, $schedule);

        if (! $entry) {
            abort(403, 'Akses ujian ditolak.');
        }

        $duration = CbtStudentDuration::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->first();

        if (! $duration || $duration->status === CbtStudentDuration::STATUS_NOT_STARTED) {
            return redirect()->route('cbt.siswa.ujian.konfirmasi', $schedule);
        }

        if ($duration->status === CbtStudentDuration::STATUS_FINISHED) {
            return redirect()->route('cbt.siswa.ujian.hasil', $schedule);
        }

        if ($this->isSessionLocked($schedule, $student, $request)) {
            return redirect()->route('cbt.siswa.ujian.konfirmasi', $schedule)
                ->with('error', 'Sesi ujian Anda terkunci. Silakan minta Reset Login ke pengawas ruang.');
        }

        $schedule->load(['questionBank.subject', 'ujianJenis']);
        $totalQuestions = CbtStudentQuestion::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->count();

        $timer = $this->timerService->checkTimer($schedule, $duration);

        return view('cbt.siswa.ujian', compact(
            'schedule',
            'student',
            'duration',
            'totalQuestions',
            'timer'
        ));
    }

    public function loadQuestion(Request $request, CbtSchedule $schedule, int $aliasNumber): JsonResponse
    {
        $student = $this->resolveStudent($request);
        $duration = CbtStudentDuration::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->first();

        if (! $duration || $duration->status !== CbtStudentDuration::STATUS_IN_PROGRESS) {
            return response()->json(['ok' => false, 'message' => 'Sesi ujian tidak aktif.'], 403);
        }

        if ($this->isSessionLocked($schedule, $student, $request)) {
            return response()->json([
                'ok' => false,
                'locked' => true,
                'message' => 'Sesi ujian Anda dikunci karena pelanggaran/perangkat berbeda. Hubungi pengawas.',
            ], 423);
        }

        $timer = $this->timerService->checkTimer($schedule, $duration);
        if ($this->isExamTimeExpired($schedule, $timer)) {
            return response()->json([
                'ok' => false,
                'time_up' => true,
                'message' => 'Waktu pengerjaan ujian telah habis.',
            ], 403);
        }

        $allQuestions = CbtStudentQuestion::query()
            ->with('question')
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->orderBy('alias_number')
            ->get();

        /** @var CbtStudentQuestion|null $current */
        $current = $allQuestions->firstWhere('alias_number', $aliasNumber) ?? $allQuestions->first();
        if (! $current || ! $current->question) {
            return response()->json(['ok' => false, 'message' => 'Soal tidak ditemukan.'], 404);
        }

        $rawQuestion = $current->question;
        $displayOptions = $this->formatOptionsForClient($rawQuestion, $current->option_aliases);

        $modalGrid = $allQuestions->map(fn (CbtStudentQuestion $sq): array => [
            'alias_number' => (int) $sq->alias_number,
            'answered' => $this->hasStudentAnswer($sq->student_answer),
            'is_doubtful' => (bool) $sq->is_doubtful,
        ])->values()->all();

        // Penting: answer_key & answer_alias TIDAK pernah dikirim ke client
        return response()->json([
            'ok' => true,
            'question' => [
                'student_question_id' => $current->id,
                'alias_number' => (int) $current->alias_number,
                'question_type' => (int) $current->question_type,
                'question_html' => $rawQuestion->question_html,
                'options' => $displayOptions,
                'option_aliases' => $current->option_aliases,
                'student_answer' => $current->student_answer,
                'is_doubtful' => (bool) $current->is_doubtful,
            ],
            'modal_grid' => $modalGrid,
            'total_questions' => $allQuestions->count(),
            'timer' => $timer,
        ]);
    }

    public function saveAnswer(Request $request, CbtSchedule $schedule): JsonResponse
    {
        $student = $this->resolveStudent($request);
        $duration = CbtStudentDuration::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->first();

        if (! $duration || $duration->status !== CbtStudentDuration::STATUS_IN_PROGRESS) {
            return response()->json(['ok' => false, 'message' => 'Sesi ujian sudah berakhir.'], 403);
        }

        if ($this->isSessionLocked($schedule, $student, $request)) {
            return response()->json(['ok' => false, 'locked' => true, 'message' => 'Sesi terkunci.'], 423);
        }

        $timer = $this->timerService->checkTimer($schedule, $duration);
        if ($this->isExamTimeExpired($schedule, $timer)) {
            return response()->json(['ok' => false, 'time_up' => true, 'message' => 'Waktu pengerjaan ujian telah habis.'], 403);
        }

        $validated = $request->validate([
            'student_question_id' => ['required', 'integer'],
            'answer' => ['nullable', 'array'],
            'is_doubtful' => ['nullable', 'boolean'],
        ]);

        $studentQuestion = CbtStudentQuestion::query()
            ->where('id', (int) $validated['student_question_id'])
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->firstOrFail();

        $answerPayload = $validated['answer'] ?? null;
        if ($answerPayload === []) {
            $answerPayload = null;
        }

        if ($answerPayload !== null && strlen((string) json_encode($answerPayload)) > 65535) {
            return response()->json(['ok' => false, 'message' => 'Ukuran jawaban melebihi batas.'], 422);
        }

        $studentQuestion->update([
            'student_answer' => $answerPayload,
            'is_doubtful' => (bool) ($validated['is_doubtful'] ?? $studentQuestion->is_doubtful),
        ]);

        $duration->update([
            'elapsed_seconds' => $timer['elapsed_seconds'],
            'elapsed_time' => $this->timerService->formatHms($timer['elapsed_seconds']),
        ]);

        return response()->json([
            'ok' => true,
            'answered' => $this->hasStudentAnswer($answerPayload),
            'is_doubtful' => (bool) $studentQuestion->is_doubtful,
            'timer' => $timer,
        ]);
    }

    public function leaveExam(Request $request, CbtSchedule $schedule): JsonResponse
    {
        $student = $this->resolveStudent($request);

        if (! $schedule->reset_login_lock) {
            return response()->json(['ok' => true, 'locked' => false]);
        }

        $reason = trim((string) $request->input('reason', 'tab_switch'));

        CbtExamLog::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->where('log_type', CbtExamLog::LOG_TYPE_START)
            ->update([
                'user_agent' => 'illegal agent',
                'device' => 'illegal device',
                'violation_reason' => substr($reason, 0, 100),
                'is_reset' => false,
                'logged_at' => now(),
            ]);

        return response()->json(['ok' => true, 'locked' => true]);
    }

    public function finishExam(Request $request, CbtSchedule $schedule): JsonResponse
    {
        $student = $this->resolveStudent($request);

        $outcome = DB::transaction(function () use ($request, $schedule, $student): array {
            $duration = CbtStudentDuration::query()
                ->where('cbt_schedule_id', $schedule->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($duration->status === CbtStudentDuration::STATUS_FINISHED) {
                return ['already_finished' => true, 'blocked' => false, 'message' => null];
            }

            $timer = $this->timerService->checkTimer($schedule, $duration);
            if (! $timer['can_finish']) {
                $waitMinutes = max(1, (int) ceil(($timer['min_finish_seconds'] - $timer['elapsed_seconds']) / 60));

                return [
                    'already_finished' => false,
                    'blocked' => true,
                    'message' => "Tombol selesai baru aktif setelah {$schedule->min_finish_minutes} menit (tunggu sekitar {$waitMinutes} menit lagi).",
                ];
            }

            $duration->update([
                'status' => CbtStudentDuration::STATUS_FINISHED,
                'elapsed_seconds' => $timer['elapsed_seconds'],
                'elapsed_time' => $this->timerService->formatHms($timer['elapsed_seconds']),
                'finished_at' => now(),
            ]);

            CbtExamLog::create([
                'cbt_schedule_id' => $schedule->id,
                'student_id' => $student->id,
                'log_type' => CbtExamLog::LOG_TYPE_FINISH,
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
                'device' => $this->buildDeviceSignature($request),
                'logged_at' => now(),
            ]);

            return ['already_finished' => false, 'blocked' => false, 'message' => null];
        });

        if ($outcome['blocked']) {
            return response()->json([
                'ok' => false,
                'message' => $outcome['message'],
            ], 422);
        }

        if (! $outcome['already_finished'] && class_exists(ScoringService::class)) {
            app(ScoringService::class)->calculateForStudent($schedule, $student);
        }

        return response()->json([
            'ok' => true,
            'redirect_url' => route('cbt.siswa.ujian.hasil', $schedule),
        ]);
    }

    public function hasil(Request $request, CbtSchedule $schedule): View|RedirectResponse
    {
        $student = $this->resolveStudent($request);
        $duration = CbtStudentDuration::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->first();

        if (! $duration || $duration->status !== CbtStudentDuration::STATUS_FINISHED) {
            return redirect()->route('cbt.siswa.ujian.konfirmasi', $schedule);
        }

        $schedule->load(['questionBank.subject', 'ujianJenis']);
        $score = CbtStudentScore::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->first();

        return view('cbt.siswa.hasil', compact('schedule', 'student', 'duration', 'score'));
    }

    private function resolveStudent(Request $request): Student
    {
        $student = $request->user()?->student()->with(['user', 'schoolClass'])->first();
        if (! $student) {
            abort(403, 'Akun Anda tidak terhubung ke data siswa aktif.');
        }

        return $student;
    }

    private function buildDeviceSignature(Request $request): string
    {
        return hash('sha256', (string) $request->userAgent().'|'.(string) $request->header('Accept-Language'));
    }

    private function isSessionLocked(CbtSchedule $schedule, Student $student, Request $request): bool
    {
        if (! $schedule->reset_login_lock) {
            return false;
        }

        $latestLog = CbtExamLog::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->where('log_type', CbtExamLog::LOG_TYPE_START)
            ->latest('id')
            ->first();

        if (! $latestLog || $latestLog->is_reset) {
            return false;
        }

        if ($latestLog->user_agent === 'illegal agent' || filled($latestLog->violation_reason)) {
            return true;
        }

        $deviceSignature = $this->buildDeviceSignature($request);

        return $latestLog->device !== null && $latestLog->device !== $deviceSignature;
    }

    /**
     * @param  array{is_time_up: bool}  $timer
     */
    private function isExamTimeExpired(CbtSchedule $schedule, array $timer): bool
    {
        return $timer['is_time_up'] || ($schedule->end_date !== null && now()->gt($schedule->end_date));
    }

    /**
     * Format opsi soal untuk client (memetakan option_aliases untuk PG tipe 1).
     *
     * @param  array<string, string>|null  $optionAliases
     */
    private function formatOptionsForClient(CbtQuestion $question, ?array $optionAliases): mixed
    {
        $options = $question->options;
        if ((int) $question->question_type !== CbtQuestion::TYPE_PG || ! is_array($options)) {
            return $options;
        }

        if (empty($optionAliases)) {
            return $options;
        }

        $mapped = [];
        foreach ($optionAliases as $displayKey => $origKey) {
            if (array_key_exists($origKey, $options)) {
                $mapped[$displayKey] = $options[$origKey];
            }
        }

        return $mapped;
    }

    private function hasStudentAnswer(mixed $answer): bool
    {
        if ($answer === null || $answer === '' || $answer === []) {
            return false;
        }

        if (is_array($answer) && array_key_exists('value', $answer)) {
            $val = $answer['value'];

            return $val !== null && $val !== '' && $val !== [];
        }

        return true;
    }
}
