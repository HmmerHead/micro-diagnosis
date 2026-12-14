<?php

namespace App\Modules\Pacient\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePacientRequest extends FormRequest
{
    /**
     * Regras do payload usado ao atualizar parcialmente um paciente.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'age' => ['sometimes', 'required', 'integer', 'min:0', 'max:150'],
            'observation' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
