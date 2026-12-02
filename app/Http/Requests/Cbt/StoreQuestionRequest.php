<?php

namespace App\Http\Requests\Cbt;

use App\Models\Cbt\CbtQuestion;
use App\Models\Cbt\CbtQuestionBank;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $bank = $this->route('bank');

        return $bank instanceof CbtQuestionBank
            && ($this->user()?->can('update', $bank) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'timer_enabled' => $this->boolean('timer_enabled'),
            'is_displayed' => $this->boolean('is_displayed'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $type = (int) $this->input('question_type');
        $bank = $this->route('bank');
        $optionCount = $bank instanceof CbtQuestionBank ? max(2, min(5, (int) $bank->option_count)) : 5;
        $allowedOptions = array_map('chr', range(97, 96 + $optionCount));

        $rules = [
            'question_type' => ['required', 'integer', Rule::in(array_keys($this->typeLabels()))],
            'question_html' => ['required', 'string', 'max:5000000'],
            'difficulty' => ['required', 'integer', 'between:1,10'],
            'timer_enabled' => ['boolean'],
            'timer_minutes' => [
                'nullable',
                'integer',
                'between:0,600',
                Rule::requiredIf(fn () => $this->boolean('timer_enabled')),
            ],
            'is_displayed' => ['boolean'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => [
                'file',
                'mimes:mp3,wav,ogg,m4a,mp4,webm,png,jpg,jpeg,gif,webp,pdf',
                'max:10240',
            ],
            'existing_attachments' => ['nullable', 'array'],
            'existing_attachments.*' => ['string', 'max:255'],
        ];

        return array_merge($rules, match ($type) {
            CbtQuestion::TYPE_PG => [
                'options' => ['required', 'array'],
                'options.*' => ['required', 'string', 'max:1000000'],
                'answer_key' => ['required', 'array'],
                'answer_key.correct' => ['required', 'string', Rule::in(array_merge($allowedOptions, array_map('strtoupper', $allowedOptions)))],
            ],
            CbtQuestion::TYPE_PG_KOMPLEKS => [
                'options' => ['required', 'array', 'min:2', 'max:26'],
                'options.*' => ['required', 'string', 'max:1000000'],
                'answer_key' => ['required', 'array'],
                'answer_key.correct' => ['required', 'array', 'min:1'],
                'answer_key.correct.*' => ['string', 'distinct', Rule::in(array_map('chr', range(97, 122)))],
            ],
            CbtQuestion::TYPE_MENJODOHKAN => [
                'options' => ['required', 'array'],
                'options.model' => ['required', Rule::in(['1', '2'])],
                'options.type' => ['required', Rule::in(['1', '2'])],
                'options.rows' => ['required', 'array', 'min:2', 'max:26'],
                'options.rows.*.key' => ['required', 'string', 'max:20', 'distinct'],
                'options.rows.*.html' => ['required', 'string', 'max:500000'],
                'options.cols' => ['required', 'array', 'min:2', 'max:26'],
                'options.cols.*.key' => ['required', 'string', 'max:20', 'distinct'],
                'options.cols.*.html' => ['required', 'string', 'max:500000'],
                'answer_key' => ['required', 'array'],
                'answer_key.pairs' => ['required', 'array', 'min:1'],
                'answer_key.pairs.*' => ['array'],
                'answer_key.pairs.*.*' => ['string', 'max:20'],
            ],
            CbtQuestion::TYPE_ISIAN => [
                'options' => ['nullable'],
                'answer_key' => ['required', 'array'],
                'answer_key.exact' => ['required', 'string', 'max:1000'],
                'answer_key.case_sensitive' => ['boolean'],
                'answer_key.alternatives' => ['nullable'],
            ],
            CbtQuestion::TYPE_ESAI => [
                'options' => ['nullable'],
                'answer_key' => ['required', 'array'],
                'answer_key.rubric_html' => ['nullable', 'string', 'max:1000000'],
            ],
            default => [],
        });
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $type = (int) $this->input('question_type');

                if ($type !== CbtQuestion::TYPE_MENJODOHKAN || $validator->errors()->isNotEmpty()) {
                    return;
                }

                $type = (string) $this->input('options.type');
                $rows = collect((array) $this->input('options.rows', []))->pluck('key')->filter()->all();
                $cols = collect((array) $this->input('options.cols', []))->pluck('key')->filter()->all();
                $pairs = (array) $this->input('answer_key.pairs', []);

                foreach ($rows as $row) {
                    $selected = array_intersect((array) ($pairs[$row] ?? []), $cols);

                    if ($selected === []) {
                        $validator->errors()->add('answer_key.pairs', 'Setiap baris menjodohkan wajib memiliki pasangan jawaban.');

                        return;
                    }

                    if ($type === '2' && count($selected) !== 1) {
                        $validator->errors()->add('answer_key.pairs', 'Mode satu jawaban per baris hanya boleh memiliki satu pasangan.');

                        return;
                    }
                }

                if (array_diff(array_keys($pairs), $rows) !== []) {
                    $validator->errors()->add('answer_key.pairs', 'Terdapat pasangan jawaban untuk baris yang tidak dikenal.');
                }
            },
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function typeLabels(): array
    {
        return [
            CbtQuestion::TYPE_PG => 'Pilihan Ganda',
            CbtQuestion::TYPE_PG_KOMPLEKS => 'PG Kompleks',
            CbtQuestion::TYPE_MENJODOHKAN => 'Menjodohkan',
            CbtQuestion::TYPE_ISIAN => 'Isian Singkat',
            CbtQuestion::TYPE_ESAI => 'Esai / Uraian',
        ];
    }
}
