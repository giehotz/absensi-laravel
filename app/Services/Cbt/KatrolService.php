<?php

namespace App\Services\Cbt;

use App\Models\Cbt\CbtGradeAudit;
use App\Models\Cbt\CbtRecap;
use App\Models\Cbt\CbtRecapScore;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentScore;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class KatrolService
{
    public const METHOD_LINEAR = 'linear';

    public const METHOD_ADD = 'add';

    public const METHOD_SQRT = 'sqrt';

    public const METHOD_FLOOR = 'floor';

    public function computeKatrolScore(float $totalScore, float $targetMin, float $targetMax): float
    {
        return round((($targetMax - $targetMin) / 100.0) * $totalScore + $targetMin, 2);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function computeByMethod(float $totalScore, string $method, array $params = []): float
    {
        return match ($method) {
            self::METHOD_ADD => round(min(100.0, max(0.0, $totalScore + (float) ($params['points'] ?? 0))), 2),
            self::METHOD_SQRT => round(min(100.0, 10.0 * sqrt(max(0.0, $totalScore))), 2),
            self::METHOD_FLOOR => (function () use ($totalScore, $params): float {
                $floorMin = min(100.0, max(0.0, (float) ($params['floor_min'] ?? 75)));

                return $totalScore < $floorMin ? round($floorMin, 2) : round($totalScore, 2);
            })(),
            default => $this->computeKatrolScore(
                $totalScore,
                (float) ($params['target_min'] ?? 75),
                (float) ($params['target_max'] ?? 100)
            ),
        };
    }

    /**
     * Simulasi before vs after katrol tanpa mengubah database.
     *
     * @param  array<string, mixed>  $params
     * @return array{
     *   count: int,
     *   kkm: float,
     *   before_avg: float,
     *   after_avg: float,
     *   before_pass_pct: float,
     *   after_pass_pct: float,
     *   rows: array<int, array<string, mixed>>
     * }
     */
    public function previewForSchedule(CbtSchedule $schedule, string $method, array $params, float $kkm): array
    {
        $scores = CbtStudentScore::query()
            ->with(['student.user', 'student.schoolClass'])
            ->where('cbt_schedule_id', $schedule->id)
            ->get()
            ->sortBy(fn (CbtStudentScore $s): string => $s->student?->user?->name ?? '')
            ->values();

        if ($scores->isEmpty()) {
            return [
                'count' => 0,
                'kkm' => $kkm,
                'before_avg' => 0.0,
                'after_avg' => 0.0,
                'before_pass_pct' => 0.0,
                'after_pass_pct' => 0.0,
                'rows' => [],
            ];
        }

        $rows = [];
        $beforeSum = 0.0;
        $afterSum = 0.0;
        $beforePass = 0;
        $afterPass = 0;

        foreach ($scores as $score) {
            $raw = round((float) $score->total_score, 2);
            $after = $this->computeByMethod($raw, $method, $params);
            $beforeSum += $raw;
            $afterSum += $after;
            if ($raw >= $kkm) {
                $beforePass++;
            }
            if ($after >= $kkm) {
                $afterPass++;
            }

            $rows[] = [
                'student_name' => $score->student?->user?->name ?? '-',
                'class_name' => $score->student?->schoolClass?->name ?? '-',
                'raw_score' => $raw,
                'after_score' => $after,
                'delta' => round($after - $raw, 2),
            ];
        }

        $count = $scores->count();

        return [
            'count' => $count,
            'kkm' => $kkm,
            'before_avg' => round($beforeSum / $count, 2),
            'after_avg' => round($afterSum / $count, 2),
            'before_pass_pct' => round(($beforePass / $count) * 100, 1),
            'after_pass_pct' => round(($afterPass / $count) * 100, 1),
            'rows' => $rows,
        ];
    }

    /**
     * @param  Collection<int, CbtStudentScore|CbtRecapScore>  $scores
     * @return array{actual_min: float, actual_max: float, avg: float, count: int}
     */
    public function summarize(Collection $scores): array
    {
        if ($scores->isEmpty()) {
            return [
                'actual_min' => 0.0,
                'actual_max' => 0.0,
                'avg' => 0.0,
                'count' => 0,
            ];
        }

        $totals = $scores->pluck('total_score')->map(fn ($v): float => (float) $v);

        return [
            'actual_min' => round((float) $totals->min(), 2),
            'actual_max' => round((float) $totals->max(), 2),
            'avg' => round((float) $totals->avg(), 2),
            'count' => $totals->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function applyToSchedule(
        CbtSchedule $schedule,
        float $targetMin,
        float $targetMax,
        string $method = self::METHOD_LINEAR,
        array $params = [],
        ?User $actor = null
    ): int {
        $mergedParams = array_merge(['target_min' => $targetMin, 'target_max' => $targetMax], $params);

        return DB::transaction(function () use ($schedule, $method, $mergedParams, $actor): int {
            $scores = CbtStudentScore::query()
                ->where('cbt_schedule_id', $schedule->id)
                ->get();

            foreach ($scores as $score) {
                $score->update([
                    'katrol_score' => $this->computeByMethod((float) $score->total_score, $method, $mergedParams),
                ]);
            }

            if ($actor) {
                CbtGradeAudit::create([
                    'cbt_schedule_id' => $schedule->id,
                    'actor_id' => $actor->id,
                    'action' => 'katrol_applied',
                    'summary' => "Terapkan katrol metode {$method} pada {$scores->count()} peserta.",
                    'payload' => ['method' => $method, 'params' => $mergedParams, 'count' => $scores->count()],
                ]);
            }

            return $scores->count();
        });
    }

    public function resetSchedule(CbtSchedule $schedule, ?User $actor = null): int
    {
        return DB::transaction(function () use ($schedule, $actor): int {
            $count = CbtStudentScore::query()
                ->where('cbt_schedule_id', $schedule->id)
                ->whereNotNull('katrol_score')
                ->update(['katrol_score' => null]);

            if ($actor) {
                CbtGradeAudit::create([
                    'cbt_schedule_id' => $schedule->id,
                    'actor_id' => $actor->id,
                    'action' => 'katrol_reset',
                    'summary' => "Reset nilai katrol ke nilai asli ({$count} peserta).",
                    'payload' => ['count' => $count],
                ]);
            }

            return $count;
        });
    }

    public function applyToRecap(
        CbtRecap $recap,
        float $targetMin,
        float $targetMax,
        ?string $rombel = null,
        ?Collection $allowedClassIds = null
    ): int {
        $scores = CbtRecapScore::query()
            ->where('cbt_recap_id', $recap->id)
            ->when($allowedClassIds !== null, fn ($q) => $allowedClassIds->isEmpty()
                ? $q->whereRaw('1 = 0')
                : $q->whereHas('student', fn ($sq) => $sq->whereIn('school_class_id', $allowedClassIds)))
            ->when($rombel !== null && trim($rombel) !== '', fn ($q) => $q->where('school_class_name', trim($rombel)))
            ->get();

        foreach ($scores as $score) {
            $score->update([
                'katrol_score' => $this->computeKatrolScore((float) $score->total_score, $targetMin, $targetMax),
            ]);
        }

        return $scores->count();
    }
}
