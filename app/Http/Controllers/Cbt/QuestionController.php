<?php

namespace App\Http\Controllers\Cbt;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cbt\StoreQuestionRequest;
use App\Http\Requests\Cbt\UpdateQuestionRequest;
use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtQuestionBank;
use App\Services\Cbt\QuestionBankService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class QuestionController extends Controller
{
    public function __construct(
        private readonly QuestionBankService $service,
    ) {}

    public function store(StoreQuestionRequest $request, CbtQuestionBank $bank): RedirectResponse
    {
        $question = $this->service->storeQuestion($bank, $request->validated());

        return redirect()
            ->route('cbt.manage.bank-soal.show', $bank)
            ->with('success', "Soal nomor {$question->question_number} berhasil disimpan.");
    }

    public function update(UpdateQuestionRequest $request, CbtQuestionBank $bank, CbtQuestion $question): RedirectResponse
    {
        abort_unless((int) $question->cbt_question_bank_id === (int) $bank->id, 404);

        $this->service->updateQuestion($question, $request->validated());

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
}
