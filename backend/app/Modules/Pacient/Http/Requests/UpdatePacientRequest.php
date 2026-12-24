<?php

namespace App\Modules\Pacient\Http\Requests;

use App\Modules\Pacient\Models\PacientTipo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePacientRequest extends FormRequest
{
    /**
     * Regras do payload usado ao atualizar parcialmente um paciente.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'age' => ['sometimes', 'required', 'integer', 'min:0', 'max:150'],
            'observation' => ['sometimes', 'nullable', 'string'],
            'tipo' => ['sometimes', 'required', 'string', Rule::exists(PacientTipo::class, 'value')],
        ];
    }
}
