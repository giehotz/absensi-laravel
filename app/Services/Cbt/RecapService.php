<?php

namespace App\Services\Cbt;

use App\Models\Cbt\CbtRecap;
use App\Models\Cbt\CbtRecapScore;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentScore;
use App\Models\SchoolClass;
use App\Models\Ujian\UjianPeserta;
use App\Models\User;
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
}
