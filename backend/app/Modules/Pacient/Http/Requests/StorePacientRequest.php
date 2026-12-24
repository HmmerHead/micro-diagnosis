<?php

namespace App\Modules\Pacient\Http\Requests;

use App\Modules\Pacient\Models\PacientTipo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'tipo' => ['required', 'string', Rule::exists(PacientTipo::class, 'value')],
        ];
    }
}
