<?php

namespace App\Modules\Pacient\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePacientRequest extends FormRequest
{
    /**
     * Regras do payload usado ao cadastrar um paciente.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'age' => ['required', 'integer', 'min:0', 'max:150'],
            'observation' => ['nullable', 'string'],
            'avaliacao' => ['required', 'array'],
            ...PacientTipoAvaliacaoRules::rules('avaliacao'),
        ];
    }
}
