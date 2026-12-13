<?php

namespace App\Services\Grading;

class ScoreKatrolService
{
    public const METHOD_LINEAR = 'linear';

    public const METHOD_ADD = 'add';

    public const METHOD_SQRT = 'sqrt';

    public const METHOD_FLOOR = 'floor';

    /**
     * Pemetaan linear rentang target [targetMin, targetMax] dari skala 0-100.
     * Aman terhadap targetMin === targetMax maupun skor aktual seragam karena pembagi konstan 100.0.
     */
    public function computeLinear(float $rawScore, float $targetMin, float $targetMax): float
    {
        $scaled = (($targetMax - $targetMin) / 100.0) * $rawScore + $targetMin;

        return round(min(100.0, max(0.0, $scaled)), 2);
    }

    /**
     * Hitung nilai akhir katrol berdasarkan metode yang dipilih, dibatasi 0-100 dan dibulatkan 2 desimal.
     *
     * @param  array<string, mixed>  $params
     */
    public function computeByMethod(float $rawScore, string $method, array $params = []): float
    {
        return match ($method) {
            self::METHOD_ADD => round(min(100.0, max(0.0, $rawScore + (float) ($params['points'] ?? 0))), 2),
            self::METHOD_SQRT => round(min(100.0, 10.0 * sqrt(max(0.0, $rawScore))), 2),
            self::METHOD_FLOOR => (function () use ($rawScore, $params): float {
                $floorMin = min(100.0, max(0.0, (float) ($params['floor_min'] ?? 75)));
                $boundedRaw = min(100.0, max(0.0, $rawScore));
                $actualMin = array_key_exists('actual_min', $params) && $params['actual_min'] !== null
                    ? min(100.0, max(0.0, (float) $params['actual_min']))
                    : $boundedRaw;

                if ($actualMin >= $floorMin || $actualMin >= 100.0) {
                    return round($boundedRaw, 2);
                }

                $scaled = $floorMin + ((100.0 - $floorMin) / (100.0 - $actualMin)) * ($boundedRaw - $actualMin);

                return round(min(100.0, max(0.0, $scaled)), 2);
            })(),
            default => $this->computeLinear(
                $rawScore,
                (float) ($params['target_min'] ?? 75),
                (float) ($params['target_max'] ?? 100)
            ),
        };
    }

    /**
     * Simulasi dry-run katrol; entri dengan raw_score === null otomatis dilewati.
     *
     * @param  iterable<int, array{student_name: string, class_name?: string, raw_score: float|int|null}>  $entries
     * @param  array<string, mixed>  $params
     * @return array{
     *   count: int,
     *   processed_count: int,
     *   skipped_count: int,
     *   kkm: float,
     *   before_avg: float,
     *   after_avg: float,
     *   before_pass_pct: float,
     *   after_pass_pct: float,
     *   rows: array<int, array<string, mixed>>
     * }
     */
    public function simulate(iterable $entries, string $method, array $params, float $kkm): array
    {
        $materializedEntries = [];
        $nonNullScores = [];

        foreach ($entries as $entry) {
            $materializedEntries[] = $entry;
            if ($entry['raw_score'] !== null) {
                $nonNullScores[] = min(100.0, max(0.0, round((float) $entry['raw_score'], 2)));
            }
        }

        if ($method === self::METHOD_FLOOR && ! empty($nonNullScores) && ! array_key_exists('actual_min', $params)) {
            $params['actual_min'] = min($nonNullScores);
        }

        $rows = [];
        $beforeSum = 0.0;
        $afterSum = 0.0;
        $beforePass = 0;
        $afterPass = 0;
        $processedCount = 0;
        $skippedCount = 0;

        foreach ($materializedEntries as $entry) {
            if ($entry['raw_score'] === null) {
                $skippedCount++;

                continue;
            }

            $raw = round((float) $entry['raw_score'], 2);
            $after = $this->computeByMethod($raw, $method, $params);
            $beforeSum += $raw;
            $afterSum += $after;
            $processedCount++;

            if ($raw >= $kkm) {
                $beforePass++;
            }
            if ($after >= $kkm) {
                $afterPass++;
            }

            $rows[] = [
                'student_name' => $entry['student_name'],
                'class_name' => $entry['class_name'] ?? '-',
                'raw_score' => $raw,
                'after_score' => $after,
                'delta' => round($after - $raw, 2),
            ];
        }

        return [
            'count' => $processedCount,
            'processed_count' => $processedCount,
            'skipped_count' => $skippedCount,
            'kkm' => $kkm,
            'before_avg' => $processedCount > 0 ? round($beforeSum / $processedCount, 2) : 0.0,
            'after_avg' => $processedCount > 0 ? round($afterSum / $processedCount, 2) : 0.0,
            'before_pass_pct' => $processedCount > 0 ? round(($beforePass / $processedCount) * 100, 1) : 0.0,
            'after_pass_pct' => $processedCount > 0 ? round(($afterPass / $processedCount) * 100, 1) : 0.0,
            'rows' => $rows,
        ];
    }
}
