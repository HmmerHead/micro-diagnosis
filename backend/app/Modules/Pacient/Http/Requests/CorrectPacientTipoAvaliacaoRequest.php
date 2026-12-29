<?php

namespace App\Modules\Pacient\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CorrectPacientTipoAvaliacaoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $reason = $this->input('correction_reason');

        if (is_string($reason)) {
            $this->merge(['correction_reason' => trim($reason)]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            ...PacientTipoAvaliacaoRules::rules(),
            'expected_revision' => ['required', 'integer', 'min:1'],
            'correction_reason' => ['required', 'string', 'min:1'],
        ];
    }
}
