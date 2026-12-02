<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Cbt\CbtQuestionBank;
use App\Models\Cbt\CbtSchedule;
use App\Models\Ujian\UjianJadwal;
use App\Models\Ujian\UjianJenis;
use App\Models\Ujian\UjianPeriode;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalCbtController extends Controller
{
    public function index(Request $request): View
    {
        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();
        $activeYear = AcademicYear::activeSemester();
        $selectedYearId = $request->query('academic_year_id', $activeYear?->id ? (string) $activeYear->id : '');

        $schedules = CbtSchedule::query()
            ->with(['academicYear', 'ujianPeriode', 'ujianJenis', 'questionBank.subject', 'questionBank.teacher.user'])
            ->withCount(['studentDurations', 'studentQuestions'])
            ->when($selectedYearId !== '', fn ($q) => $q->where('academic_year_id', (int) $selectedYearId))
            ->when($request->filled('ujian_periode_id'), fn ($q) => $q->where('ujian_periode_id', $request->integer('ujian_periode_id')))
            ->orderByDesc('start_date')
            ->orderBy('jam_ke')
            ->paginate(20)
            ->withQueryString();

        $periodes = UjianPeriode::query()->orderByDesc('id')->get();
        $canManage = $this->canManage($request);

        return view('cbt.jadwal.index', compact(
            'schedules',
            'academicYears',
            'selectedYearId',
            'periodes',
            'canManage'
        ));
    }

    public function create(Request $request): View
    {
        $this->authorizeManage($request);

        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();
        $activeYear = AcademicYear::activeSemester() ?? $academicYears->first();
        $periodes = UjianPeriode::query()->orderByDesc('id')->get();
        $jenisList = UjianJenis::query()->orderBy('nama_jenis')->get();
        $banks = CbtQuestionBank::query()
            ->with(['subject', 'teacher.user'])
            ->where('is_active', true)
            ->orderBy('bank_code')
            ->get();

        $jadwal = null;
        if ($request->filled('ujian_jadwal_id')) {
            $ujianJadwal = UjianJadwal::with('periode')->find($request->integer('ujian_jadwal_id'));
            if ($ujianJadwal) {
                $dateStr = $ujianJadwal->tanggal_ujian?->format('Y-m-d') ?? now()->format('Y-m-d');
                $startTime = substr((string) ($ujianJadwal->jam_mulai ?: '07:30'), 0, 5);
                $endTime = substr((string) ($ujianJadwal->jam_selesai ?: '09:30'), 0, 5);

                $jadwal = new CbtSchedule([
                    'academic_year_id' => $activeYear?->id,
                    'ujian_periode_id' => $ujianJadwal->ujian_periode_id,
                    'ujian_jadwal_id' => $ujianJadwal->id,
                    'ujian_jenis_id' => $ujianJadwal->periode?->ujian_jenis_id,
                    'start_date' => Carbon::parse("{$dateStr} {$startTime}"),
                    'end_date' => Carbon::parse("{$dateStr} {$endTime}"),
                    'duration_minutes' => $ujianJadwal->durasi_menit ?: 60,
                    'jam_ke' => $ujianJadwal->sesi_ke ?: 1,
                ]);
            }
        }

        return view('cbt.jadwal.create', compact(
            'academicYears',
            'activeYear',
            'periodes',
            'jenisList',
            'banks',
            'jadwal'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManage($request);
        $data = $this->validateSchedule($request);

        CbtSchedule::create($data);

        return redirect()->route('cbt.manage.jadwal.index')
            ->with('success', 'Jadwal CBT berhasil dibuat.');
    }

    public function edit(Request $request, CbtSchedule $jadwal): View
    {
        $this->authorizeManage($request);

        $academicYears = AcademicYear::query()->orderByDesc('start_date')->get();
        $periodes = UjianPeriode::query()->orderByDesc('id')->get();
        $jenisList = UjianJenis::query()->orderBy('nama_jenis')->get();
        $banks = CbtQuestionBank::query()
            ->with(['subject', 'teacher.user'])
            ->where('is_active', true)
            ->orderBy('bank_code')
            ->get();

        return view('cbt.jadwal.edit', compact(
            'jadwal',
            'academicYears',
            'periodes',
            'jenisList',
            'banks'
        ));
    }

    public function update(Request $request, CbtSchedule $jadwal): RedirectResponse
    {
        $this->authorizeManage($request);
        $data = $this->validateSchedule($request);

        $jadwal->update($data);

        return redirect()->route('cbt.manage.jadwal.index')
            ->with('success', 'Jadwal CBT berhasil diperbarui.');
    }

    public function destroy(Request $request, CbtSchedule $jadwal): RedirectResponse
    {
        $this->authorizeManage($request);

        if ($jadwal->studentDurations()->exists()) {
            return back()->with('error', 'Jadwal tidak dapat dihapus karena sudah ada peserta yang mengerjakan.');
        }

        $jadwal->delete();

        return redirect()->route('cbt.manage.jadwal.index')
            ->with('success', 'Jadwal CBT berhasil dihapus.');
    }

    public function toggleActive(Request $request, CbtSchedule $jadwal): RedirectResponse
    {
        $this->authorizeManage($request);
        $jadwal->update(['is_active' => ! $jadwal->is_active]);

        $statusText = $jadwal->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Jadwal CBT berhasil {$statusText}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSchedule(Request $request): array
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

        return array_merge($validated, [
            'shuffle_questions' => $request->boolean('shuffle_questions'),
            'shuffle_options' => $request->boolean('shuffle_options'),
            'show_result' => $request->boolean('show_result'),
            'require_token' => $request->boolean('require_token'),
            'reset_login_lock' => $request->boolean('reset_login_lock'),
            'allow_repeat' => $request->boolean('allow_repeat'),
            'is_active' => $request->boolean('is_active', true),
        ]);
    }

    private function canManage(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && ($user->isAdmin() || $user->isPanitiaUjian());
    }

    private function authorizeManage(Request $request): void
    {
        if (! $this->canManage($request)) {
            abort(403, 'Hanya Admin atau Panitia Ujian yang dapat mengelola Jadwal CBT.');
        }
    }
}
