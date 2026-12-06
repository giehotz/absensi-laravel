<?php

namespace App\Services\Cbt;

use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentDuration;
use App\Models\Cbt\CbtStudentQuestion;
use App\Models\Cbt\CbtStudentScore;
use App\Models\Student;

class ScoringService
{
    public function calculateForStudent(CbtSchedule $schedule, Student $student): CbtStudentScore
    {
        $bank = $schedule->questionBank()->firstOrFail();

        $questions = CbtStudentQuestion::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->get();

        $byType = $questions->groupBy('question_type');

        $pgCorrect = 0;
        $pgScore = 0.0;
        $kompleksScore = 0.0;
        $jodohkanScore = 0.0;
        $isianScore = 0.0;
        $esaiScore = 0.0;

        // 1. Tipe 1: Pilihan Ganda
        $pgRows = $byType->get(CbtQuestion::TYPE_PG, collect());
        $t1 = (int) ($bank->pg_display ?: $pgRows->count());
        $w1 = (float) $bank->pg_weight;
        if ($t1 > 0 && $pgRows->isNotEmpty()) {
            $pgPoints = 0.0;
            foreach ($pgRows as $sq) {
                if ($sq->is_manual_graded && $sq->corrected_score !== null) {
                    $pgPoints += (float) $sq->corrected_score;
                    if ((float) $sq->corrected_score > 0) {
                        $pgCorrect++;
                    }

                    continue;
                }

                $studentVal = strtoupper(trim((string) ($sq->student_answer['value'] ?? $sq->student_answer['selected'] ?? '')));
                $expected = strtoupper(trim((string) ($sq->answer_alias ?: ($sq->answer_key['correct'] ?? ''))));
                if ($studentVal !== '' && $expected !== '' && $studentVal === $expected) {
                    $pgCorrect++;
                    $pgPoints += ($w1 / $t1);
                }
            }
            $pgScore = round($pgPoints, 2);
        }

        // 2. Tipe 2: Pilihan Ganda Kompleks
        $kompleksRows = $byType->get(CbtQuestion::TYPE_PG_KOMPLEKS, collect());
        $t2 = (int) ($bank->kompleks_display ?: $kompleksRows->count());
        $w2 = (float) $bank->kompleks_weight;
        if ($t2 > 0 && $kompleksRows->isNotEmpty()) {
            $sum = 0.0;
            foreach ($kompleksRows as $sq) {
                if ($sq->is_manual_graded && $sq->corrected_score !== null) {
                    $sum += (float) $sq->corrected_score;

                    continue;
                }
                $ratio = $this->scoreKompleksItem($sq->student_answer, $sq->answer_key);
                $sum += ($ratio / $t2) * $w2;
            }
            $kompleksScore = round($sum, 2);
        }

        // 3. Tipe 3: Menjodohkan
        $jodRows = $byType->get(CbtQuestion::TYPE_MENJODOHKAN, collect());
        $t3 = (int) ($bank->jodohkan_display ?: $jodRows->count());
        $w3 = (float) $bank->jodohkan_weight;
        if ($t3 > 0 && $jodRows->isNotEmpty()) {
            $sum = 0.0;
            foreach ($jodRows as $sq) {
                if ($sq->is_manual_graded && $sq->corrected_score !== null) {
                    $sum += (float) $sq->corrected_score;

                    continue;
                }
                $ratio = $this->scoreMenjodohkanItem($sq->student_answer, $sq->answer_key);
                $sum += ($ratio / $t3) * $w3;
            }
            $jodohkanScore = round($sum, 2);
        }

        // 4. Tipe 4: Isian Singkat
        $isianRows = $byType->get(CbtQuestion::TYPE_ISIAN, collect());
        $t4 = (int) ($bank->isian_display ?: $isianRows->count());
        $w4 = (float) $bank->isian_weight;
        if ($t4 > 0 && $isianRows->isNotEmpty()) {
            $sum = 0.0;
            foreach ($isianRows as $sq) {
                if ($sq->is_manual_graded && $sq->corrected_score !== null) {
                    $sum += (float) $sq->corrected_score;

                    continue;
                }
                $isCorrect = $this->scoreTextExactItem($sq->student_answer, $sq->answer_key);
                if ($isCorrect) {
                    $sum += ($w4 / $t4);
                }
            }
            $isianScore = round($sum, 2);
        }

        // 5. Tipe 5: Esai / Uraian
        $esaiRows = $byType->get(CbtQuestion::TYPE_ESAI, collect());
        $t5 = (int) ($bank->esai_display ?: $esaiRows->count());
        $w5 = (float) $bank->esai_weight;
        if ($t5 > 0 && $esaiRows->isNotEmpty()) {
            $sum = 0.0;
            foreach ($esaiRows as $sq) {
                if ($sq->is_manual_graded && $sq->corrected_score !== null) {
                    $sum += (float) $sq->corrected_score;

                    continue;
                }
                if ($this->scoreTextExactItem($sq->student_answer, $sq->answer_key)) {
                    $sum += ($w5 / $t5);
                }
            }
            $esaiScore = round($sum, 2);
        }

        $totalScore = round($pgScore + $kompleksScore + $jodohkanScore + $isianScore + $esaiScore, 2);
        $hasManualGraded = $questions->contains(fn (CbtStudentQuestion $q): bool => (bool) $q->is_manual_graded);

        $existing = CbtStudentScore::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->first();

        return CbtStudentScore::updateOrCreate(
            [
                'cbt_schedule_id' => $schedule->id,
                'student_id' => $student->id,
            ],
            [
                'pg_correct' => $pgCorrect,
                'pg_score' => $pgScore,
                'kompleks_score' => $kompleksScore,
                'jodohkan_score' => $jodohkanScore,
                'isian_score' => $isianScore,
                'esai_score' => $esaiScore,
                'total_score' => $totalScore,
                'katrol_score' => $existing?->katrol_score,
                'is_corrected' => $hasManualGraded || (bool) ($existing?->is_corrected ?? false),
            ]
        );
    }

