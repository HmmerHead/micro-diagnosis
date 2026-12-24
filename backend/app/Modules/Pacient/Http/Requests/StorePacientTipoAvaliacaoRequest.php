<?php

namespace App\Modules\Pacient\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePacientTipoAvaliacaoRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return PacientTipoAvaliacaoRules::rules();
    }
}
