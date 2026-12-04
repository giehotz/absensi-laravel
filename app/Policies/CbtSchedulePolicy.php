<?php

namespace App\Policies;

use App\Models\Cbt\CbtQuestionBank;
use App\Models\Cbt\CbtSchedule;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\Ujian\UjianJadwal;
use App\Models\User;

class CbtSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin()
            || $user->isPanitiaUjian()
            || $user->isKepala()
            || ($user->isGuru() && $user->teacher !== null);
    }

    public function view(User $user, CbtSchedule $schedule): bool
    {
        if ($user->isAdmin() || $user->isPanitiaUjian() || $user->isKepala()) {
            return true;
        }

        if (! $user->isGuru() || ! $user->teacher) {
            return false;
        }

        return $this->teacherMatchesSchedule($user->teacher, $schedule);
    }

    public function create(User $user): bool
    {
        if ($user->isKepala()) {
            return false;
        }

        return $user->isAdmin() || $user->isPanitiaUjian();
    }

    public function update(User $user, CbtSchedule $schedule): bool
    {
        if ($user->isKepala()) {
            return false;
        }

        if ($user->isAdmin() || $user->isPanitiaUjian()) {
            return true;
        }

        if (! $user->isGuru() || ! $user->teacher) {
            return false;
        }

        // Guru hanya dapat mengatur jadwal sinkron dari master sesuai penugasan mengajarnya
        if ($schedule->ujian_jadwal_id === null) {
            return false;
        }

        return $this->teacherMatchesSchedule($user->teacher, $schedule);
    }

    public function toggleActive(User $user, CbtSchedule $schedule): bool
    {
        return $this->update($user, $schedule);
    }

    public function delete(User $user, CbtSchedule $schedule): bool
    {
        if ($user->isKepala()) {
            return false;
        }

        return $user->isAdmin() || $user->isPanitiaUjian();
    }

    public function canUseBankForSchedule(User $user, CbtSchedule $schedule, CbtQuestionBank $bank): bool
    {
        if (! $bank->is_active) {
            return false;
        }

        $ujianJadwal = $schedule->ujianJadwal;
        if ($ujianJadwal && ! $this->bankMatchesUjianJadwal($ujianJadwal, $bank)) {
            return false;
        }

        if ($user->isAdmin() || $user->isPanitiaUjian()) {
            return true;
        }

        if ($user->isGuru() && $user->teacher) {
            return (int) $bank->teacher_id === (int) $user->teacher->id;
        }

        return false;
    }

    public function teacherMatchesSchedule(Teacher $teacher, CbtSchedule $schedule): bool
    {
        $ujianJadwal = $schedule->ujianJadwal;
        if (! $ujianJadwal) {
            return false;
        }

        // Mode Bebas / Fleksibel (tidak ada pembatasan khusus di teacher_assignments)
        if (! $teacher->hasTeachingRestrictions()) {
            return true;
        }

        // Mode Dibatasi Khusus: aman jika subject_id pada ujianJadwal bernilai null
        if (! $ujianJadwal->subject_id) {
            return false;
        }

        $subjectId = (int) $ujianJadwal->subject_id;

        if ($ujianJadwal->school_class_id) {
            return $teacher->canTeach($subjectId, (int) $ujianJadwal->school_class_id);
        }

        $assignments = $teacher->assignments()
            ->with('schoolClass')
            ->where('subject_id', $subjectId)
            ->get();

        if ($assignments->isEmpty()) {
            return false;
        }

        $targetLevels = $ujianJadwal->getTargetLevels();
        if (empty($targetLevels) || $ujianJadwal->tingkat === 'Semua Tingkat') {
            return true;
        }

        return $assignments->contains(function ($assignment) use ($targetLevels): bool {
            $className = (string) ($assignment->schoolClass?->name ?? '');
            if (preg_match('/\d+/', $className, $matches)) {
                return in_array($matches[0], $targetLevels, true);
            }

            return true;
        });
    }

    public function bankMatchesUjianJadwal(UjianJadwal $ujianJadwal, CbtQuestionBank $bank): bool
    {
        if ($ujianJadwal->subject_id && (int) $bank->subject_id !== (int) $ujianJadwal->subject_id) {
            return false;
        }

        $targetClassIds = array_map('intval', $bank->target_class_ids ?? []);
        if ($ujianJadwal->school_class_id && ! empty($targetClassIds)) {
            if (! in_array((int) $ujianJadwal->school_class_id, $targetClassIds, true)) {
                return false;
            }
        }

        if ($ujianJadwal->tingkat && $ujianJadwal->tingkat !== 'Semua Tingkat') {
            $targetLevels = $ujianJadwal->getTargetLevels();
            if (preg_match('/^\d+$/', (string) $bank->level) && ! in_array((string) $bank->level, $targetLevels, true)) {
                return false;
            }

            if (! empty($targetClassIds) && ! $ujianJadwal->school_class_id) {
                $bankClassNames = SchoolClass::query()->whereIn('id', $targetClassIds)->pluck('name');
                $matchesAnyLevel = $bankClassNames->contains(function (string $name) use ($targetLevels): bool {
                    return preg_match('/\d+/', $name, $m) && in_array($m[0], $targetLevels, true);
                });
                if ($bankClassNames->isNotEmpty() && ! $matchesAnyLevel) {
                    return false;
                }
            }
        }

        return true;
    }
}
