<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Cbt\Concerns\ResolvesCbtScheduleScope;
use App\Http\Controllers\Controller;
use App\Models\Cbt\CbtExamLog;
use App\Models\Cbt\CbtGradeAudit;
use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentDuration;
use App\Models\Cbt\CbtStudentQuestion;
use App\Models\Cbt\CbtStudentScore;
use App\Models\Student;
use App\Services\Cbt\ScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KoreksiController extends Controller
{
    use ResolvesCbtScheduleScope;

    public function show(Request $request, CbtSchedule $schedule, Student $student): View
    {
        $this->authorizeScheduleRead($request, $schedule);

        $schedule->loadMissing(['questionBank.subject', 'ujianJenis', 'ujianPeriode']);
        $student->loadMissing(['user', 'schoolClass']);

        $studentQuestions = CbtStudentQuestion::query()
            ->with('question')
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->orderBy('question_type')
            ->orderBy('original_number')
            ->get();

        $score = CbtStudentScore::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->first();

        $bank = $schedule->questionBank;
        $maxPointsByType = [
            CbtQuestion::TYPE_PG => $bank && ($bank->pg_display ?: 0) > 0 ? round((float) $bank->pg_weight / $bank->pg_display, 2) : 0.0,
            CbtQuestion::TYPE_PG_KOMPLEKS => $bank && ($bank->kompleks_display ?: 0) > 0 ? round((float) $bank->kompleks_weight / $bank->kompleks_display, 2) : 0.0,
            CbtQuestion::TYPE_MENJODOHKAN => $bank && ($bank->jodohkan_display ?: 0) > 0 ? round((float) $bank->jodohkan_weight / $bank->jodohkan_display, 2) : 0.0,
            CbtQuestion::TYPE_ISIAN => $bank && ($bank->isian_display ?: 0) > 0 ? round((float) $bank->isian_weight / $bank->isian_display, 2) : 0.0,
            CbtQuestion::TYPE_ESAI => $bank && ($bank->esai_display ?: 0) > 0 ? round((float) $bank->esai_weight / $bank->esai_display, 2) : 0.0,
        ];

        $duration = CbtStudentDuration::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->first();

        $examLogs = CbtExamLog::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->get();

        $forensic = [
            'started_at' => $duration?->started_at,
            'finished_at' => $duration?->finished_at,
            'elapsed_time' => $duration?->elapsed_time ?? '-',
            'reset_count' => (int) ($duration?->reset_count ?? 0),
            'leave_count' => $examLogs->filter(fn (CbtExamLog $log): bool => filled($log->violation_reason))->count(),
            'receipt_code' => $duration?->receipt_code,
        ];

        $canWrite = $this->canMutateSchedule($request, $schedule) && ! $schedule->is_recapped;
        $lockContext = $this->buildLockBannerContext($request, $schedule);

        return view('cbt.koreksi.show', compact(
            'schedule',
            'student',
            'studentQuestions',
            'score',
            'maxPointsByType',
            'forensic',
            'canWrite',
            'lockContext'
        ));
    }

    public function store(Request $request, CbtSchedule $schedule, Student $student, ScoringService $scoringService): RedirectResponse
    {
        $this->authorizeScheduleWrite($request, $schedule);

        if ($schedule->is_recapped) {
            return back()->with('error', 'Jadwal ujian ini sudah dikunci/direkap dan koreksi tidak dapat diubah.');
        }

        $validated = $request->validate([
            'scores' => ['required', 'array'],
            'scores.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:500'],
        ]);

        $studentQuestions = CbtStudentQuestion::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->where('student_id', $student->id)
            ->whereIn('id', array_keys($validated['scores']))
            ->get()
            ->keyBy('id');

        DB::transaction(function () use ($validated, $studentQuestions): void {
            foreach ($validated['scores'] as $sqId => $rawScore) {
                if ($rawScore === null || $rawScore === '') {
                    continue;
                }

                $sq = $studentQuestions->get((int) $sqId);
                if (! $sq) {
                    continue;
                }

                $note = $validated['notes'][$sqId] ?? $sq->grader_note;

                $sq->update([
                    'corrected_score' => round((float) $rawScore, 2),
                    'is_manual_graded' => true,
                    'grader_note' => $note !== null ? trim((string) $note) : null,
                ]);
            }
        });

        $scoringService->calculateForStudent($schedule, $student);

        return redirect()
            ->route('cbt.manage.koreksi.show', ['schedule' => $schedule->id, 'student' => $student->id])
            ->with('success', 'Skor koreksi manual berhasil disimpan dan nilai akhir telah dihitung ulang.');
    }

    public function byQuestion(Request $request, CbtSchedule $schedule): View
    {
        $this->authorizeScheduleRead($request, $schedule);
        $schedule->loadMissing(['questionBank.subject', 'ujianJenis']);

        $bank = $schedule->questionBank;
        $manualQuestions = $bank
            ? CbtQuestion::query()
                ->where('cbt_question_bank_id', $bank->id)
                ->whereIn('question_type', [CbtQuestion::TYPE_ISIAN, CbtQuestion::TYPE_ESAI])
                ->orderBy('question_type')
                ->orderBy('question_number')
                ->get()
            : collect();

        $selectedQuestionId = $request->filled('cbt_question_id')
            ? $request->integer('cbt_question_id')
            : $manualQuestions->first()?->id;
        $selectedQuestion = $selectedQuestionId ? $manualQuestions->firstWhere('id', $selectedQuestionId) : null;

        $ungradedOnly = $request->boolean('ungraded_only');
        $blindMode = $request->boolean('blind');

        $answers = collect();
        $smartGroups = collect();
        $maxPoint = 0.0;

        if ($selectedQuestion && $bank) {
            $maxPoint = (int) $selectedQuestion->question_type === CbtQuestion::TYPE_ISIAN
                ? (($bank->isian_display ?: 0) > 0 ? round((float) $bank->isian_weight / $bank->isian_display, 2) : 0.0)
                : (($bank->esai_display ?: 0) > 0 ? round((float) $bank->esai_weight / $bank->esai_display, 2) : 0.0);

            $answers = CbtStudentQuestion::query()
                ->with(['student.user', 'student.schoolClass'])
                ->where('cbt_schedule_id', $schedule->id)
                ->where('cbt_question_id', $selectedQuestion->id)
                ->when($ungradedOnly, fn ($q) => $q->where('is_manual_graded', false))
                ->orderBy('id')
                ->get();

            if ((int) $selectedQuestion->question_type === CbtQuestion::TYPE_ISIAN) {
                $smartGroups = $answers
                    ->map(function (CbtStudentQuestion $sq): array {
                        $rawText = (string) ($sq->student_answer['text'] ?? $sq->student_answer['value'] ?? '');
                        $normalized = trim((string) preg_replace('/[^\p{L}\p{N}\s]+/u', '', mb_strtolower($rawText)));
                        $normalized = trim((string) preg_replace('/\s+/', ' ', $normalized));

                        return [
                            'id' => $sq->id,
                            'raw' => trim($rawText),
                            'norm' => $normalized,
                            'is_graded' => (bool) $sq->is_manual_graded,
                        ];
                    })
                    ->filter(fn (array $item): bool => $item['norm'] !== '')
                    ->groupBy('norm')
                    ->map(fn ($group, string $norm): array => [
                        'norm' => $norm,
                        'sample' => $group->first()['raw'],
                        'count' => $group->count(),
                        'ungraded_count' => $group->where('is_graded', false)->count(),
                        'sq_ids' => $group->pluck('id')->all(),
                    ])
                    ->sortByDesc('count')
                    ->values();
            }
        }

        $totalManualAll = CbtStudentQuestion::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->whereIn('question_type', [CbtQuestion::TYPE_ISIAN, CbtQuestion::TYPE_ESAI])
            ->count();
        $gradedManualAll = CbtStudentQuestion::query()
            ->where('cbt_schedule_id', $schedule->id)
            ->whereIn('question_type', [CbtQuestion::TYPE_ISIAN, CbtQuestion::TYPE_ESAI])
            ->where('is_manual_graded', true)
            ->count();

        $canWrite = $this->canMutateSchedule($request, $schedule) && ! $schedule->is_recapped;
        $lockContext = $this->buildLockBannerContext($request, $schedule);

        return view('cbt.koreksi.by-question', compact(
            'schedule',
            'manualQuestions',
            'selectedQuestion',
            'answers',
            'smartGroups',
            'maxPoint',
            'ungradedOnly',
            'blindMode',
            'totalManualAll',
            'gradedManualAll',
            'canWrite',
            'lockContext'
        ));
    }

    public function storeByQuestion(Request $request, CbtSchedule $schedule, ScoringService $scoringService): RedirectResponse
    {
        $this->authorizeScheduleWrite($request, $schedule);

        if ($schedule->is_recapped) {
            return back()->with('error', 'Jadwal ujian ini sudah dikunci/direkap dan koreksi tidak dapat diubah.');
        }

        $validated = $request->validate([
            'cbt_question_id' => ['required', 'integer'],
            'scores' => ['nullable', 'array'],
            'scores.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:500'],
            'group_sq_ids' => ['nullable', 'string'],
            'group_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $affectedStudentIds = collect();

        DB::transaction(function () use ($request, $schedule, $validated, &$affectedStudentIds): void {
            if (! empty($validated['group_sq_ids']) && $validated['group_score'] !== null) {
                $ids = array_values(array_filter(array_map('intval', explode(',', $validated['group_sq_ids']))));
                if (! empty($ids)) {
                    $groupRows = CbtStudentQuestion::query()
                        ->where('cbt_schedule_id', $schedule->id)
                        ->whereIn('id', $ids)
                        ->get();
                    foreach ($groupRows as $row) {
                        $row->update([
                            'corrected_score' => round((float) $validated['group_score'], 2),
                            'is_manual_graded' => true,
                        ]);
                        $affectedStudentIds->push((int) $row->student_id);
                    }
                }
            }

            if (! empty($validated['scores'])) {
                $rows = CbtStudentQuestion::query()
                    ->where('cbt_schedule_id', $schedule->id)
                    ->whereIn('id', array_keys($validated['scores']))
                    ->get()
                    ->keyBy('id');

                foreach ($validated['scores'] as $sqId => $rawScore) {
                    if ($rawScore === null || $rawScore === '') {
                        continue;
                    }
                    $sq = $rows->get((int) $sqId);
                    if (! $sq) {
                        continue;
                    }
                    $note = $validated['notes'][$sqId] ?? $sq->grader_note;
                    $sq->update([
                        'corrected_score' => round((float) $rawScore, 2),
                        'is_manual_graded' => true,
                        'grader_note' => $note !== null ? trim((string) $note) : null,
                    ]);
                    $affectedStudentIds->push((int) $sq->student_id);
                }
            }

            if ($affectedStudentIds->isNotEmpty() && $request->user()) {
                CbtGradeAudit::create([
                    'cbt_schedule_id' => $schedule->id,
                    'actor_id' => $request->user()->id,
                    'action' => 'manual_grade',
                    'summary' => 'Koreksi soal #'.$validated['cbt_question_id'].' untuk '.$affectedStudentIds->unique()->count().' siswa.',
                    'payload' => ['cbt_question_id' => (int) $validated['cbt_question_id'], 'student_count' => $affectedStudentIds->unique()->count()],
                ]);
            }
        });

        $uniqueIds = $affectedStudentIds->unique()->values();
        if ($uniqueIds->isNotEmpty()) {
            $students = Student::whereIn('id', $uniqueIds)->get();
            foreach ($students as $student) {
                $scoringService->calculateForStudent($schedule, $student);
            }
        }

        return redirect()
            ->route('cbt.manage.koreksi.by-question', [
                'schedule' => $schedule->id,
                'cbt_question_id' => $validated['cbt_question_id'],
                'ungraded_only' => $request->boolean('ungraded_only') ? 1 : 0,
                'blind' => $request->boolean('blind') ? 1 : 0,
            ])
            ->with('success', 'Skor koreksi per soal berhasil disimpan dan nilai '.$uniqueIds->count().' siswa telah dihitung ulang.');
    }
}