    public function recalculateSchedule(CbtSchedule $schedule): int
    {
        $studentIds = CbtStudentDuration::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('status', CbtStudentDuration::STATUS_FINISHED)
            ->pluck('student_id');

        $students = Student::whereIn('id', $studentIds)->get();
        $count = 0;

        foreach ($students as $student) {
            $this->calculateForStudent($schedule, $student);
            $count++;
        }

        return $count;
    }

    /**
     * Hitung rasio butir PG Kompleks (0..1) dengan penalti pilihan salah.
     *
     * @param  array<string, mixed>|null  $studentAnswer
     * @param  array<string, mixed>|null  $answerKey
     */
    public function scoreKompleksItem(?array $studentAnswer, ?array $answerKey): float
    {
        $expected = array_values(array_unique(array_map(
            fn ($v) => strtolower(trim((string) $v)),
            (array) ($answerKey['correct'] ?? [])
        )));
        $kCount = count($expected);
        if ($kCount === 0) {
            return 0.0;
        }

        $selected = array_values(array_unique(array_map(
            fn ($v) => strtolower(trim((string) $v)),
            (array) ($studentAnswer['values'] ?? [])
        )));

        $benar = count(array_intersect($selected, $expected));
        $salah = count(array_diff($selected, $expected));

        return max(0.0, ($benar - $salah) / $kCount);
    }

    /**
     * Hitung rasio butir Menjodohkan (0..1) dengan penalti pasangan salah.
     *
     * @param  array<string, mixed>|null  $studentAnswer
     * @param  array<string, mixed>|null  $answerKey
     */
    public function scoreMenjodohkanItem(?array $studentAnswer, ?array $answerKey): float
    {
        $expectedPairs = (array) ($answerKey['pairs'] ?? []);
        $expectedFlat = [];
        foreach ($expectedPairs as $rowKey => $cols) {
            foreach ((array) $cols as $colKey) {
                $expectedFlat[] = "{$rowKey}=>{$colKey}";
            }
        }
        $expectedFlat = array_values(array_unique($expectedFlat));
        $items = count($expectedFlat);

        if ($items === 0) {
            return 0.0;
        }

        $studentPairs = (array) ($studentAnswer['pairs'] ?? []);
        $studentFlat = [];
        foreach ($studentPairs as $rowKey => $cols) {
            foreach ((array) $cols as $colKey) {
                $studentFlat[] = "{$rowKey}=>{$colKey}";
            }
        }
        $studentFlat = array_values(array_unique($studentFlat));

        $itemBenar = count(array_intersect($studentFlat, $expectedFlat));
        $itemSalah = count(array_diff($studentFlat, $expectedFlat));

        return max(0.0, ($itemBenar - $itemSalah) / $items);
    }

    /**
     * @param  array<string, mixed>|null  $studentAnswer
     * @param  array<string, mixed>|null  $answerKey
     */
    public function scoreTextExactItem(?array $studentAnswer, ?array $answerKey): bool
    {
        $expected = trim((string) ($answerKey['exact'] ?? ''));
        $given = trim((string) ($studentAnswer['text'] ?? $studentAnswer['value'] ?? ''));

        if ($expected === '' || $given === '') {
            return false;
        }

        $caseSensitive = (bool) ($answerKey['case_sensitive'] ?? false);

        if ($caseSensitive) {
            return $given === $expected;
        }

        return mb_strtolower($given) === mb_strtolower($expected);
    }
}
