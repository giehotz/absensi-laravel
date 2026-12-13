<?php

namespace App\Services\Assessment;

use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentPackage;
use App\Models\AssessmentScore;
use App\Models\Cbt\CbtRecap;
use App\Models\Cbt\CbtRecapScore;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentScore;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\Ujian\UjianJenis;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CbtAssessmentSyncService
{
    /**
     * Kumpulkan daftar ujian/rekap CBT yang memiliki nilai siswa dan boleh diakses guru pengampu.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getSyncableSourcesForTeacher(User $user, Teacher $teacher): Collection
    {
        $schedules = CbtSchedule::query()
            ->with([
                'ujianJenis',
                'questionBank.subject',
                'ujianJadwal',
                'studentScores' => fn ($q) => $q->with('student.schoolClass:id,name,level'),
            ])
            ->whereHas('studentScores')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $recapsByScheduleId = CbtRecap::query()
            ->with([
                'ujianJenis',
                'subject',
                'scores' => fn ($q) => $q->with('student.schoolClass:id,name,level'),
            ])
            ->whereHas('scores')
            ->orderByDesc('exam_date')
            ->orderByDesc('id')
            ->get()
            ->groupBy('cbt_schedule_id');

        $sources = collect();
        $handledScheduleIds = [];

        foreach ($schedules as $schedule) {
            if (! Gate::forUser($user)->allows('view', $schedule)) {
                continue;
            }

            $bank = $schedule->questionBank;
            $subjectId = (int) ($bank?->subject_id ?? $schedule->ujianJadwal?->subject_id ?? 0);
            if ($subjectId <= 0) {
                continue;
            }

            /** @var CbtRecap|null $matchingRecap */
            $matchingRecap = $recapsByScheduleId->get($schedule->id)?->first();
            $useRecap = $matchingRecap && Gate::forUser($user)->allows('view', $matchingRecap);

            $rawScores = $useRecap ? $matchingRecap->scores : $schedule->studentScores;
            $classSummary = $this->summarizeAccessibleClasses($rawScores, $teacher, $subjectId);
            if ($classSummary->isEmpty()) {
                continue;
            }

            $handledScheduleIds[] = $schedule->id;
            $jenis = $useRecap ? ($matchingRecap->ujianJenis ?? $schedule->ujianJenis) : $schedule->ujianJenis;
            $detectedType = AssessmentPackage::resolveTypeFromUjianJenis($jenis);

            $sources->push([
                'source_key' => $useRecap ? "recap:{$matchingRecap->id}" : "schedule:{$schedule->id}",
                'title' => $useRecap
                    ? $matchingRecap->exam_title
                    : (($jenis?->nama_jenis ?? 'Ujian CBT').' — '.($bank?->subject?->name ?? 'Mapel')),
                'ujian_jenis_kode' => $jenis?->kode_jenis ?? 'CBT',
                'ujian_jenis_nama' => $jenis?->nama_jenis ?? 'Ujian CBT',
                'subject_id' => $subjectId,
                'subject_name' => $bank?->subject?->name ?? '-',
                'academic_year_id' => (int) ($schedule->academic_year_id ?? $matchingRecap?->academic_year_id ?? 0),
                'exam_date' => $schedule->start_date?->format('d/m/Y') ?? $matchingRecap?->exam_date?->format('d/m/Y') ?? '-',
                'detected_type' => $detectedType,
                'detected_type_label' => AssessmentPackage::typeLabelFor($detectedType),
                'source_origin' => $useRecap ? 'Snapshot Rekap CBT' : 'Nilai CBT Langsung',
                'kkm' => (int) ($bank?->kkm ?? 75),
                'total_scores' => (int) $classSummary->sum('score_count'),
                'classes' => $classSummary->values()->all(),
            ]);
        }

        // Sertakan arsip CbtRecap mandiri/lama yang jadwalnya tidak masuk daftar di atas
        foreach ($recapsByScheduleId as $scheduleId => $recapGroup) {
            if ($scheduleId && in_array((int) $scheduleId, $handledScheduleIds, true)) {
                continue;
            }

            foreach ($recapGroup as $recap) {
                if (! Gate::forUser($user)->allows('view', $recap)) {
                    continue;
                }

                $subjectId = (int) $recap->subject_id;
                $classSummary = $this->summarizeAccessibleClasses($recap->scores, $teacher, $subjectId);
                if ($classSummary->isEmpty()) {
                    continue;
                }

                $detectedType = AssessmentPackage::resolveTypeFromUjianJenis($recap->ujianJenis);
                $bankCfg = is_array($recap->bank_config_snapshot) ? $recap->bank_config_snapshot : [];

                $sources->push([
                    'source_key' => "recap:{$recap->id}",
                    'title' => $recap->exam_title,
                    'ujian_jenis_kode' => $recap->ujianJenis?->kode_jenis ?? 'CBT',
                    'ujian_jenis_nama' => $recap->ujianJenis?->nama_jenis ?? 'Ujian CBT',
                    'subject_id' => $subjectId,
                    'subject_name' => $recap->subject?->name ?? '-',
                    'academic_year_id' => (int) $recap->academic_year_id,
                    'exam_date' => $recap->exam_date?->format('d/m/Y') ?? '-',
                    'detected_type' => $detectedType,
                    'detected_type_label' => AssessmentPackage::typeLabelFor($detectedType),
                    'source_origin' => 'Snapshot Rekap CBT',
                    'kkm' => (int) ($bankCfg['kkm'] ?? 75),
                    'total_scores' => (int) $classSummary->sum('score_count'),
                    'classes' => $classSummary->values()->all(),
                ]);
            }
        }

        return $sources->values();
    }

    /**
     * Sinkronkan nilai CBT ke paket penilaian guru dengan deteksi kategori otomatis.
     *
     * @return array{
     *   detected_type: string,
     *   detected_type_label: string,
     *   synced_scores: int,
     *   synced_packages: Collection<int, AssessmentPackage>,
     *   skipped_locked_classes: array<int, string>
     * }
     */
    public function syncFromSource(
        User $user,
        Teacher $teacher,
        string $sourceKey,
        ?int $schoolClassId = null,
        int $sheetNumber = 1
    ): array {
        [$kind, $idStr] = array_pad(explode(':', $sourceKey, 2), 2, null);
        $sourceId = (int) $idStr;

        abort_unless(in_array($kind, ['schedule', 'recap'], true) && $sourceId > 0, 422, 'Sumber nilai CBT tidak valid.');

        $jenis = null;
        $subjectId = 0;
        $academicYearId = 0;
        $kkm = 75;
        $examTitle = 'Penilaian CBT';
        $scoreRows = collect();

        if ($kind === 'recap') {
            $recap = CbtRecap::with(['ujianJenis', 'subject', 'scores.student.schoolClass'])->findOrFail($sourceId);
            Gate::forUser($user)->authorize('view', $recap);

            $jenis = $recap->ujianJenis;
            $subjectId = (int) $recap->subject_id;
            $academicYearId = (int) $recap->academic_year_id;
            $bankCfg = is_array($recap->bank_config_snapshot) ? $recap->bank_config_snapshot : [];
            $kkm = (int) ($bankCfg['kkm'] ?? 75);
            $examTitle = $recap->exam_title;
            $scoreRows = $recap->scores;
        } else {
            $schedule = CbtSchedule::with(['ujianJenis', 'questionBank.subject', 'ujianJadwal', 'studentScores.student.schoolClass'])
                ->findOrFail($sourceId);
            Gate::forUser($user)->authorize('view', $schedule);

            $bank = $schedule->questionBank;
            $jenis = $schedule->ujianJenis;
            $subjectId = (int) ($bank?->subject_id ?? $schedule->ujianJadwal?->subject_id ?? 0);
            $academicYearId = (int) ($schedule->academic_year_id
                ?? $bank?->academic_year_id
                ?? AcademicYear::activeSemester()?->id
                ?? 0);
            $kkm = (int) ($bank?->kkm ?? 75);
            $examTitle = ($jenis?->nama_jenis ?? 'Ujian CBT').' — '.($bank?->subject?->name ?? 'Mapel');
            $scoreRows = $schedule->studentScores;
        }

        abort_if($subjectId <= 0 || $academicYearId <= 0, 422, 'Data mata pelajaran atau tahun ajaran CBT belum lengkap.');

        $detectedType = AssessmentPackage::resolveTypeFromUjianJenis($jenis);
        $targetSheetNum = $detectedType === 'materi' ? max(1, min(15, $sheetNumber)) : 1;

        if ($schoolClassId !== null) {
            abort_unless(
                $teacher->canTeach($subjectId, $schoolClassId) && $teacher->canAccessClass($schoolClassId),
                403,
                'Anda tidak memiliki penugasan atau hak akses untuk kelas tersebut.'
            );
        }

        $classesWithScores = $scoreRows
            ->filter(fn ($row): bool => $row->student !== null && $row->student->school_class_id !== null)
            ->groupBy(fn ($row): int => (int) $row->student->school_class_id);

        abort_if($classesWithScores->isEmpty(), 422, 'Tidak ada nilai siswa pada sumber CBT ini untuk disinkronkan.');

        $authorizedClasses = $classesWithScores->filter(
            fn (Collection $rows, int $classId): bool => $teacher->canTeach($subjectId, $classId) && $teacher->canAccessClass($classId)
        );

        abort_if($authorizedClasses->isEmpty(), 403, 'Anda tidak memiliki penugasan atau hak akses ke kelas pada jadwal CBT ini.');

        $groupedByClass = $schoolClassId !== null
            ? $authorizedClasses->only([$schoolClassId])
            : $authorizedClasses;

        abort_if($groupedByClass->isEmpty(), 422, 'Tidak ada nilai siswa pada kelas yang Anda pilih untuk disinkronkan.');

        $syncedScores = 0;
        $syncedPackages = collect();
        $skippedLockedClasses = [];

        DB::transaction(function () use (
            $groupedByClass,
            $academicYearId,
            $subjectId,
            $teacher,
            $user,
            $detectedType,
            $targetSheetNum,
            $kkm,
            $jenis,
            $examTitle,
            &$syncedScores,
            &$syncedPackages,
            &$skippedLockedClasses
        ): void {
            $classesById = SchoolClass::whereIn('id', $groupedByClass->keys()->all())->get()->keyBy('id');

            foreach ($groupedByClass as $classId => $rows) {
                $schoolClass = $classesById->get($classId);
                $className = $schoolClass?->name ?? "Kelas #{$classId}";

                $package = AssessmentPackage::firstOrCreate(
                    [
                        'academic_year_id' => $academicYearId,
                        'school_class_id' => $classId,
                        'subject_id' => $subjectId,
                        'type' => $detectedType,
                    ],
                    [
                        'teacher_id' => $teacher->id,
                        'title' => $this->buildDefaultPackageTitle($detectedType, $jenis, $examTitle, $className),
                        'kktp_default' => min(100, max(0, $kkm)),
                        'status' => 'draft',
                    ]
                );

                if ($package->isLocked()) {
                    $skippedLockedClasses[] = "{$className} (terkunci)";

                    continue;
                }

                if (! Gate::forUser($user)->allows('update', $package)) {
                    $skippedLockedClasses[] = "{$className} (dikelola guru lain)";

                    continue;
                }

                $sheetName = match ($detectedType) {
                    'sts' => 'STS',
                    'sas' => 'SAS',
                    default => "SUM {$targetSheetNum}",
                };

                $assessment = Assessment::firstOrCreate(
                    [
                        'assessment_package_id' => $package->id,
                        'sheet_number' => $targetSheetNum,
                    ],
                    [
                        'sheet_name' => $sheetName,
                        'materi' => $jenis?->nama_jenis ?? $examTitle,
                        'kktp' => $package->kktp_default,
                        'max_score' => 100,
                        'is_active' => true,
                    ]
                );

                $assessment->update(['is_active' => true]);

                foreach ($rows as $row) {
                    $rawScore = round((float) ($row->total_score ?? 0), 2);
                    $finalScore = round((float) ($row->katrol_score ?? $row->total_score ?? 0), 2);
                    $isKatrol = $row->katrol_score !== null && $finalScore !== $rawScore;

                    AssessmentScore::updateOrCreate(
                        [
                            'assessment_id' => $assessment->id,
                            'student_id' => (int) $row->student_id,
                        ],
                        [
                            'score' => $finalScore,
                            'nilai_asli' => $rawScore,
                            'is_katrol' => $isKatrol,
                            'katrol_meta' => $isKatrol ? ['source' => 'cbt_sync'] : null,
                            'status' => AssessmentScore::resolveStatus($finalScore, (float) $assessment->kktp),
                        ]
                    );

                    $syncedScores++;
                }

                $syncedPackages->push($package);
            }
        });

        return [
            'detected_type' => $detectedType,
            'detected_type_label' => AssessmentPackage::typeLabelFor($detectedType),
            'synced_scores' => $syncedScores,
            'synced_packages' => $syncedPackages,
            'skipped_locked_classes' => $skippedLockedClasses,
        ];
    }

    /**
     * @param  Collection<int, CbtStudentScore|CbtRecapScore>  $scores
     * @return Collection<int, array{id: int, name: string, score_count: int}>
     */
    private function summarizeAccessibleClasses(Collection $scores, Teacher $teacher, int $subjectId): Collection
    {
        return $scores
            ->filter(fn ($row): bool => $row->student !== null && $row->student->school_class_id !== null)
            ->groupBy(fn ($row): int => (int) $row->student->school_class_id)
            ->filter(fn (Collection $rows, int $classId): bool => $teacher->canTeach($subjectId, $classId) && $teacher->canAccessClass($classId))
            ->map(function (Collection $rows, int $classId): array {
                $className = $rows->first()?->student?->schoolClass?->name ?? "Kelas #{$classId}";

                return [
                    'id' => $classId,
                    'name' => $className,
                    'score_count' => $rows->count(),
                ];
            })
            ->sortBy('name')
            ->values();
    }

    private function buildDefaultPackageTitle(string $type, ?UjianJenis $jenis, string $examTitle, string $className): string
    {
        if ($type === 'sts') {
            return ($jenis?->nama_jenis ?: 'Asesmen Sumatif Tengah Semester (STS)')." — {$className}";
        }

        if ($type === 'sas') {
            return ($jenis?->nama_jenis ?: 'Asesmen Sumatif Akhir Semester (SAS)')." — {$className}";
        }

        return "{$examTitle} — {$className}";
    }
}
