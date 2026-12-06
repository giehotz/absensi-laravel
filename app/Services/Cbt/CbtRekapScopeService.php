<?php

namespace App\Services\Cbt;

use App\Models\Cbt\CbtRecap;
use App\Models\Cbt\CbtRecapScore;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use App\Policies\CbtSchedulePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CbtRekapScopeService
{
    public function hasFullAccess(User $user): bool
    {
        return $user->isAdmin() || $user->isPanitiaUjian() || $user->isKepala();
    }

    /**
     * @return Collection<int, int>|null Null berarti seluruh mapel dapat diakses.
     */
    public function getAllowedSubjectIds(User $user): ?Collection
    {
        if ($this->hasFullAccess($user)) {
            return null;
        }

        if (! $user->isGuru() || ! $user->teacher) {
            return collect();
        }

        $teacher = $user->teacher;
        if (! $teacher->hasTeachingRestrictions()) {
            return null;
        }

        return $teacher->assignments()
            ->distinct()
            ->pluck('subject_id')
            ->map(fn ($id): int => (int) $id)
            ->values();
    }

    /**
     * @return Collection<int, int>|null Null berarti seluruh rombel dapat diakses.
     */
    public function getAllowedClassIdsForSubject(User $user, int $subjectId): ?Collection
    {
        if ($this->hasFullAccess($user)) {
            return null;
        }

        if (! $user->isGuru() || ! $user->teacher) {
            return collect();
        }

        $teacher = $user->teacher;
        if (! $teacher->hasTeachingRestrictions()) {
            return $teacher->getAccessibleClassIds()
                ->map(fn ($id): int => (int) $id)
                ->values();
        }

        return $teacher->assignments()
            ->where('subject_id', $subjectId)
            ->pluck('school_class_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();
    }

    /**
     * @return Collection<int, string>|null
     */
    public function getAllowedClassNamesForSubject(User $user, int $subjectId): ?Collection
    {
        $classIds = $this->getAllowedClassIdsForSubject($user, $subjectId);
        if ($classIds === null) {
            return null;
        }

        if ($classIds->isEmpty()) {
            return collect();
        }

        return SchoolClass::query()
            ->whereIn('id', $classIds)
            ->pluck('name');
    }

    /**
     * @param  Builder<CbtRecap>  $query
     * @return Builder<CbtRecap>
     */
    public function scopeRecapsQuery(Builder $query, User $user): Builder
    {
        if ($this->hasFullAccess($user)) {
            return $query;
        }

        if (! $user->isGuru() || ! $user->teacher) {
            return $query->whereRaw('1 = 0');
        }

        $teacher = $user->teacher;

        if ($teacher->hasTeachingRestrictions()) {
            $assignmentsBySubject = $teacher->assignments()
                ->get(['subject_id', 'school_class_id'])
                ->groupBy('subject_id')
                ->map(fn (Collection $rows): array => $rows
                    ->pluck('school_class_id')
                    ->map(fn ($id): int => (int) $id)
                    ->unique()
                    ->all());

            if ($assignmentsBySubject->isEmpty()) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where(function (Builder $outer) use ($assignmentsBySubject): void {
                foreach ($assignmentsBySubject as $subjectId => $classIds) {
                    $outer->orWhere(function (Builder $sub) use ($subjectId, $classIds): void {
                        $sub->where('subject_id', (int) $subjectId)
                            ->whereHas('scores.student', fn (Builder $sq) => $sq->whereIn('school_class_id', $classIds));
                    });
                }
            });
        }

        $accessibleClassIds = $teacher->getAccessibleClassIds()
            ->map(fn ($id): int => (int) $id)
            ->all();

        return $query->where(function (Builder $q) use ($teacher, $accessibleClassIds): void {
            $q->where('teacher_id', $teacher->id);
            if (! empty($accessibleClassIds)) {
                $q->orWhereHas('scores.student', fn (Builder $sq) => $sq->whereIn('school_class_id', $accessibleClassIds));
            }
        });
    }

    /**
     * @param  Builder<CbtRecapScore>  $query
     * @return Builder<CbtRecapScore>
     */
    public function scopeRecapScoresQuery(Builder $query, User $user, CbtRecap $recap): Builder
    {
        $allowedClassIds = $this->getAllowedClassIdsForSubject($user, (int) $recap->subject_id);
        if ($allowedClassIds === null) {
            return $query;
        }

        if ($allowedClassIds->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('student', fn (Builder $sq) => $sq->whereIn('school_class_id', $allowedClassIds));
    }

    public function canViewRecap(User $user, CbtRecap $recap): bool
    {
        if ($this->hasFullAccess($user)) {
            return true;
        }

        if (! $user->isGuru() || ! $user->teacher) {
            return false;
        }

        $teacher = $user->teacher;
        $allowedClassIds = $this->getAllowedClassIdsForSubject($user, (int) $recap->subject_id);

        if ($teacher->hasTeachingRestrictions()) {
            if ($allowedClassIds === null || $allowedClassIds->isEmpty()) {
                return false;
            }

            return $recap->scores()
                ->whereHas('student', fn (Builder $sq) => $sq->whereIn('school_class_id', $allowedClassIds))
                ->exists();
        }

        if ((int) $recap->teacher_id === (int) $teacher->id) {
            return true;
        }

        if ($allowedClassIds !== null && $allowedClassIds->isNotEmpty()) {
            return $recap->scores()
                ->whereHas('student', fn (Builder $sq) => $sq->whereIn('school_class_id', $allowedClassIds))
                ->exists();
        }

        return false;
    }

    public function canDeleteRecap(User $user, CbtRecap $recap): bool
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

        if ((int) $recap->teacher_id !== (int) $user->teacher->id) {
            return false;
        }

        $allowedClassIds = $this->getAllowedClassIdsForSubject($user, (int) $recap->subject_id);
        if ($allowedClassIds === null) {
            return true;
        }

        if ($allowedClassIds->isEmpty()) {
            return false;
        }

        $hasOtherClassScores = $recap->scores()
            ->whereHas('student', fn (Builder $sq) => $sq->whereNotIn('school_class_id', $allowedClassIds))
            ->exists();

        return ! $hasOtherClassScores;
    }

    /**
     * @return Collection<int, Subject>
     */
    public function getFilterableSubjects(User $user): Collection
    {
        $allowedSubjectIds = $this->getAllowedSubjectIds($user);

        if ($allowedSubjectIds === null) {
            if ($this->hasFullAccess($user)) {
                return Subject::query()
                    ->whereIn('id', CbtRecap::query()->select('subject_id')->distinct())
                    ->orderBy('name')
                    ->get();
            }

            $visibleSubjectIds = $this->scopeRecapsQuery(CbtRecap::query(), $user)
                ->select('subject_id')
                ->distinct();

            return Subject::query()
                ->whereIn('id', $visibleSubjectIds)
                ->orderBy('name')
                ->get();
        }

        if ($allowedSubjectIds->isEmpty()) {
            return collect();
        }

        return Subject::query()
            ->whereIn('id', $allowedSubjectIds)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, SchoolClass>
     */
    public function getFilterableClasses(User $user, ?int $subjectId = null): Collection
    {
        if ($this->hasFullAccess($user)) {
            return SchoolClass::ordered()->get();
        }

        if (! $user->isGuru() || ! $user->teacher) {
            return collect();
        }

        $teacher = $user->teacher;
        if (! $teacher->hasTeachingRestrictions()) {
            $ids = $teacher->getAccessibleClassIds();

            return $ids->isEmpty()
                ? collect()
                : SchoolClass::ordered()->whereIn('id', $ids)->get();
        }

        $ids = $subjectId !== null
            ? $this->getAllowedClassIdsForSubject($user, $subjectId)
            : $teacher->assignments()->distinct()->pluck('school_class_id');

        if ($ids === null || $ids->isEmpty()) {
            return collect();
        }

        return SchoolClass::ordered()->whereIn('id', $ids)->get();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    public function filterReadinessRows(Collection $rows, User $user): Collection
    {
        if ($this->hasFullAccess($user)) {
            return $rows;
        }

        if (! $user->isGuru() || ! $user->teacher) {
            return collect();
        }

        $teacher = $user->teacher;
        $policy = app(CbtSchedulePolicy::class);

        return $rows->filter(function (array $row) use ($teacher, $policy): bool {
            $schedule = $row['schedule'];
            if ((int) $schedule->questionBank?->teacher_id === (int) $teacher->id) {
                return true;
            }

            return $policy->teacherMatchesSchedule($teacher, $schedule);
        })->values();
    }

    /**
     * Menghitung jumlah peserta & daftar rombel yang boleh dilihat per rekap dalam 1 query.
     *
     * @param  Collection<int, CbtRecap>  $recaps
     * @return array<int, array{count: int, classes: array<int, string>}>
     */
    public function buildRecapVisibilityMeta(Collection $recaps, User $user): array
    {
        if ($recaps->isEmpty()) {
            return [];
        }

        $recapIds = $recaps->pluck('id')->all();
        $scoreRows = CbtRecapScore::query()
            ->leftJoin('students', 'students.id', '=', 'cbt_recap_scores.student_id')
            ->whereIn('cbt_recap_scores.cbt_recap_id', $recapIds)
            ->get([
                'cbt_recap_scores.cbt_recap_id',
                'cbt_recap_scores.school_class_name',
                'students.school_class_id',
            ])
            ->groupBy('cbt_recap_id');

        $classCache = [];
        $meta = [];

        foreach ($recaps as $recap) {
            $subjectId = (int) $recap->subject_id;
            if (! array_key_exists($subjectId, $classCache)) {
                $classCache[$subjectId] = $this->getAllowedClassIdsForSubject($user, $subjectId);
            }

            $allowedClassIds = $classCache[$subjectId];
            $rows = $scoreRows->get($recap->id, collect());

            if ($allowedClassIds !== null) {
                $allowedLookup = array_flip($allowedClassIds->all());
                $rows = $rows->filter(fn ($row): bool => $row->school_class_id !== null && isset($allowedLookup[(int) $row->school_class_id]));
            }

            $classes = $rows->pluck('school_class_name')
                ->map(fn ($name): string => trim((string) $name))
                ->filter(fn (string $name): bool => $name !== '' && $name !== '-')
                ->unique()
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->all();

            $meta[$recap->id] = [
                'count' => $rows->count(),
                'classes' => $classes,
            ];
        }

        return $meta;
    }
}
