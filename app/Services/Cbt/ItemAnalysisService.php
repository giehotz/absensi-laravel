<?php

namespace App\Services\Cbt;

use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentDuration;
use App\Models\Cbt\CbtStudentQuestion;
use App\Models\Cbt\CbtStudentScore;
use App\Models\Student;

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
                'summary' => [
                    'avg_p' => 0.0,
                    'avg_d' => 0.0,
                    'reliability' => 0.0,
                    'reliability_label' => '-',
                    'layak_count' => 0,
                    'revisi_count' => 0,
                    'bermasalah_count' => 0,
                ],
                'classes' => [],
                'raw_matrix' => [],
                'items' => [],
            ];
        }

        $schedule->loadMissing('questionBank');
        $optionCount = max(2, min(5, (int) ($schedule->questionBank?->option_count ?: 4)));
        $baseOptionKeys = array_slice(['A', 'B', 'C', 'D', 'E'], 0, $optionCount);

        $studentsMap = Student::query()
            ->with(['user', 'schoolClass'])
            ->whereIn('id', $finishedStudentIds)
            ->get()
            ->keyBy('id');

        $classes = $studentsMap
            ->map(fn (Student $st): ?array => $st->schoolClass ? ['id' => (int) $st->schoolClass->id, 'name' => $st->schoolClass->name] : null)
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values()
            ->all();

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
        $itemVectorsByQuestion = [];
        $totalVectorByStudent = array_fill_keys($finishedStudentIds, 0.0);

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

            $classSums = [];
            $classCounts = [];
            $distractorCounts = [];
            foreach ($baseOptionKeys as $optKey) {
                $distractorCounts[$optKey] = ['total' => 0, 'upper' => 0, 'lower' => 0];
            }

            foreach ($finishedStudentIds as $sid) {
                /** @var CbtStudentQuestion|null $sq */
                $sq = $rowsByStudent->get($sid);
                $ratio = $sq ? $this->itemRatio($sq) : 0.0;

                $xVector[] = $ratio;
                $yVector[] = $scoresByStudent[$sid] ?? 0.0;
                $sumRatio += $ratio;
                $totalVectorByStudent[$sid] += $ratio;

                $classId = (int) ($studentsMap->get($sid)?->school_class_id ?? 0);
                if ($classId > 0) {
                    $classSums[$classId] = ($classSums[$classId] ?? 0.0) + $ratio;
                    $classCounts[$classId] = ($classCounts[$classId] ?? 0) + 1;
                }

                $isUpper = in_array($sid, $upperGroup, true);
                $isLower = in_array($sid, $lowerGroup, true);

                if ($isUpper) {
                    $upperBenar += $ratio;
                }
                if ($isLower) {
                    $lowerBenar += $ratio;
                }

                if ((int) $question->question_type === CbtQuestion::TYPE_PG && $sq) {
                    $displayChoice = strtolower(trim((string) ($sq->student_answer['value'] ?? $sq->student_answer['selected'] ?? '')));
                    if ($displayChoice !== '') {
                        $aliases = is_array($sq->option_aliases) ? $sq->option_aliases : [];
                        $origChoice = strtoupper((string) ($aliases[$displayChoice] ?? $displayChoice));
                        if (isset($distractorCounts[$origChoice])) {
                            $distractorCounts[$origChoice]['total']++;
                            if ($isUpper) {
                                $distractorCounts[$origChoice]['upper']++;
                            }
                            if ($isLower) {
                                $distractorCounts[$origChoice]['lower']++;
                            }
                        }
                    }
                }
            }

            $itemVectorsByQuestion[(int) $questionId] = $xVector;

            $p = round($sumRatio / $n, 3);
            $d = $bagiDaya > 0 ? round(($upperBenar - $lowerBenar) / $bagiDaya, 3) : 0.0;
            $r = $this->pearsonCorrelation($xVector, $yVector);
            $isValid = $n >= 3 && $r >= $rTable;

            $distractors = [];
            $wrongKeySuspected = false;
            $deadDistractors = [];
            if ((int) $question->question_type === CbtQuestion::TYPE_PG) {
                $correctOrig = strtoupper(trim((string) ($question->answer_key['correct'] ?? '')));
                $keyUpperPct = 0.0;
                $maxDistractorUpperPct = 0.0;

                foreach ($baseOptionKeys as $optKey) {
                    $cnt = $distractorCounts[$optKey];
                    $totalPct = round(($cnt['total'] / $n) * 100, 1);
                    $upperPct = $bagiDaya > 0 ? round(($cnt['upper'] / $bagiDaya) * 100, 1) : 0.0;
                    $lowerPct = $bagiDaya > 0 ? round(($cnt['lower'] / $bagiDaya) * 100, 1) : 0.0;
                    $isKey = $optKey === $correctOrig;
                    $isDead = ! $isKey && $totalPct < 5.0;

                    if ($isKey) {
                        $keyUpperPct = $upperPct;
                    } else {
                        $maxDistractorUpperPct = max($maxDistractorUpperPct, $upperPct);
                        if ($isDead) {
                            $deadDistractors[] = $optKey;
                        }
                    }

                    $distractors[] = [
                        'key' => $optKey,
                        'is_key' => $isKey,
                        'total_count' => $cnt['total'],
                        'total_pct' => $totalPct,
                        'upper_pct' => $upperPct,
                        'lower_pct' => $lowerPct,
                        'is_dead' => $isDead,
                    ];
                }

                if ($correctOrig !== '' && $maxDistractorUpperPct > $keyUpperPct) {
                    $wrongKeySuspected = true;
                }
            }

            $classRates = [];
            foreach ($classes as $cls) {
                $cid = $cls['id'];
                $classRates[$cid] = ($classCounts[$cid] ?? 0) > 0
                    ? round(($classSums[$cid] / $classCounts[$cid]) * 100, 1)
                    : null;
            }

            $recommendation = $this->resolveRecommendation($p, $d, $isValid, $wrongKeySuspected, $deadDistractors);

            $items[] = [
                'cbt_question_id' => (int) $questionId,
                'question_type' => (int) $question->question_type,
                'question_number' => (int) $question->question_number,
                'question_excerpt' => mb_strimwidth(trim(strip_tags((string) $question->question_html)), 0, 90, '...'),
                'correct_key' => $this->formatCorrectKey((int) $question->question_type, $question->answer_key),
                'option_keys' => $baseOptionKeys,
                'p_value' => $p,
                'p_label' => $p >= 0.70 ? 'Mudah' : ($p >= 0.30 ? 'Sedang' : 'Sukar'),
                'd_value' => $d,
                'd_label' => $d >= 0.40 ? 'Baik Sekali' : ($d >= 0.30 ? 'Baik' : ($d >= 0.20 ? 'Cukup' : 'Jelek')),
                'r_value' => $r,
                'is_valid' => $isValid,
                'needs_revision' => (bool) $question->needs_revision,
                'revision_note' => $question->revision_note,
                'distractors' => $distractors,
                'wrong_key_suspected' => $wrongKeySuspected,
                'dead_distractors' => $deadDistractors,
                'class_rates' => $classRates,
                'recommendation' => $recommendation,
            ];
        }

        usort($items, fn (array $a, array $b): int => [$a['question_type'], $a['question_number']] <=> [$b['question_type'], $b['question_number']]);

        $itemCount = count($items);
        $avgP = $itemCount > 0 ? round(array_sum(array_column($items, 'p_value')) / $itemCount, 3) : 0.0;
        $avgD = $itemCount > 0 ? round(array_sum(array_column($items, 'd_value')) / $itemCount, 3) : 0.0;
        $reliability = $this->computeReliability($itemVectorsByQuestion, array_values($totalVectorByStudent));
        $reliabilityLabel = $reliability >= 0.70 ? 'Tinggi' : ($reliability >= 0.40 ? 'Sedang' : 'Rendah');

        $layakCount = 0;
        $revisiCount = 0;
        $bermasalahCount = 0;
        foreach ($items as $it) {
            if ($it['recommendation'] === 'Pertahankan') {
                $layakCount++;
            } elseif (in_array($it['recommendation'], ['Cek Kunci Jawaban', 'Daya Pembeda Rendah'], true)) {
                $bermasalahCount++;
            } else {
                $revisiCount++;
            }
        }

        $rawMatrix = [];
        foreach ($finishedStudentIds as $sidIdx => $sid) {
            $st = $studentsMap->get($sid);
            $ratios = [];
            foreach ($items as $it) {
                $vec = $itemVectorsByQuestion[$it['cbt_question_id']] ?? [];
                $ratios[] = round((float) ($vec[$sidIdx] ?? 0.0), 2);
            }
            $rawMatrix[] = [
                'student_name' => $st?->user?->name ?? '-',
                'class_name' => $st?->schoolClass?->name ?? '-',
                'total_score' => $scoresByStudent[$sid] ?? 0.0,
                'ratios' => $ratios,
            ];
        }

        return [
            'respondent_count' => $n,
            'bagi_daya' => $bagiDaya,
            'r_table' => $rTable,
            'summary' => [
                'avg_p' => $avgP,
                'avg_d' => $avgD,
                'reliability' => $reliability,
                'reliability_label' => $reliabilityLabel,
                'layak_count' => $layakCount,
                'revisi_count' => $revisiCount,
                'bermasalah_count' => $bermasalahCount,
            ],
            'classes' => $classes,
            'raw_matrix' => $rawMatrix,
            'items' => $items,
        ];
    }

    /**
     * @param  array<int, string>  $deadDistractors
     */
    private function resolveRecommendation(float $p, float $d, bool $isValid, bool $wrongKeySuspected, array $deadDistractors): string
    {
        if ($wrongKeySuspected) {
            return 'Cek Kunci Jawaban';
        }
        if ($d < 0.20) {
            return 'Daya Pembeda Rendah';
        }
        if ($p > 0.85) {
            return 'Terlalu Mudah';
        }
        if ($p < 0.20) {
            return 'Terlalu Sulit';
        }
        if (! empty($deadDistractors) || ! $isValid) {
            return 'Revisi Pengecoh';
        }

        return 'Pertahankan';
    }

    /**
     * Cronbach's Alpha / KR-20 untuk reliabilitas tes.
     *
     * @param  array<int, array<int, float>>  $itemVectors
     * @param  array<int, float>  $totalVector
     */
    private function computeReliability(array $itemVectors, array $totalVector): float
    {
        $k = count($itemVectors);
        $n = count($totalVector);
        if ($k < 2 || $n < 2) {
            return 0.0;
        }

        $totalVar = $this->variance($totalVector);
        if ($totalVar <= 0.0) {
            return 0.0;
        }

        $sumItemVar = 0.0;
        foreach ($itemVectors as $vec) {
            $sumItemVar += $this->variance($vec);
        }

        $alpha = ($k / ($k - 1)) * (1.0 - ($sumItemVar / $totalVar));

        return round(max(-1.0, min(1.0, $alpha)), 3);
    }

    /**
     * @param  array<int, float>  $values
     */
    private function variance(array $values): float
    {
        $n = count($values);
        if ($n < 2) {
            return 0.0;
        }
        $mean = array_sum($values) / $n;
        $sumSq = 0.0;
        foreach ($values as $v) {
            $sumSq += ($v - $mean) ** 2;
        }

        return $sumSq / $n;
    }

    private function itemRatio(CbtStudentQuestion $sq): float
    {
        if ($sq->is_manual_graded && $sq->corrected_score !== null && (float) $sq->max_point > 0) {
            return min(1.0, max(0.0, (float) $sq->corrected_score / (float) $sq->max_point));
        }

        return match ((int) $sq->question_type) {
            CbtQuestion::TYPE_PG => (function () use ($sq): float {
                $selected = strtoupper(trim((string) ($sq->student_answer['value'] ?? $sq->student_answer['selected'] ?? '')));
                $correct = strtoupper(trim((string) ($sq->answer_alias ?: data_get($sq->answer_key, 'correct', ''))));

                return $selected !== '' && $selected === $correct ? 1.0 : 0.0;
            })(),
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

    /**
     * @param  array<string, mixed>|null  $answerKey
     */
    private function formatCorrectKey(int $questionType, ?array $answerKey): string
    {
        $answerKey = $answerKey ?? [];

        return match ($questionType) {
            CbtQuestion::TYPE_PG => strtoupper(trim((string) data_get($answerKey, 'correct', ''))),
            CbtQuestion::TYPE_PG_KOMPLEKS => implode(', ', array_values(array_filter(array_map(
                static fn ($v): string => strtoupper(trim((string) $v)),
                (array) data_get($answerKey, 'correct', [])
            ), static fn (string $v): bool => $v !== ''))),
            CbtQuestion::TYPE_MENJODOHKAN => (function () use ($answerKey): string {
                $parts = [];
                foreach ((array) data_get($answerKey, 'pairs', []) as $row => $cols) {
                    $cols = array_values((array) $cols);
                    if ($cols === []) {
                        continue;
                    }
                    $parts[] = $row.'→'.implode(',', array_map(static fn ($v): string => (string) $v, $cols));
                }

                return implode('; ', $parts);
            })(),
            CbtQuestion::TYPE_ISIAN, CbtQuestion::TYPE_ESAI => trim((string) data_get($answerKey, 'exact', '')),
            default => '',
        };
    }
}
