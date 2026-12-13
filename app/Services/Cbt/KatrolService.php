<?php

namespace App\Services\Cbt;

use App\Models\Cbt\CbtGradeAudit;
use App\Models\Cbt\CbtRecap;
use App\Models\Cbt\CbtRecapScore;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentScore;
use App\Models\User;
use App\Services\Grading\ScoreKatrolService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class KatrolService
{
    public const METHOD_LINEAR = ScoreKatrolService::METHOD_LINEAR;

    public const METHOD_ADD = ScoreKatrolService::METHOD_ADD;

    public const METHOD_SQRT = ScoreKatrolService::METHOD_SQRT;

    public const METHOD_FLOOR = ScoreKatrolService::METHOD_FLOOR;

    public function __construct(
        private readonly ScoreKatrolService $scoreKatrol = new ScoreKatrolService,
    ) {}

    public function computeKatrolScore(float $totalScore, float $targetMin, float $targetMax): float
    {
        return $this->scoreKatrol->computeLinear($totalScore, $targetMin, $targetMax);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function computeByMethod(float $totalScore, string $method, array $params = []): float
    {
        return $this->scoreKatrol->computeByMethod($totalScore, $method, $params);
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

        $effectiveParams = $params;
        if ($method === self::METHOD_FLOOR && ! array_key_exists('actual_min', $effectiveParams)) {
            $effectiveParams['actual_min'] = round((float) $scores->min('total_score'), 2);
        }

        foreach ($scores as $score) {
            $raw = round((float) $score->total_score, 2);
            $after = $this->computeByMethod($raw, $method, $effectiveParams);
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

            $effectiveParams = $mergedParams;
            if ($method === self::METHOD_FLOOR && $scores->isNotEmpty() && ! array_key_exists('actual_min', $effectiveParams)) {
                $effectiveParams['actual_min'] = round((float) $scores->min('total_score'), 2);
            }

            foreach ($scores as $score) {
                $score->update([
                    'katrol_score' => $this->computeByMethod((float) $score->total_score, $method, $effectiveParams),
                ]);
            }

            if ($actor) {
                CbtGradeAudit::create([
                    'cbt_schedule_id' => $schedule->id,
                    'actor_id' => $actor->id,
                    'action' => 'katrol_applied',
                    'summary' => "Terapkan katrol metode {$method} pada {$scores->count()} peserta.",
                    'payload' => ['method' => $method, 'params' => $effectiveParams, 'count' => $scores->count()],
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
