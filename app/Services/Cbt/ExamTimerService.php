<?php

namespace App\Services\Cbt;

use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentDuration;

class ExamTimerService
{
    /**
     * Hitung sisa waktu server, waktu berjalan, batas selesai minimal, dan status waktu habis.
     *
     * @return array{
     *     total_seconds: int,
     *     elapsed_seconds: int,
     *     remaining_seconds: int,
     *     min_finish_seconds: int,
     *     can_finish: bool,
     *     is_time_up: bool
     * }
     */
    public function checkTimer(CbtSchedule $schedule, ?CbtStudentDuration $duration): array
    {
        $totalSeconds = max(60, (int) $schedule->duration_minutes * 60);
        $minFinishSeconds = max(0, (int) $schedule->min_finish_minutes * 60);

        if (! $duration || $duration->status === CbtStudentDuration::STATUS_NOT_STARTED) {
            return [
                'total_seconds' => $totalSeconds,
                'elapsed_seconds' => 0,
                'remaining_seconds' => $totalSeconds,
                'min_finish_seconds' => $minFinishSeconds,
                'can_finish' => $minFinishSeconds === 0,
                'is_time_up' => false,
            ];
        }

        if ($duration->status === CbtStudentDuration::STATUS_FINISHED) {
            $elapsed = min($totalSeconds, max(0, (int) $duration->elapsed_seconds));

            return [
                'total_seconds' => $totalSeconds,
                'elapsed_seconds' => $elapsed,
                'remaining_seconds' => 0,
                'min_finish_seconds' => $minFinishSeconds,
                'can_finish' => true,
                'is_time_up' => true,
            ];
        }

        $elapsed = (int) $duration->elapsed_seconds;
        if ($duration->started_at) {
            $serverElapsed = max(0, (int) $duration->started_at->diffInSeconds(now(), false));
            $elapsed = max($elapsed, $serverElapsed);
        }

        $elapsed = min($totalSeconds, max(0, $elapsed));
        $remaining = max(0, $totalSeconds - $elapsed);
        $isTimeUp = $remaining <= 0;

        return [
            'total_seconds' => $totalSeconds,
            'elapsed_seconds' => $elapsed,
            'remaining_seconds' => $remaining,
            'min_finish_seconds' => $minFinishSeconds,
            'can_finish' => $isTimeUp || $elapsed >= $minFinishSeconds,
            'is_time_up' => $isTimeUp,
        ];
    }

    public function formatHms(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
    }
}
