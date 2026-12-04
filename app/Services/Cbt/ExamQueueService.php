<?php

namespace App\Services\Cbt;

use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtQuestionBank;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentDuration;
use App\Models\Cbt\CbtStudentQuestion;
use App\Models\Cbt\CbtStudentScore;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class ExamQueueService
{
    /**
     * Buat antrean soal siswa secara atomik (atau kembalikan yang sudah ada).
     */
    public function createQueue(CbtSchedule $schedule, Student $student): CbtStudentDuration
    {
        return DB::transaction(function () use ($schedule, $student): CbtStudentDuration {
            $duration = CbtStudentDuration::query()
                ->where('cbt_schedule_id', $schedule->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            $existingQuestionsCount = CbtStudentQuestion::query()
                ->where('cbt_schedule_id', $schedule->id)
                ->where('student_id', $student->id)
                ->count();

            $isRepeatReset = $duration && $duration->reset_mode === CbtStudentDuration::RESET_REPEAT_ALL;

            if ($duration && $existingQuestionsCount > 0 && ! $isRepeatReset) {
                return $duration;
            }

            if ($isRepeatReset) {
                CbtStudentQuestion::query()
                    ->where('cbt_schedule_id', $schedule->id)
                    ->where('student_id', $student->id)
                    ->delete();

                CbtStudentScore::query()
                    ->where('cbt_schedule_id', $schedule->id)
                    ->where('student_id', $student->id)
                    ->delete();
            }

            $bank = $schedule->cbt_question_bank_id ? $schedule->questionBank()->first() : null;
            if (! $bank) {
                abort(422, 'Jadwal ujian CBT belum memiliki Bank Soal yang ditetapkan.');
            }

            $questionsByType = CbtQuestion::query()
                ->where('cbt_question_bank_id', $bank->id)
                ->displayed()
                ->orderBy('question_type')
                ->orderBy('question_number')
                ->get()
                ->groupBy('question_type');

            $typeConfigs = [
                CbtQuestion::TYPE_PG => [
                    'display' => (int) $bank->pg_display,
                    'weight' => (float) $bank->pg_weight,
                ],
                CbtQuestion::TYPE_PG_KOMPLEKS => [
                    'display' => (int) $bank->kompleks_display,
                    'weight' => (float) $bank->kompleks_weight,
                ],
                CbtQuestion::TYPE_MENJODOHKAN => [
                    'display' => (int) $bank->jodohkan_display,
                    'weight' => (float) $bank->jodohkan_weight,
                ],
                CbtQuestion::TYPE_ISIAN => [
                    'display' => (int) $bank->isian_display,
                    'weight' => (float) $bank->isian_weight,
                ],
                CbtQuestion::TYPE_ESAI => [
                    'display' => (int) $bank->esai_display,
                    'weight' => (float) $bank->esai_weight,
                ],
            ];

            $rowsToInsert = [];
            $aliasNumber = 1;
            $now = now();

            foreach ($typeConfigs as $type => $cfg) {
                $pool = $questionsByType->get($type, collect());
                if ($pool->isEmpty()) {
                    continue;
                }

                $quota = $cfg['display'] > 0 ? min($cfg['display'], $pool->count()) : $pool->count();
                if ($quota <= 0) {
                    continue;
                }

                $selected = $schedule->shuffle_questions
                    ? $pool->shuffle()->take($quota)->values()
                    : $pool->take($quota)->values();

                $maxPoint = round($cfg['weight'] / $quota, 4);

                foreach ($selected as $question) {
                    /** @var CbtQuestion $question */
                    [$optionAliases, $answerAlias] = $this->buildOptionAliases($question, $bank, (bool) $schedule->shuffle_options);

                    $rowsToInsert[] = [
                        'cbt_schedule_id' => $schedule->id,
                        'student_id' => $student->id,
                        'cbt_question_bank_id' => $bank->id,
                        'cbt_question_id' => $question->id,
                        'question_type' => (int) $question->question_type,
                        'original_number' => (int) $question->question_number,
                        'alias_number' => $aliasNumber++,
                        'option_aliases' => $optionAliases !== null ? json_encode($optionAliases, JSON_UNESCAPED_UNICODE) : null,
                        'answer_alias' => $answerAlias,
                        'answer_key' => $question->answer_key !== null ? json_encode($question->answer_key, JSON_UNESCAPED_UNICODE) : null,
                        'student_answer' => null,
                        'max_point' => $maxPoint,
                        'corrected_score' => null,
                        'is_manual_graded' => false,
                        'is_doubtful' => false,
                        'is_finished_flag' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if (! empty($rowsToInsert)) {
                CbtStudentQuestion::insert($rowsToInsert);
            }

            if ($duration) {
                $duration->update([
                    'status' => CbtStudentDuration::STATUS_IN_PROGRESS,
                    'elapsed_time' => '00:00:00',
                    'elapsed_seconds' => 0,
                    'started_at' => $now,
                    'finished_at' => null,
                    'reset_mode' => CbtStudentDuration::RESET_NONE,
                ]);

                return $duration->fresh();
            }

            return CbtStudentDuration::create([
                'cbt_schedule_id' => $schedule->id,
                'student_id' => $student->id,
                'status' => CbtStudentDuration::STATUS_IN_PROGRESS,
                'elapsed_time' => '00:00:00',
                'elapsed_seconds' => 0,
                'started_at' => $now,
                'finished_at' => null,
                'reset_mode' => CbtStudentDuration::RESET_NONE,
            ]);
        });
    }

    /**
     * Bangun peta alias opsi (untuk PG tipe 1) dan hitung answer_alias.
     *
     * @return array{0: array<string, string>|null, 1: string|null}
     */
    private function buildOptionAliases(CbtQuestion $question, CbtQuestionBank $bank, bool $shuffleOptions): array
    {
        if ((int) $question->question_type !== CbtQuestion::TYPE_PG) {
            return [null, null];
        }

        $optionCount = max(2, min(5, (int) ($bank->option_count ?: 4)));
        $baseKeys = array_slice(['a', 'b', 'c', 'd', 'e'], 0, $optionCount);

        $sourceKeys = $baseKeys;
        if ($shuffleOptions) {
            shuffle($sourceKeys);
        }

        $aliases = [];
        foreach ($baseKeys as $idx => $displayKey) {
            $aliases[$displayKey] = $sourceKeys[$idx];
        }

        $correctOriginal = strtolower(trim((string) ($question->answer_key['correct'] ?? '')));
        $answerAlias = null;
        foreach ($aliases as $displayKey => $origKey) {
            if ($origKey === $correctOriginal) {
                $answerAlias = strtoupper($displayKey);
                break;
            }
        }

        return [$aliases, $answerAlias];
    }
}
