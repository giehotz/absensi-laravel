<?php

namespace App\Services\Cbt;

use App\Models\Cbt\CbtRecap;
use App\Models\Cbt\CbtRecapScore;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentScore;
use Illuminate\Support\Collection;

class KatrolService
{
    public function computeKatrolScore(float $totalScore, float $targetMin, float $targetMax): float
    {
        return round((($targetMax - $targetMin) / 100.0) * $totalScore + $targetMin, 2);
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

    public function applyToSchedule(CbtSchedule $schedule, float $targetMin, float $targetMax): int
    {
        $scores = CbtStudentScore::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->get();

        foreach ($scores as $score) {
            $score->update([
                'katrol_score' => $this->computeKatrolScore((float) $score->total_score, $targetMin, $targetMax),
            ]);
        }

        return $scores->count();
    }

    public function applyToRecap(CbtRecap $recap, float $targetMin, float $targetMax): int
    {
        $scores = CbtRecapScore::query()
            ->where('cbt_recap_id', $recap->id)
            ->get();

        foreach ($scores as $score) {
            $score->update([
                'katrol_score' => $this->computeKatrolScore((float) $score->total_score, $targetMin, $targetMax),
            ]);
        }

        return $scores->count();
    }
}
