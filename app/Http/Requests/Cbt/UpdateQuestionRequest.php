<?php

namespace App\Http\Requests\Cbt;

use App\Models\Cbt\CbtQuestion;

class UpdateQuestionRequest extends StoreQuestionRequest
{
    protected function prepareForValidation(): void
    {
        $question = $this->route('question');

        if ($question instanceof CbtQuestion) {
            $this->merge([
                'question_type' => $question->question_type,
                'timer_enabled' => $this->boolean('timer_enabled'),
                'is_displayed' => $this->boolean('is_displayed'),
                'existing_attachments' => $this->has('existing_attachments')
                    ? (array) $this->input('existing_attachments', [])
                    : [],
            ]);
        }
    }
}
