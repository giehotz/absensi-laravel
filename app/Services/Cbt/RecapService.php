<?php

namespace App\Services\Cbt;

use App\Models\Cbt\CbtGradeAudit;
use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtRecap;
use App\Models\Cbt\CbtRecapScore;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentDuration;
use App\Models\Cbt\CbtStudentQuestion;
use App\Models\Cbt\CbtStudentScore;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Ujian\UjianPeriode;
use App\Models\Ujian\UjianPeserta;
use App\Models\User;
use App\Services\Ujian\ClassLabelResolver;
use App\Services\Ujian\TingkatParser;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RecapService
{
    public function createSnapshot(CbtSchedule $schedule, User $actor): CbtRecap
    {
        return DB::transaction(function () use ($schedule, $actor): CbtRecap {
            $schedule->load(['questionBank.subject', 'ujianJenis', 'academicYear']);
            $bank = $schedule->questionBank;

            $targetClassIds = array_map('intval', $bank?->target_class_ids ?? []);
            $classesSnapshot = SchoolClass::whereIn('id', $targetClassIds)
                ->get(['id', 'name', 'level'])
                ->toArray();

            $bankConfigSnapshot = [
                'pg_display' => $bank?->pg_display,
                'pg_weight' => $bank?->pg_weight,
                'kompleks_display' => $bank?->kompleks_display,
                'kompleks_weight' => $bank?->kompleks_weight,
                'jodohkan_display' => $bank?->jodohkan_display,
                'jodohkan_weight' => $bank?->jodohkan_weight,
                'isian_display' => $bank?->isian_display,
                'isian_weight' => $bank?->isian_weight,
                'esai_display' => $bank?->esai_display,
                'esai_weight' => $bank?->esai_weight,
                'kkm' => $bank?->kkm,
            ];

            $recap = CbtRecap::create([
                'cbt_schedule_id' => $schedule->id,
                'academic_year_id' => $schedule->academic_year_id,
                'ujian_jenis_id' => $schedule->ujian_jenis_id,
                'subject_id' => $bank->subject_id,
                'teacher_id' => $bank->teacher_id,
                'bank_code' => $bank->bank_code,
                'exam_title' => ($schedule->ujianJenis?->nama_jenis ?? 'Ujian').' — '.($bank->subject?->name ?? 'Mapel'),
                'exam_date' => $schedule->start_date?->toDateString() ?? now()->toDateString(),
                'bank_config_snapshot' => $bankConfigSnapshot,
                'classes_snapshot' => $classesSnapshot,
                'questions_snapshot' => [],
                'recapped_by' => $actor->id,
            ]);

            $scores = CbtStudentScore::with(['student.user', 'student.schoolClass'])
                ->where('cbt_schedule_id', $schedule->id)
                ->get();

            $pesertaMap = $schedule->ujian_periode_id
                ? UjianPeserta::where('ujian_periode_id', $schedule->ujian_periode_id)
                    ->whereIn('student_id', $scores->pluck('student_id'))
                    ->pluck('nomor_peserta', 'student_id')
                : collect();

            $now = now();
            $rows = $scores->map(fn (CbtStudentScore $s): array => [
                'cbt_recap_id' => $recap->id,
                'student_id' => $s->student_id,
                'school_class_name' => $s->student?->schoolClass?->name ?? '-',
                'student_name' => $s->student?->user?->name ?? '-',
                'participant_number' => $pesertaMap[$s->student_id] ?? $s->student?->nis,
                'pg_correct' => (int) $s->pg_correct,
                'pg_score' => (float) $s->pg_score,
                'kompleks_score' => (float) $s->kompleks_score,
                'jodohkan_score' => (float) $s->jodohkan_score,
                'isian_score' => (float) $s->isian_score,
                'esai_score' => (float) $s->esai_score,
                'total_score' => (float) $s->total_score,
                'katrol_score' => $s->katrol_score !== null ? (float) $s->katrol_score : null,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();

            if (! empty($rows)) {
                CbtRecapScore::insert($rows);
            }

            $schedule->update(['is_recapped' => true]);

            return $recap;
        });
    }

    public function deleteRecap(CbtRecap $recap): void
    {
        DB::transaction(function () use ($recap): void {
            $scheduleId = $recap->cbt_schedule_id;
            $recap->scores()->delete();
            $recap->delete();

            if ($scheduleId && ! CbtRecap::where('cbt_schedule_id', $scheduleId)->exists()) {
                CbtSchedule::where('id', $scheduleId)->update(['is_recapped' => false]);
            }
        });
    }

    public function lockSchedule(CbtSchedule $schedule, User $actor): void
    {
        DB::transaction(function () use ($schedule, $actor): void {
            $schedule->update(['is_recapped' => true]);

            CbtGradeAudit::create([
                'cbt_schedule_id' => $schedule->id,
                'actor_id' => $actor->id,
                'action' => 'recap_locked',
                'summary' => 'Rekap jadwal CBT dikunci (Final).',
            ]);
        });
    }

    public function unlockSchedule(CbtSchedule $schedule, User $actor, string $reason): void
    {
        DB::transaction(function () use ($schedule, $actor, $reason): void {
            $schedule->update(['is_recapped' => false]);

            CbtGradeAudit::create([
                'cbt_schedule_id' => $schedule->id,
                'actor_id' => $actor->id,
                'action' => 'recap_unlocked',
                'summary' => "Kunci rekap dibuka: {$reason}",
                'payload' => ['reason' => $reason],
            ]);
        });
    }

    /**
     * Matriks kesiapan rekap seluruh jadwal CBT pada periode ujian tertentu.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function buildReadinessMatrix(?UjianPeriode $periode): Collection
    {
        if (! $periode) {
            return collect();
        }

        $schedules = CbtSchedule::query()
            ->with(['questionBank.subject', 'ujianJenis', 'ujianJadwal'])
            ->where('ujian_periode_id', $periode->id)
            ->orderBy('start_date')
            ->orderBy('jam_ke')
            ->get();

        if ($schedules->isEmpty()) {
            return collect();
        }

        $scheduleIds = $schedules->pluck('id');

        $durationCounts = CbtStudentDuration::query()
            ->whereIn('cbt_schedule_id', $scheduleIds)
            ->selectRaw('cbt_schedule_id, status, COUNT(*) as total')
            ->groupBy('cbt_schedule_id', 'status')
            ->get()
            ->groupBy('cbt_schedule_id');

        $ungradedCounts = CbtStudentQuestion::query()
            ->whereIn('cbt_schedule_id', $scheduleIds)
            ->whereIn('question_type', [CbtQuestion::TYPE_ISIAN, CbtQuestion::TYPE_ESAI])
            ->where('is_manual_graded', false)
            ->selectRaw('cbt_schedule_id, COUNT(*) as total')
            ->groupBy('cbt_schedule_id')
            ->pluck('total', 'cbt_schedule_id');

        return $schedules->map(function (CbtSchedule $sch) use ($durationCounts, $ungradedCounts): array {
            $durRows = $durationCounts->get($sch->id, collect());
            $finishedCount = (int) ($durRows->firstWhere('status', CbtStudentDuration::STATUS_FINISHED)?->total ?? 0);
            $inProgressCount = (int) ($durRows->firstWhere('status', CbtStudentDuration::STATUS_IN_PROGRESS)?->total ?? 0);
            $ungradedManual = (int) ($ungradedCounts->get($sch->id) ?? 0);

            if ($sch->is_recapped) {
                $statusKey = 'locked';
                $statusLabel = 'Terkunci (Final)';
                $badgeClass = 'bg-indigo-200 text-indigo-950';
            } elseif ($inProgressCount > 0) {
                $statusKey = 'in_progress';
                $statusLabel = 'Sedang Berlangsung';
                $badgeClass = 'bg-sky-200 text-sky-950';
            } elseif ($finishedCount === 0) {
                $statusKey = 'not_started';
                $statusLabel = 'Belum Ujian';
                $badgeClass = 'bg-slate-200 text-slate-800';
            } elseif ($ungradedManual > 0) {
                $statusKey = 'needs_grading';
                $statusLabel = 'Esai Belum Dikoreksi';
                $badgeClass = 'bg-[#FFF3BF] text-amber-950';
            } else {
                $statusKey = 'ready';
                $statusLabel = 'Siap Direkap';
                $badgeClass = 'bg-[#D3F9D8] text-emerald-950';
            }

            return [
                'schedule' => $sch,
                'finished_count' => $finishedCount,
                'in_progress_count' => $inProgressCount,
                'ungraded_manual_count' => $ungradedManual,
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
                'badge_class' => $badgeClass,
            ];
        });
    }

    /**
     * Menyusun leger nilai lintas mata pelajaran CBT per rombel pada periode aktif.
     *
     * @return array{
     *   subjects: array<int, array<string, mixed>>,
     *   rows: array<int, array<string, mixed>>,
     *   summary: array{student_count: int, pass_count: int, class_avg: float}
     * }
     */
    public function buildClassLeger(UjianPeriode $periode, SchoolClass $schoolClass, string $source = 'final'): array
    {
        $classLevel = ClassLabelResolver::levelFromName($schoolClass->name)
            ?? TingkatParser::parseSingle((string) $schoolClass->level);

        $schedules = CbtSchedule::query()
            ->with(['questionBank.subject', 'ujianJadwal'])
            ->where('ujian_periode_id', $periode->id)
            ->whereNotNull('cbt_question_bank_id')
            ->orderBy('start_date')
            ->orderBy('jam_ke')
            ->get()
            ->filter(function (CbtSchedule $sch) use ($schoolClass, $classLevel): bool {
                $jadwal = $sch->ujianJadwal;
                if ($jadwal) {
                    if ($jadwal->school_class_id !== null) {
                        return (int) $jadwal->school_class_id === (int) $schoolClass->id;
                    }

                    return $classLevel !== null && in_array($classLevel, $jadwal->getTargetLevels(), true);
                }

                $targetIds = array_map('intval', $sch->questionBank?->target_class_ids ?? []);

                return empty($targetIds) || in_array((int) $schoolClass->id, $targetIds, true);
            })
            ->values();

        $students = Student::query()
            ->with('user')
            ->where('school_class_id', $schoolClass->id)
            ->get()
            ->sortBy(fn (Student $st): string => $st->user?->name ?? '')
            ->values();

        $subjects = [];
        $kkmMap = [];
        foreach ($schedules as $sch) {
            $subjId = (int) ($sch->questionBank?->subject_id ?? $sch->id);
            $kkm = (float) ($sch->questionBank?->kkm ?? 75);
            $kkmMap[$sch->id] = $kkm;
            $subjects[] = [
                'schedule_id' => (int) $sch->id,
                'subject_id' => $subjId,
                'code' => $sch->questionBank?->subject?->code ?? '-',
                'name' => $sch->questionBank?->subject?->name ?? 'Mapel',
                'kkm' => $kkm,
            ];
        }

        $scoresBySchedule = $schedules->isEmpty() || $students->isEmpty()
            ? collect()
            : CbtStudentScore::query()
                ->whereIn('cbt_schedule_id', $schedules->pluck('id'))
                ->whereIn('student_id', $students->pluck('id'))
                ->get()
                ->groupBy('student_id');

        $rows = [];
        foreach ($students as $student) {
            $studentScores = $scoresBySchedule->get($student->id, collect())->keyBy('cbt_schedule_id');
            $subjectValues = [];
            $sum = 0.0;
            $countFilled = 0;
            $belowKkmCount = 0;

            foreach ($schedules as $sch) {
                /** @var CbtStudentScore|null $sc */
                $sc = $studentScores->get($sch->id);
                $val = null;
                if ($sc) {
                    $val = $source === 'raw'
                        ? round((float) $sc->total_score, 2)
                        : round((float) ($sc->katrol_score !== null ? $sc->katrol_score : $sc->total_score), 2);
                    $sum += $val;
                    $countFilled++;
                    if ($val < ($kkmMap[$sch->id] ?? 75)) {
                        $belowKkmCount++;
                    }
                }
                $subjectValues[$sch->id] = $val;
            }

            $avg = $countFilled > 0 ? round($sum / $countFilled, 2) : 0.0;
            $rows[] = [
                'student_id' => (int) $student->id,
                'nis' => $student->nis,
                'nisn' => $student->nisn,
                'name' => $student->user?->name ?? '-',
                'scores' => $subjectValues,
                'total' => round($sum, 2),
                'average' => $avg,
                'below_kkm_count' => $belowKkmCount,
                'is_passed' => $countFilled > 0 && $belowKkmCount === 0,
                'rank' => 0,
            ];
        }

        $sortedIndices = array_keys($rows);
        usort($sortedIndices, fn (int $a, int $b): int => $rows[$b]['total'] <=> $rows[$a]['total']);
        foreach ($sortedIndices as $pos => $idx) {
            $rows[$idx]['rank'] = $pos + 1;
        }

        $studentCount = count($rows);
        $passCount = count(array_filter($rows, fn (array $r): bool => $r['is_passed']));
        $classAvg = $studentCount > 0 ? round(array_sum(array_column($rows, 'average')) / $studentCount, 2) : 0.0;

        return [
            'subjects' => $subjects,
            'rows' => $rows,
            'summary' => [
                'student_count' => $studentCount,
                'pass_count' => $passCount,
                'class_avg' => $classAvg,
            ],
        ];
    }
}
