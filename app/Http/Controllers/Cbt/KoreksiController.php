<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Cbt\Concerns\ResolvesCbtScheduleScope;
use App\Http\Controllers\Controller;
use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentQuestion;
use App\Models\Cbt\CbtStudentScore;
use App\Models\Student;
use App\Services\Cbt\ScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KoreksiController extends Controller
{
    use ResolvesCbtScheduleScope;

    public function show(Request $request, CbtSchedule $schedule, Student $student): View
    {
        $this->authorizeScheduleRead($request, $schedule);

        $schedule->loadMissing(['questionBank.subject', 'ujianJenis', 'ujianPeriode']);
        $student->loadMissing(['user', 'schoolClass']);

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

        $bank = $schedule->questionBank;
        $maxPointsByType = [
            CbtQuestion::TYPE_PG => $bank && ($bank->pg_display ?: 0) > 0 ? round((float) $bank->pg_weight / $bank->pg_display, 2) : 0.0,
            CbtQuestion::TYPE_PG_KOMPLEKS => $bank && ($bank->kompleks_display ?: 0) > 0 ? round((float) $bank->kompleks_weight / $bank->kompleks_display, 2) : 0.0,
            CbtQuestion::TYPE_MENJODOHKAN => $bank && ($bank->jodohkan_display ?: 0) > 0 ? round((float) $bank->jodohkan_weight / $bank->jodohkan_display, 2) : 0.0,
            CbtQuestion::TYPE_ISIAN => $bank && ($bank->isian_display ?: 0) > 0 ? round((float) $bank->isian_weight / $bank->isian_display, 2) : 0.0,
            CbtQuestion::TYPE_ESAI => $bank && ($bank->esai_display ?: 0) > 0 ? round((float) $bank->esai_weight / $bank->esai_display, 2) : 0.0,
        ];

        $canWrite = $this->canMutateSchedule($request, $schedule);

        return view('cbt.koreksi.show', compact(
            'schedule',
            'student',
            'studentQuestions',
            'score',
            'maxPointsByType',
            'canWrite'
        ));
    }

    public function store(Request $request, CbtSchedule $schedule, Student $student, ScoringService $scoringService): RedirectResponse
    {
        $this->authorizeScheduleWrite($request, $schedule);

        $validated = $request->validate([
            'scores' => ['required', 'array'],
            'scores.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $studentQuestions = CbtStudentQuestion::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->whereIn('id', array_keys($validated['scores']))
            ->get()
            ->keyBy('id');

        foreach ($validated['scores'] as $sqId => $rawScore) {
            if ($rawScore === null || $rawScore === '') {
                continue;
            }

            $sq = $studentQuestions->get((int) $sqId);
            if (! $sq) {
                continue;
            }

            $sq->update([
                'corrected_score' => round((float) $rawScore, 2),
                'is_manual_graded' => true,
            ]);
        }

        $scoringService->calculateForStudent($schedule, $student);

        return redirect()
            ->route('cbt.manage.koreksi.show', ['schedule' => $schedule->id, 'student' => $student->id])
            ->with('success', 'Skor koreksi manual berhasil disimpan dan nilai akhir telah dihitung ulang.');
    }
}
