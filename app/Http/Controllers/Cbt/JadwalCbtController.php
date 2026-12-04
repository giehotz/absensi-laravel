<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtQuestionBank;
use App\Models\Cbt\CbtSchedule;
use App\Models\Ujian\UjianJadwal;
use App\Models\Ujian\UjianJenis;
use App\Models\Ujian\UjianPeriode;
use App\Policies\CbtSchedulePolicy;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JadwalCbtController extends Controller
{
    public function index(Request $request, CbtSchedulePolicy $policy): View
    {
        Gate::authorize('viewAny', CbtSchedule::class);

        $user = $request->user();
        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();
        $activeYear = AcademicYear::activeSemester();
        $selectedYearId = $request->query('academic_year_id', $activeYear?->id ? (string) $activeYear->id : '');
        $configStatus = (string) $request->query('config_status', '');
        $source = (string) $request->query('source', '');

        $isAdminOrPanitia = $user !== null && ($user->isAdmin() || $user->isPanitiaUjian());
        $isKepala = $user !== null && $user->isKepala();
        $isTeacherScoped = $user !== null && ! $isAdminOrPanitia && ! $isKepala && $user->isGuru() && $user->teacher !== null;

        $query = CbtSchedule::query()
            ->with([
                'academicYear',
                'ujianPeriode',
                'ujianJenis',
                'ujianJadwal.subject',
                'ujianJadwal.schoolClass',
                'questionBank.subject',
                'questionBank.teacher.user',
            ])
            ->withCount(['studentDurations', 'studentQuestions'])
            ->when($selectedYearId !== '', fn (Builder $q) => $q->where('academic_year_id', (int) $selectedYearId))
            ->when($request->filled('ujian_periode_id'), fn (Builder $q) => $q->where('ujian_periode_id', $request->integer('ujian_periode_id')))
            ->when($configStatus === 'waiting_bank', fn (Builder $q) => $q->whereNull('cbt_question_bank_id'))
            ->when($configStatus === 'ready_inactive', fn (Builder $q) => $q->whereNotNull('cbt_question_bank_id')->where('is_active', false))
            ->when($configStatus === 'active', fn (Builder $q) => $q->whereNotNull('cbt_question_bank_id')->where('is_active', true))
            ->when($source === 'master', fn (Builder $q) => $q->whereNotNull('ujian_jadwal_id'))
            ->when($source === 'manual', fn (Builder $q) => $q->whereNull('ujian_jadwal_id'))
            ->orderBy('start_date')
            ->orderBy('jam_ke');

        if ($isTeacherScoped) {
            $teacher = $user->teacher;
            $query->whereNotNull('ujian_jadwal_id');

            if ($teacher->hasTeachingRestrictions()) {
                $subjectIds = $teacher->assignments()->pluck('subject_id')->unique()->values()->all();
                $query->whereHas('ujianJadwal', fn (Builder $q) => $q->whereIn('subject_id', empty($subjectIds) ? [0] : $subjectIds));
            }
        }

        $schedules = $query->paginate(20)->withQueryString();

        if ($isTeacherScoped) {
            $teacher = $user->teacher;
            $schedules->setCollection(
                $schedules->getCollection()->filter(
                    fn (CbtSchedule $sch): bool => $policy->teacherMatchesSchedule($teacher, $sch)
                )->values()
            );
        }

        $periodes = UjianPeriode::query()->orderByDesc('id')->get();
        $canCreateManual = $isAdminOrPanitia;
        $canConfigure = $isAdminOrPanitia || $isTeacherScoped;

        return view('cbt.jadwal.index', compact(
            'schedules',
            'academicYears',
            'selectedYearId',
            'configStatus',
            'source',
            'periodes',
            'canCreateManual',
            'canConfigure',
            'isAdminOrPanitia'
        ));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', CbtSchedule::class);

        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();
        $activeYear = AcademicYear::activeSemester();
        $periodes = UjianPeriode::query()->orderByDesc('id')->get();
        $jenisList = UjianJenis::query()->orderBy('nama_jenis')->get();
        $banks = CbtQuestionBank::query()
            ->with(['subject', 'teacher.user'])
            ->withCount(['questions as active_questions_count' => fn (Builder $q) => $q->displayed()])
            ->where('is_active', true)
            ->orderBy('bank_code')
            ->get();

        $jadwal = new CbtSchedule;
        $jadwal->ujian_jadwal_id = null;

        if ($request->filled('ujian_jadwal_id')) {
            $master = UjianJadwal::with('periode')->find($request->integer('ujian_jadwal_id'));
            if ($master) {
                $dateStr = $master->tanggal_ujian?->format('Y-m-d') ?? now()->format('Y-m-d');
                $startTime = substr((string) ($master->jam_mulai ?: '07:30'), 0, 5);
                $endTime = substr((string) ($master->jam_selesai ?: '09:30'), 0, 5);

                $jadwal->ujian_jadwal_id = $master->id;
                $jadwal->ujian_periode_id = $master->ujian_periode_id;
                $jadwal->ujian_jenis_id = $master->periode?->ujian_jenis_id;
                $jadwal->academic_year_id = $activeYear?->id;
                $jadwal->start_date = Carbon::parse("{$dateStr} {$startTime}");
                $jadwal->end_date = Carbon::parse("{$dateStr} {$endTime}");
                $jadwal->duration_minutes = $master->durasi_menit ?: 60;
                $jadwal->jam_ke = $master->sesi_ke ?: 1;
            }
        }

        $isLinkedToMaster = false;
        $hasStudentDurations = false;
        $isAdminOrPanitia = true;

        return view('cbt.jadwal.create', compact(
            'jadwal',
            'academicYears',
            'activeYear',
            'periodes',
            'jenisList',
            'banks',
            'isLinkedToMaster',
            'hasStudentDurations',
            'isAdminOrPanitia'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', CbtSchedule::class);
        $data = $this->validateManualSchedule($request);

        if ($data['is_active']) {
            if (! $this->bankHasActiveQuestions((int) $data['cbt_question_bank_id'])) {
                return back()->withErrors([
                    'is_active' => 'Jadwal tidak dapat diaktifkan karena Bank Soal belum memiliki soal aktif.',
                ])->withInput();
            }
        }

        CbtSchedule::create($data);

        return redirect()->route('cbt.manage.jadwal.index')
            ->with('success', 'Jadwal CBT susulan berhasil dibuat.');
    }

    public function edit(Request $request, CbtSchedule $jadwal, CbtSchedulePolicy $policy): View
    {
        Gate::authorize('update', $jadwal);

        $jadwal->load(['ujianJadwal.subject', 'ujianJadwal.schoolClass', 'ujianPeriode', 'ujianJenis', 'questionBank']);
        $user = $request->user();

        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();
        $activeYear = AcademicYear::activeSemester();
        $periodes = UjianPeriode::query()->orderByDesc('id')->get();
        $jenisList = UjianJenis::query()->orderBy('nama_jenis')->get();

        $banks = CbtQuestionBank::query()
            ->with(['subject', 'teacher.user'])
            ->withCount(['questions as active_questions_count' => fn (Builder $q) => $q->displayed()])
            ->where('is_active', true)
            ->orderBy('bank_code')
            ->get()
            ->filter(fn (CbtQuestionBank $bank): bool => $policy->canUseBankForSchedule($user, $jadwal, $bank))
            ->values();

        $isLinkedToMaster = $jadwal->ujian_jadwal_id !== null;
        $hasStudentDurations = $jadwal->studentDurations()->exists();
        $isAdminOrPanitia = $user !== null && ($user->isAdmin() || $user->isPanitiaUjian());

        return view('cbt.jadwal.edit', compact(
            'jadwal',
            'academicYears',
            'activeYear',
            'periodes',
            'jenisList',
            'banks',
            'isLinkedToMaster',
            'hasStudentDurations',
            'isAdminOrPanitia'
        ));
    }

    public function update(Request $request, CbtSchedule $jadwal, CbtSchedulePolicy $policy): RedirectResponse
    {
        Gate::authorize('update', $jadwal);

        $jadwal->load('ujianJadwal');
        $user = $request->user();
        $hasStudentDurations = $jadwal->studentDurations()->exists();

        if ($jadwal->ujian_jadwal_id !== null) {
            $validated = $request->validate([
                'cbt_question_bank_id' => ['nullable', 'exists:cbt_question_banks,id'],
                'min_finish_minutes' => ['required', 'integer', 'min:0', 'lte:'.max(0, (int) $jadwal->duration_minutes)],
            ], [
                'min_finish_minutes.lte' => "Minimal waktu selesai tidak boleh melebihi durasi ujian ({$jadwal->duration_minutes} menit).",
            ]);

            $data = [
                'cbt_question_bank_id' => $validated['cbt_question_bank_id'] ?? null,
                'min_finish_minutes' => (int) $validated['min_finish_minutes'],
            ] + $this->extractTechnicalFlags($request);
        } else {
            $data = $this->validateManualSchedule($request);
        }

        $requestedBankId = $data['cbt_question_bank_id'] ? (int) $data['cbt_question_bank_id'] : null;
        $currentBankId = $jadwal->cbt_question_bank_id ? (int) $jadwal->cbt_question_bank_id : null;

        if ($hasStudentDurations && $requestedBankId !== $currentBankId) {
            return back()->withErrors([
                'cbt_question_bank_id' => 'Bank Soal tidak dapat diubah karena sudah ada peserta yang mengerjakan ujian ini.',
            ])->withInput();
        }

        if ($requestedBankId !== null) {
            $bank = CbtQuestionBank::findOrFail($requestedBankId);
            if (! $policy->canUseBankForSchedule($user, $jadwal, $bank)) {
                if (! ($user->isAdmin() || $user->isPanitiaUjian())) {
                    abort(403, 'Anda tidak berhak menggunakan Bank Soal ini untuk jadwal tersebut.');
                }

                return back()->withErrors([
                    'cbt_question_bank_id' => 'Bank Soal yang dipilih tidak sesuai dengan mata pelajaran atau tingkat jadwal ujian.',
                ])->withInput();
            }
        }

        if ($data['is_active']) {
            if ($requestedBankId === null) {
                return back()->withErrors([
                    'is_active' => 'Jadwal tidak dapat diaktifkan sebelum Bank Soal dipilih.',
                ])->withInput();
            }

            if (! $this->bankHasActiveQuestions($requestedBankId)) {
                return back()->withErrors([
                    'is_active' => 'Jadwal tidak dapat diaktifkan karena Bank Soal belum memiliki soal aktif.',
                ])->withInput();
            }
        }

        $jadwal->update($data);

        return redirect()->route('cbt.manage.jadwal.index')
            ->with('success', 'Konfigurasi Jadwal CBT berhasil diperbarui.');
    }

    public function destroy(Request $request, CbtSchedule $jadwal): RedirectResponse
    {
        Gate::authorize('delete', $jadwal);

        if ($jadwal->studentDurations()->exists()) {
            return back()->with('error', 'Jadwal tidak dapat dihapus karena sudah ada peserta yang mengerjakan.');
        }

        $jadwal->delete();

        return redirect()->route('cbt.manage.jadwal.index')
            ->with('success', 'Jadwal CBT berhasil dihapus.');
    }

    public function toggleActive(Request $request, CbtSchedule $jadwal): RedirectResponse
    {
        Gate::authorize('toggleActive', $jadwal);

        if (! $jadwal->is_active) {
            if ($jadwal->cbt_question_bank_id === null) {
                return back()->with('error', 'Jadwal tidak dapat diaktifkan sebelum Bank Soal dipilih.');
            }

            if (! $this->bankHasActiveQuestions((int) $jadwal->cbt_question_bank_id)) {
                return back()->with('error', 'Jadwal tidak dapat diaktifkan karena Bank Soal belum memiliki soal aktif.');
            }
        }

        $jadwal->update(['is_active' => ! $jadwal->is_active]);
        $statusText = $jadwal->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Jadwal CBT berhasil {$statusText}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateManualSchedule(Request $request): array
    {
        $validated = $request->validate([
            'academic_year_id' => ['required', 'exists:academic_years,id'],
            'ujian_periode_id' => ['nullable', 'exists:ujian_periode,id'],
            'ujian_jadwal_id' => ['nullable', 'exists:ujian_jadwal,id'],
            'ujian_jenis_id' => ['required', 'exists:ujian_jenis,id'],
            'cbt_question_bank_id' => ['required', 'exists:cbt_question_banks,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:300'],
            'min_finish_minutes' => ['required', 'integer', 'min:0', 'lte:duration_minutes'],
            'jam_ke' => ['required', 'integer', 'min:1', 'max:10'],
        ], [
            'end_date.after' => 'Tanggal selesai harus lebih lambat dari tanggal mulai.',
            'min_finish_minutes.lte' => 'Minimal waktu selesai tidak boleh melebihi durasi ujian.',
        ]);

        return array_merge($validated, $this->extractTechnicalFlags($request));
    }

    /**
     * @return array<string, bool>
     */
    private function extractTechnicalFlags(Request $request): array
    {
        return [
            'shuffle_questions' => $request->boolean('shuffle_questions'),
            'shuffle_options' => $request->boolean('shuffle_options'),
            'show_result' => $request->boolean('show_result'),
            'require_token' => $request->boolean('require_token'),
            'reset_login_lock' => $request->boolean('reset_login_lock'),
            'allow_repeat' => $request->boolean('allow_repeat'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function bankHasActiveQuestions(int $bankId): bool
    {
        return CbtQuestion::query()
            ->where('cbt_question_bank_id', $bankId)
            ->displayed()
            ->exists();
    }
}
