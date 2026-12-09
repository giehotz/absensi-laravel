<?php

namespace App\Http\Controllers\Cbt\Concerns;

use App\Models\Cbt\CbtGradeAudit;
use App\Models\Cbt\CbtRecap;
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

    /**
     * Bangun konteks status kunci rekap jadwal untuk banner UI pada halaman Nilai, Koreksi, dan Analisis.
     *
     * @return array{can_manage_lock: bool, has_recap_snapshot: bool, was_unlocked: bool, rekap_url: string}
     */
    protected function buildLockBannerContext(Request $request, ?CbtSchedule $schedule): array
    {
        if (! $schedule) {
            return [
                'can_manage_lock' => false,
                'has_recap_snapshot' => false,
                'was_unlocked' => false,
                'rekap_url' => route('cbt.manage.rekap.index'),
            ];
        }

        $user = $request->user();
        $canManageLock = (bool) ($user && ! $user->isKepala() && ($user->isAdmin() || $user->isPanitiaUjian()));

        $hasRecapSnapshot = CbtRecap::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->exists();

        $wasUnlocked = ! $schedule->is_recapped
            ? CbtGradeAudit::query()
                ->where('cbt_schedule_id', $schedule->id)
                ->where('action', 'recap_unlocked')
                ->exists()
            : false;

        $rekapParams = $schedule->ujian_periode_id ? ['periode_id' => $schedule->ujian_periode_id] : [];

        return [
            'can_manage_lock' => $canManageLock,
            'has_recap_snapshot' => $hasRecapSnapshot,
            'was_unlocked' => $wasUnlocked,
            'rekap_url' => route('cbt.manage.rekap.index', $rekapParams),
        ];
    }
}
