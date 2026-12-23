<?php

namespace App\Modules\Pagination\Http\Requests;

use App\Modules\Pagination\Domain\Pagination;
use Illuminate\Foundation\Http\FormRequest;

class PaginationRequest extends FormRequest
{
    /**
     * Regras dos parâmetros usados para paginar uma listagem.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:'.Pagination::MAX_PER_PAGE,
            ],
        ];
    }

    public function pagination(
        int $defaultPerPage = Pagination::DEFAULT_PER_PAGE,
    ): Pagination {
        /** @var array{page?: int, per_page?: int} $values */
        $values = $this->validated();

        return new Pagination(
            $values['page'] ?? Pagination::DEFAULT_PAGE,
            $values['per_page'] ?? $defaultPerPage,
        );
    }
}
