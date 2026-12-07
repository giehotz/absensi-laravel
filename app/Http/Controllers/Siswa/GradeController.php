<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\AssessmentPackage;
use App\Models\Cbt\CbtRecapScore;
use App\Models\Cbt\CbtStudentScore;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class GradeController extends Controller
{
    /**
     * Tampilkan capaian nilai sumatif siswa untuk paket-paket yang sudah berstatus locked
     * beserta nilai ujian CBT resmi yang telah dirilis.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $student = $user->student ?? Student::where('user_id', $user->id)->firstOrFail();

        $packages = AssessmentPackage::with([
            'subject',
            'teacher.user',
            'academicYear',
            'assessments' => function ($q) use ($student) {
                $q->with(['scores' => function ($sq) use ($student) {
                    $sq->where('student_id', $student->id);
                }]);
            },
        ])
            ->where('school_class_id', $student->school_class_id)
            ->where('status', 'locked')
            ->get();

        $recapScores = CbtRecapScore::query()
            ->with(['recap.subject', 'recap.ujianJenis', 'recap.academicYear', 'recap.schedule'])
            ->where('student_id', $student->id)
            ->whereHas('recap.schedule', function (Builder $q): void {
                $q->where(function (Builder $sq): void {
                    $sq->where('show_result', true)
                        ->orWhere('is_recapped', true);
                });
            })
            ->get();

        $recapScheduleIds = $recapScores
            ->map(fn (CbtRecapScore $rs): ?int => $rs->recap?->cbt_schedule_id)
            ->filter()
            ->unique()
            ->values();

        $liveReleasedScores = CbtStudentScore::query()
            ->with(['schedule.questionBank.subject', 'schedule.ujianJenis', 'schedule.academicYear'])
            ->where('student_id', $student->id)
            ->whereHas('schedule', fn (Builder $q) => $q->where('show_result', true))
            ->when(
                $recapScheduleIds->isNotEmpty(),
                fn (Builder $q) => $q->whereNotIn('cbt_schedule_id', $recapScheduleIds)
            )
            ->get();

        $cbtGrades = collect();

        foreach ($recapScores as $rs) {
            $recap = $rs->recap;
            $cbtGrades->push([
                'subject' => $recap?->subject?->name ?? 'Mata Pelajaran',
                'title' => $recap?->exam_title ?? 'Ujian CBT',
                'jenis' => $recap?->ujianJenis?->kode_jenis ?? 'CBT',
                'date' => $recap?->exam_date,
                'raw_score' => (float) $rs->total_score,
                'final_score' => (float) ($rs->katrol_score ?? $rs->total_score),
                'kkm' => (float) ($recap?->bank_config_snapshot['kkm'] ?? 75),
                'source' => 'Arsip Rekap',
            ]);
        }

        foreach ($liveReleasedScores as $ss) {
            $schedule = $ss->schedule;
            $bank = $schedule?->questionBank;
            $cbtGrades->push([
                'subject' => $bank?->subject?->name ?? 'Mata Pelajaran',
                'title' => $schedule?->ujianJenis?->nama_jenis ?? 'Ujian CBT',
                'jenis' => $schedule?->ujianJenis?->kode_jenis ?? 'CBT',
                'date' => $schedule?->start_date,
                'raw_score' => (float) $ss->total_score,
                'final_score' => (float) ($ss->katrol_score ?? $ss->total_score),
                'kkm' => (float) ($bank?->kkm ?? 75),
                'source' => 'Hasil CBT',
            ]);
        }

        $cbtGrades = $cbtGrades
            ->sortByDesc(fn (array $row): int => $row['date']?->timestamp ?? 0)
            ->values();

        return view('siswa.grades.index', compact('student', 'packages', 'cbtGrades'));
    }
}
