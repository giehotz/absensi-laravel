<?php

namespace App\Http\Controllers\Cbt\Concerns;

use App\Models\Cbt\CbtSchedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait ResolvesCbtScheduleScope
{
    /**
     * @return Builder<CbtSchedule>
     */
    protected function accessibleSchedulesQuery(Request $request): Builder
    {
        $user = $request->user();

        $query = CbtSchedule::query()
            ->with(['questionBank.subject', 'questionBank.teacher.user', 'ujianJenis', 'ujianPeriode']);

        if ($user && $user->isGuru() && ! $user->isAdmin() && ! $user->isPanitiaUjian() && ! $user->isKepala()) {
            $teacherId = $user->teacher?->id;
            $query->whereHas('questionBank', fn (Builder $q) => $q->where('teacher_id', $teacherId ?? 0));
        }

        return $query;
    }

    protected function authorizeScheduleRead(Request $request, CbtSchedule $schedule): void
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        if ($user->isAdmin() || $user->isPanitiaUjian() || $user->isKepala()) {
            return;
        }

        if ($user->isGuru()) {
            $schedule->loadMissing('questionBank');
            if ($schedule->questionBank?->teacher_id === $user->teacher?->id) {
                return;
            }
        }

        abort(403);
    }

    protected function canMutateSchedule(Request $request, CbtSchedule $schedule): bool
    {
        $user = $request->user();
        if (! $user || $user->isKepala()) {
            return false;
        }

        if ($user->isAdmin() || $user->isPanitiaUjian()) {
            return true;
        }

        if ($user->isGuru()) {
            $schedule->loadMissing('questionBank');

            return $schedule->questionBank?->teacher_id === $user->teacher?->id;
        }

        return false;
    }

    protected function authorizeScheduleWrite(Request $request, CbtSchedule $schedule): void
    {
        abort_unless($this->canMutateSchedule($request, $schedule), 403);
    }
}
