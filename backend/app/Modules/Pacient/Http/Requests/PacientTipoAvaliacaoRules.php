<?php

namespace App\Modules\Pacient\Http\Requests;

use Illuminate\Validation\Rule;

final class PacientTipoAvaliacaoRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(string $prefix = ''): array
    {
        $prefix = $prefix === '' ? '' : "{$prefix}.";

        return [
            "{$prefix}evaluated_at" => ['required', 'date_format:Y-m-d'],
            "{$prefix}observation" => ['nullable', 'string'],
            "{$prefix}tipos" => ['required', 'array', 'min:1'],
            "{$prefix}tipos.*.tipo" => [
                'required',
                'string',
                'distinct:strict',
                Rule::exists('pacient_tipos', 'code')->where('is_active', true),
            ],
            "{$prefix}tipos.*.opcao" => [
                'required',
                'string',
                Rule::exists('pacient_tipo_opcoes', 'code')->where('is_active', true),
            ],
        ];
    }
}
