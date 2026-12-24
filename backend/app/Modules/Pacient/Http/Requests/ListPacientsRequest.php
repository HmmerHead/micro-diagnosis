<?php

namespace App\Modules\Pacient\Http\Requests;

use App\Modules\Pacient\Domain\PacientFilters;
use App\Modules\Pacient\Models\PacientTipo;
use App\Modules\Pagination\Http\Requests\PaginationRequest;
use Illuminate\Validation\ValidationException;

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
            'tipos' => ['sometimes', 'array'],
            'tipos.*' => ['array'],
            'tipos.*.*' => ['string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->exists('tipos')) {
            return;
        }

        $tipos = $this->input('tipos');

        $this->merge([
            'tipos' => is_array($tipos)
                ? array_map(fn (mixed $opcoes): array => (array) $opcoes, $tipos)
                : [],
        ]);
    }

    public function filters(): PacientFilters
    {
        /** @var array{name?: string|null, tipos?: array<string, list<string>>} $values */
        $values = $this->validated();
        $name = isset($values['name']) ? trim($values['name']) : null;
        $tipos = $values['tipos'] ?? [];

        foreach ($tipos as $tipoCode => $optionCodes) {
            $tipo = PacientTipo::query()
                ->where('code', $tipoCode)
                ->where('is_active', true)
                ->with(['opcoes' => fn ($query) => $query->where('is_active', true)])
                ->first();

            if ($tipo === null) {
                throw ValidationException::withMessages([
                    "tipos.{$tipoCode}" => 'O tipo informado está inativo ou não existe.',
                ]);
            }

            $knownOptions = $tipo->opcoes->pluck('code')->all();

            if (array_diff($optionCodes, $knownOptions) !== []) {
                throw ValidationException::withMessages([
                    "tipos.{$tipoCode}" => 'Uma das opções informadas não pertence ao tipo ou está inativa.',
                ]);
            }
        }

        return new PacientFilters(
            name: $name === null || $name === '' ? null : $name,
            tipos: $tipos,
        );
    }
}
