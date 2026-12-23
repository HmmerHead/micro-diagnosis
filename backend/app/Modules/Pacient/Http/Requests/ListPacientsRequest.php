<?php

namespace App\Modules\Pacient\Http\Requests;

use App\Modules\Pacient\Domain\PacientFilters;
use App\Modules\Pacient\Enums\PacientTipo;
use App\Modules\Pagination\Http\Requests\PaginationRequest;
use Illuminate\Validation\Rule;

class ListPacientsRequest extends PaginationRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'tipo' => ['sometimes', 'array'],
            'tipo.*' => [Rule::enum(PacientTipo::class)],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->exists('tipo')) {
            return;
        }

        $tipos = $this->input('tipo');

        $this->merge([
            'tipo' => $tipos === null || $tipos === ''
                ? []
                : (array) $tipos,
        ]);
    }

    public function filters(): PacientFilters
    {
        /** @var array{name?: string|null, tipo?: list<string>} $values */
        $values = $this->validated();

        $name = isset($values['name']) ? trim($values['name']) : null;

        return new PacientFilters(
            name: $name === null || $name === '' ? null : $name,
            tipos: array_map(
                fn (string $tipo): PacientTipo => PacientTipo::from($tipo),
                $values['tipo'] ?? [],
            ),
        );
    }
}
