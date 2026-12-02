<?php

namespace App\Http\Requests\Cbt;

class UpdateBankSoalRequest extends StoreBankSoalRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('bank')) ?? false;
    }
}
