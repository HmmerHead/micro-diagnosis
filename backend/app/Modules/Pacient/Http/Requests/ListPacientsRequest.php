<?php

namespace App\Modules\Pacient\Http\Requests;

use App\Modules\Pacient\Http\Requests\Concerns\ValidatesPacientFilters;
use App\Modules\Pagination\Http\Requests\PaginationRequest;

class ListPacientsRequest extends PaginationRequest
{
    use ValidatesPacientFilters;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            ...$this->pacientFilterRules(),
        ];
    }
}
