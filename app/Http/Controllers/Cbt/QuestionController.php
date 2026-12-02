<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cbt\StoreQuestionRequest;
use App\Http\Requests\Cbt\UpdateQuestionRequest;
use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtQuestionBank;
use App\Services\Cbt\QuestionBankService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function __construct(
        private readonly QuestionBankService $service,
    ) {}

    public function create(Request $request, CbtQuestionBank $bank): View
    {
        Gate::authorize('update', $bank);

        $rawType = $request->integer('type', CbtQuestion::TYPE_PG);
        $activeType = array_key_exists($rawType, $this->typeMeta()) ? $rawType : CbtQuestion::TYPE_PG;

        $existingQuestions = CbtQuestion::query()
            ->where('cbt_question_bank_id', $bank->id)
            ->where('question_type', $activeType)
            ->orderBy('question_number')
            ->get(['id', 'question_type', 'question_number', 'answer_key', 'is_displayed']);

        $nextNumber = ((int) $existingQuestions->max('question_number')) + 1;

        return view('cbt.bank-soal.questions.editor', [
            'bank' => $bank->load(['subject', 'ujianJenis', 'academicYear']),
            'question' => null,
            'activeType' => $activeType,
            'existingQuestions' => $existingQuestions,
            'nextNumber' => $nextNumber,
            'typeMeta' => $this->typeMeta(),
        ]);
    }

    public function edit(CbtQuestionBank $bank, CbtQuestion $question): View
    {
        Gate::authorize('update', $bank);
        abort_unless((int) $question->cbt_question_bank_id === (int) $bank->id, 404);

        $activeType = (int) $question->question_type;
        $existingQuestions = CbtQuestion::query()
            ->where('cbt_question_bank_id', $bank->id)
            ->where('question_type', $activeType)
            ->orderBy('question_number')
            ->get(['id', 'question_type', 'question_number', 'answer_key', 'is_displayed']);

        $nextNumber = ((int) $existingQuestions->max('question_number')) + 1;

        return view('cbt.bank-soal.questions.editor', [
            'bank' => $bank->load(['subject', 'ujianJenis', 'academicYear']),
            'question' => $question,
            'activeType' => $activeType,
            'existingQuestions' => $existingQuestions,
            'nextNumber' => $nextNumber,
            'typeMeta' => $this->typeMeta(),
        ]);
    }

    public function store(StoreQuestionRequest $request, CbtQuestionBank $bank): RedirectResponse
    {
        $question = $this->service->storeQuestion($bank, $request->validated());

        if ($request->input('save_action') === 'save_and_next') {
            return redirect()
                ->route('cbt.manage.bank-soal.questions.create', [$bank, 'type' => $question->question_type])
                ->with('success', "Soal nomor {$question->question_number} berhasil disimpan. Silakan lanjutkan soal berikutnya.");
        }

        return redirect()
            ->route('cbt.manage.bank-soal.show', $bank)
            ->with('success', "Soal nomor {$question->question_number} berhasil disimpan.");
    }

    public function update(UpdateQuestionRequest $request, CbtQuestionBank $bank, CbtQuestion $question): RedirectResponse
    {
        abort_unless((int) $question->cbt_question_bank_id === (int) $bank->id, 404);

        $data = $request->validated();
        if ($request->boolean('existing_attachments_present') && ! $request->has('existing_attachments')) {
            $data['existing_attachments'] = [];
        }

        $this->service->updateQuestion($question, $data);

        if ($request->input('save_action') === 'save_and_next') {
            return redirect()
                ->route('cbt.manage.bank-soal.questions.create', [$bank, 'type' => $question->question_type])
                ->with('success', "Soal nomor {$question->question_number} berhasil diperbarui. Silakan tambah soal berikutnya.");
        }

        return redirect()
            ->route('cbt.manage.bank-soal.show', $bank)
            ->with('success', "Soal nomor {$question->question_number} berhasil diperbarui.");
    }

    public function destroy(CbtQuestionBank $bank, CbtQuestion $question): RedirectResponse
    {
        Gate::authorize('update', $bank);
        abort_unless((int) $question->cbt_question_bank_id === (int) $bank->id, 404);

        $number = $question->question_number;
        $this->service->deleteQuestion($question);

        return redirect()
            ->route('cbt.manage.bank-soal.show', $bank)
            ->with('success', "Soal nomor {$number} berhasil dihapus.");
    }

    /**
     * @return array<int, array{label: string, short: string, quota_field: string, color: string}>
     */
    private function typeMeta(): array
    {
        return [
            CbtQuestion::TYPE_PG => ['label' => 'Pilihan Ganda', 'short' => 'PG', 'quota_field' => 'pg_display', 'color' => 'bg-[#D0EBFF] text-blue-950'],
            CbtQuestion::TYPE_PG_KOMPLEKS => ['label' => 'PG Kompleks', 'short' => 'KPLS', 'quota_field' => 'kompleks_display', 'color' => 'bg-[#FFF3BF] text-amber-950'],
            CbtQuestion::TYPE_MENJODOHKAN => ['label' => 'Menjodohkan', 'short' => 'JDK', 'quota_field' => 'jodohkan_display', 'color' => 'bg-[#FFE3E3] text-rose-950'],
            CbtQuestion::TYPE_ISIAN => ['label' => 'Isian Singkat', 'short' => 'ISN', 'quota_field' => 'isian_display', 'color' => 'bg-[#D3F9D8] text-emerald-950'],
            CbtQuestion::TYPE_ESAI => ['label' => 'Esai / Uraian', 'short' => 'ESAI', 'quota_field' => 'esai_display', 'color' => 'bg-[#F3D9FA] text-purple-950'],
        ];
    }
}
