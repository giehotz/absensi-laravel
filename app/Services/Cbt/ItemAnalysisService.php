<?php

namespace App\Services\Cbt;

use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentDuration;
use App\Models\Cbt\CbtStudentQuestion;
use App\Models\Cbt\CbtStudentScore;

class ItemAnalysisService
{
    public function __construct(
        private readonly ScoringService $scoringService,
    ) {}

    /**
     * Hitung Tingkat Kesukaran (P), Daya Pembeda (D), dan Validitas Pearson (r) per butir soal.
     *
     * @return array{respondent_count: int, bagi_daya: int, r_table: float, items: array<int, array<string, mixed>>}
     */
    public function analyzeSchedule(CbtSchedule $schedule): array
    {
        $finishedStudentIds = CbtStudentDuration::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('status', CbtStudentDuration::STATUS_FINISHED)
            ->pluck('student_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $n = count($finishedStudentIds);
        if ($n === 0) {
            return [
                'respondent_count' => 0,
                'bagi_daya' => 0,
                'r_table' => 0.0,
                'items' => [],
            ];
        }

        $scoresByStudent = CbtStudentScore::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->whereIn('student_id', $finishedStudentIds)
            ->pluck('total_score', 'student_id')
            ->map(fn ($v): float => (float) $v)
            ->all();

        // Urutkan siswa berdasarkan total_score menurun untuk kelompok atas & bawah
        usort($finishedStudentIds, fn (int $a, int $b): int => ($scoresByStudent[$b] ?? 0.0) <=> ($scoresByStudent[$a] ?? 0.0));

        $bagiDaya = max(1, (int) round($n * 0.27));
        if ($bagiDaya * 2 > $n && $n >= 2) {
            $bagiDaya = intdiv($n, 2);
        }

        $upperGroup = array_slice($finishedStudentIds, 0, $bagiDaya);
        $lowerGroup = array_slice($finishedStudentIds, -$bagiDaya);

        $studentQuestions = CbtStudentQuestion::query()
            ->with('question')
            ->where('cbt_schedule_id', $schedule->id)
            ->whereIn('student_id', $finishedStudentIds)
            ->get()
            ->groupBy('cbt_question_id');

        $rTable = $this->criticalR($n);
        $items = [];

        foreach ($studentQuestions as $questionId => $rows) {
            $firstRow = $rows->first();
            $question = $firstRow?->question;
            if (! $question) {
                continue;
            }

            $rowsByStudent = $rows->keyBy('student_id');
            $xVector = [];
            $yVector = [];
            $sumRatio = 0.0;
            $upperBenar = 0.0;
            $lowerBenar = 0.0;

            foreach ($finishedStudentIds as $sid) {
                /** @var CbtStudentQuestion|null $sq */
                $sq = $rowsByStudent->get($sid);
                $ratio = $sq ? $this->itemRatio($sq) : 0.0;

                $xVector[] = $ratio;
                $yVector[] = $scoresByStudent[$sid] ?? 0.0;
                $sumRatio += $ratio;

                if (in_array($sid, $upperGroup, true)) {
                    $upperBenar += $ratio;
                }
                if (in_array($sid, $lowerGroup, true)) {
                    $lowerBenar += $ratio;
                }
            }

            $p = round($sumRatio / $n, 3);
            $d = $bagiDaya > 0 ? round(($upperBenar - $lowerBenar) / $bagiDaya, 3) : 0.0;
            $r = $this->pearsonCorrelation($xVector, $yVector);

            $items[] = [
                'cbt_question_id' => (int) $questionId,
                'question_type' => (int) $question->question_type,
                'question_number' => (int) $question->question_number,
                'question_excerpt' => mb_strimwidth(trim(strip_tags((string) $question->question_html)), 0, 90, '...'),
                'p_value' => $p,
                'p_label' => $p >= 0.70 ? 'Mudah' : ($p >= 0.30 ? 'Sedang' : 'Sukar'),
                'd_value' => $d,
                'd_label' => $d >= 0.40 ? 'Baik Sekali' : ($d >= 0.30 ? 'Baik' : ($d >= 0.20 ? 'Cukup' : 'Jelek')),
                'r_value' => $r,
                'is_valid' => $n >= 3 && $r >= $rTable,
            ];
        }

        usort($items, fn (array $a, array $b): int => [$a['question_type'], $a['question_number']] <=> [$b['question_type'], $b['question_number']]);

        return [
            'respondent_count' => $n,
            'bagi_daya' => $bagiDaya,
            'r_table' => $rTable,
            'items' => $items,
        ];
    }

    private function itemRatio(CbtStudentQuestion $sq): float
    {
        if ($sq->is_manual_graded && $sq->corrected_score !== null && (float) $sq->max_point > 0) {
            return min(1.0, max(0.0, (float) $sq->corrected_score / (float) $sq->max_point));
        }

        return match ((int) $sq->question_type) {
            CbtQuestion::TYPE_PG => strtoupper(trim((string) ($sq->student_answer['value'] ?? $sq->student_answer['selected'] ?? ''))) !== ''
                && strtoupper(trim((string) ($sq->student_answer['value'] ?? $sq->student_answer['selected'] ?? ''))) === strtoupper(trim((string) ($sq->answer_alias ?: ($sq->answer_key['correct'] ?? ''))))
                ? 1.0 : 0.0,
            CbtQuestion::TYPE_PG_KOMPLEKS => $this->scoringService->scoreKompleksItem($sq->student_answer, $sq->answer_key),
            CbtQuestion::TYPE_MENJODOHKAN => $this->scoringService->scoreMenjodohkanItem($sq->student_answer, $sq->answer_key),
            CbtQuestion::TYPE_ISIAN, CbtQuestion::TYPE_ESAI => $this->scoringService->scoreTextExactItem($sq->student_answer, $sq->answer_key) ? 1.0 : 0.0,
            default => 0.0,
        };
    }

    /**
     * @param  array<int, float>  $x
     * @param  array<int, float>  $y
     */
    private function pearsonCorrelation(array $x, array $y): float
    {
        $n = count($x);
        if ($n < 2) {
            return -1.0;
        }

        $meanX = array_sum($x) / $n;
        $meanY = array_sum($y) / $n;

        $num = 0.0;
        $denX = 0.0;
        $denY = 0.0;

        for ($i = 0; $i < $n; $i++) {
            $dx = $x[$i] - $meanX;
            $dy = $y[$i] - $meanY;
            $num += $dx * $dy;
            $denX += $dx * $dx;
            $denY += $dy * $dy;
        }

        $den = sqrt($denX * $denY);
        if ($den <= 0.0) {
            return -1.0;
        }

        return round($num / $den, 3);
    }

    /**
     * Tabel r kritis signifikansi 5% (two-tailed) untuk N responden.
     */
    private function criticalR(int $n): float
    {
        $table = [
            3 => 0.997, 4 => 0.950, 5 => 0.878, 6 => 0.811, 7 => 0.754, 8 => 0.707, 9 => 0.666, 10 => 0.632,
            12 => 0.576, 15 => 0.514, 20 => 0.444, 25 => 0.396, 30 => 0.361, 40 => 0.312, 50 => 0.279, 100 => 0.197,
        ];

        if ($n < 3) {
            return 1.0;
        }

        foreach ($table as $k => $val) {
            if ($n <= $k) {
                return $val;
            }
        }

        return round(1.96 / sqrt($n), 3);
    }
}
