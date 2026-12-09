<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Cbt\Concerns\ResolvesCbtScheduleScope;
use App\Http\Controllers\Controller;
use App\Models\Cbt\CbtGradeAudit;
use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtSchedule;
use App\Models\Cbt\CbtStudentQuestion;
use App\Services\Cbt\ExcelExportService;
use App\Services\Cbt\ItemAnalysisService;
use App\Services\Cbt\ScoringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalisisSoalController extends Controller
{
    use ResolvesCbtScheduleScope;

    public function index(Request $request, ItemAnalysisService $itemAnalysisService): View
    {
        $schedules = $this->accessibleSchedulesQuery($request)
            ->orderByDesc('start_date')
            ->get();

        $selectedScheduleId = $request->filled('cbt_schedule_id')
            ? $request->integer('cbt_schedule_id')
            : $schedules->first()?->id;

        $selectedSchedule = $selectedScheduleId
            ? $schedules->firstWhere('id', $selectedScheduleId)
            : null;

        $analysis = null;
        $canWrite = false;
        if ($selectedSchedule) {
            $this->authorizeScheduleRead($request, $selectedSchedule);
            $analysis = $itemAnalysisService->analyzeSchedule($selectedSchedule);
            $canWrite = $this->canMutateSchedule($request, $selectedSchedule);
        }

        $lockContext = $this->buildLockBannerContext($request, $selectedSchedule);

        return view('cbt.analisis.index', compact(
            'schedules',
            'selectedSchedule',
            'analysis',
            'canWrite',
            'lockContext'
        ));
    }

    public function export(Request $request, CbtSchedule $schedule, ExcelExportService $excelExportService): StreamedResponse
    {
        $this->authorizeScheduleRead($request, $schedule);

        return $excelExportService->exportItemAnalysis($schedule);
    }

    public function flagQuestion(Request $request, CbtSchedule $schedule, CbtQuestion $question): RedirectResponse
    {
        $this->authorizeScheduleWrite($request, $schedule);

        if ((int) $question->cbt_question_bank_id !== (int) $schedule->cbt_question_bank_id) {
            abort(404);
        }

        $validated = $request->validate([
            'needs_revision' => ['required', 'boolean'],
            'revision_note' => ['nullable', 'string', 'max:500'],
        ]);

        $question->update([
            'needs_revision' => (bool) $validated['needs_revision'],
            'revision_note' => $validated['needs_revision'] ? ($validated['revision_note'] ?? null) : null,
        ]);

        return redirect()
            ->route('cbt.manage.analisis.index', ['cbt_schedule_id' => $schedule->id])
            ->with('success', "Status revisi soal #{$question->question_number} berhasil diperbarui.");
    }

    public function regradeQuestion(
        Request $request,
        CbtSchedule $schedule,
        CbtQuestion $question,
        ScoringService $scoringService
    ): RedirectResponse {
        $this->authorizeScheduleWrite($request, $schedule);

        if ((int) $question->cbt_question_bank_id !== (int) $schedule->cbt_question_bank_id) {
            abort(404);
        }

        if ($schedule->is_recapped) {
            return back()->with('error', 'Jadwal ujian ini sudah dikunci/direkap dan tidak dapat di-regrade.');
        }

        $validated = $request->validate([
            'action' => ['required', 'in:bonus_all,change_key'],
            'new_key' => ['required_if:action,change_key', 'nullable', 'in:A,B,C,D,E,a,b,c,d,e'],
        ]);

        $action = $validated['action'];

        DB::transaction(function () use ($request, $schedule, $question, $action, $validated): void {
            $studentQuestions = CbtStudentQuestion::query()
                ->where('cbt_schedule_id', $schedule->id)
                ->where('cbt_question_id', $question->id)
                ->get();

            if ($action === 'bonus_all') {
                foreach ($studentQuestions as $sq) {
                    $sq->update([
                        'is_manual_graded' => true,
                        'corrected_score' => (float) $sq->max_point,
                        'grader_note' => 'Bonus massal via Analisis Butir Soal',
                    ]);
                }

                $summary = "Bonus semua benar untuk soal #{$question->question_number} ({$studentQuestions->count()} peserta).";
            } else {
                $newKeyLower = strtolower((string) $validated['new_key']);
                $newKeyUpper = strtoupper($newKeyLower);

                $question->update([
                    'answer_key' => ['correct' => $newKeyLower],
                ]);

                foreach ($studentQuestions as $sq) {
                    $aliases = is_array($sq->option_aliases) ? $sq->option_aliases : [];
                    $newAlias = $newKeyUpper;
                    foreach ($aliases as $displayKey => $origKey) {
                        if (strtolower((string) $origKey) === $newKeyLower) {
                            $newAlias = strtoupper((string) $displayKey);
                            break;
                        }
                    }

                    $sq->update([
                        'answer_key' => ['correct' => $newKeyLower],
                        'answer_alias' => $newAlias,
                        'is_manual_graded' => false,
                        'corrected_score' => null,
                    ]);
                }

                $summary = "Kunci soal #{$question->question_number} diubah ke {$newKeyUpper} & hitung ulang ({$studentQuestions->count()} peserta).";
            }

            if ($request->user()) {
                CbtGradeAudit::create([
                    'cbt_schedule_id' => $schedule->id,
                    'actor_id' => $request->user()->id,
                    'action' => 'regrade_item',
                    'summary' => $summary,
                    'payload' => ['cbt_question_id' => $question->id, 'regrade_action' => $action],
                ]);
            }
        });

        $scoringService->recalculateSchedule($schedule);

        return redirect()
            ->route('cbt.manage.analisis.index', ['cbt_schedule_id' => $schedule->id])
            ->with('success', "Re-grade soal #{$question->question_number} berhasil diterapkan dan nilai seluruh peserta telah dihitung ulang.");
    }
}
