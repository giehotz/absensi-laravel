<?php

namespace App\Http\Requests\Cbt;

use App\Models\Cbt\CbtQuestionBank;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ImportPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $bank = $this->route('bank');

        return $bank instanceof CbtQuestionBank
            && ($this->user()?->can('update', $bank) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['nullable', 'file', 'mimes:xlsx', 'max:10240'],
            'document_html' => ['nullable', 'string', 'max:5000000'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! $this->hasFile('file') && trim((string) $this->input('document_html')) === '') {
                    $validator->errors()->add('file', 'Pilih berkas Excel atau dokumen Word yang akan diimpor.');
                }
            },
        ];
    }
}
