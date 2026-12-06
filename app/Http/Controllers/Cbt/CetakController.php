<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Cbt\Concerns\ResolvesCbtScheduleScope;
use App\Http\Controllers\Controller;
use App\Models\AttendanceSetting;
use App\Models\Cbt\CbtExamLog;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentDuration;
use App\Models\Cbt\CbtStudentQuestion;
use App\Models\Cbt\CbtStudentScore;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Ujian\UjianPengaturanTtd;
use App\Models\Ujian\UjianPeriode;
use App\Services\Cbt\ItemAnalysisService;
use App\Services\Cbt\RecapService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CetakController extends Controller
{
    use ResolvesCbtScheduleScope;

    public function nilai(Request $request, CbtSchedule $schedule): View
    {
        $this->authorizeScheduleRead($request, $schedule);
        $schedule->load(['questionBank.subject', 'questionBank.teacher.user', 'ujianJenis', 'ujianPeriode', 'academicYear']);

        $selectedClassId = $request->filled('school_class_id') ? $request->integer('school_class_id') : null;

        $scores = CbtStudentScore::query()
            ->with(['student.schoolClass', 'student.user'])
            ->where('cbt_schedule_id', $schedule->id)
            ->when($selectedClassId, function ($q) use ($selectedClassId): void {
                $q->whereHas('student', fn ($sq) => $sq->where('school_class_id', $selectedClassId));
            })
            ->orderByDesc('total_score')
            ->get();

        $selectedClass = $selectedClassId ? SchoolClass::find($selectedClassId) : null;
        $ttd = $this->resolveTtd($schedule);

        return view('cbt.cetak.nilai', compact('schedule', 'scores', 'selectedClass', 'ttd'));
    }

    public function koreksi(Request $request, CbtSchedule $schedule, Student $student): View
    {
        $this->authorizeScheduleRead($request, $schedule);
        $schedule->load(['questionBank.subject', 'questionBank.teacher.user', 'ujianJenis', 'ujianPeriode', 'academicYear']);
        $student->load(['user', 'schoolClass']);

        $studentQuestions = CbtStudentQuestion::query()
            ->with('question')
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->orderBy('question_type')
            ->orderBy('original_number')
            ->get();

        $score = CbtStudentScore::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->first();

        $ttd = $this->resolveTtd($schedule);

        return view('cbt.cetak.koreksi', compact('schedule', 'student', 'studentQuestions', 'score', 'ttd'));
    }

    public function analisis(Request $request, CbtSchedule $schedule, ItemAnalysisService $itemAnalysisService): View
    {
        $this->authorizeScheduleRead($request, $schedule);
        $schedule->load(['questionBank.subject', 'questionBank.teacher.user', 'ujianJenis', 'ujianPeriode', 'academicYear']);

        $analysis = $itemAnalysisService->analyzeSchedule($schedule);
        $ttd = $this->resolveTtd($schedule);

        return view('cbt.cetak.analisis', compact('schedule', 'analysis', 'ttd'));
    }

    public function beritaAcara(Request $request, CbtSchedule $schedule): View
    {
        $this->authorizeScheduleRead($request, $schedule);
        $schedule->load(['questionBank.subject', 'questionBank.teacher.user', 'ujianJenis', 'ujianPeriode', 'academicYear']);

        $durations = CbtStudentDuration::query()
            ->with(['student.schoolClass', 'student.user'])
            ->where('cbt_schedule_id', $schedule->id)
            ->get();

        $totalStarted = $durations->count();
        $totalFinished = $durations->where('status', CbtStudentDuration::STATUS_FINISHED)->count();
        $totalViolations = CbtExamLog::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->whereNotNull('violation_reason')
            ->count();
        $ttd = $this->resolveTtd($schedule);

        return view('cbt.cetak.berita_acara', compact(
            'schedule',
            'durations',
            'totalStarted',
            'totalFinished',
            'totalViolations',
            'ttd'
        ));
    }

    public function dkn(Request $request, SchoolClass $schoolClass, RecapService $recapService): View
    {
        $schoolClass->loadMissing('homeroomTeacher.user');
        $periode = $request->filled('ujian_periode_id')
            ? UjianPeriode::findOrFail($request->integer('ujian_periode_id'))
            : UjianPeriode::where('is_active', true)->orderByDesc('id')->firstOrFail();

        $source = (string) $request->query('source', 'final');
        if (! in_array($source, ['final', 'raw'], true)) {
            $source = 'final';
        }

        $leger = $recapService->buildClassLeger($periode, $schoolClass, $source);
        $pengaturan = UjianPengaturanTtd::query()
            ->where('ujian_periode_id', $periode->id)
            ->first()
            ?? UjianPengaturanTtd::query()->where('is_active', true)->first();
        $setting = AttendanceSetting::query()->first();

        $ttd = [
            'tempat' => $pengaturan?->tempat_penetapan ?: 'Banyumas',
            'tanggal' => $pengaturan?->tanggal_penetapan?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y'),
            'jabatan_kepala' => $pengaturan?->jabatan_penandatangan ?: 'Kepala Madrasah',
            'nama_kepala' => $pengaturan?->nama_kepala ?: ($setting?->headmaster_name ?? '.........................'),
            'nip_kepala' => $pengaturan?->nip_kepala ?: ($setting?->headmaster_nip ?? '-'),
            'nama_wali' => $schoolClass->homeroomTeacher?->user?->name ?? '.........................',
            'nip_wali' => $schoolClass->homeroomTeacher?->nip ?? '-',
        ];

        return view('cbt.cetak.dkn', compact('periode', 'schoolClass', 'source', 'leger', 'ttd'));
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveTtd(CbtSchedule $schedule): array
    {
        $pengaturan = UjianPengaturanTtd::query()
            ->where('ujian_periode_id', $schedule->ujian_periode_id)
            ->first()
            ?? UjianPengaturanTtd::query()->where('is_active', true)->first();

        $setting = AttendanceSetting::query()->first();

        return [
            'tempat' => $pengaturan?->tempat_penetapan ?: 'Banyumas',
            'tanggal' => $pengaturan?->tanggal_penetapan?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y'),
            'jabatan_kepala' => $pengaturan?->jabatan_penandatangan ?: 'Kepala Madrasah',
            'nama_kepala' => $pengaturan?->nama_kepala ?: ($setting?->headmaster_name ?? '.........................'),
            'nip_kepala' => $pengaturan?->nip_kepala ?: ($setting?->headmaster_nip ?? '-'),
            'nama_guru' => $schedule->questionBank?->teacher?->user?->name ?? '.........................',
            'nip_guru' => $schedule->questionBank?->teacher?->nip ?? '-',
        ];
    }
}
