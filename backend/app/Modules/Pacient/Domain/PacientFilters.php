<?php

namespace App\Modules\Pacient\Domain;

use App\Modules\Pacient\Enums\PacientTipo;
use App\Modules\Pacient\Models\Pacient;
use Illuminate\Database\Eloquent\Builder;

final readonly class PacientFilters
{
    public function __construct(
        public ?string $name = null,
        /** @var list<PacientTipo> */
        public array $tipos = [],
    ) {}

    /**
     * @param  Builder<Pacient>  $query
     * @return Builder<Pacient>
     */
    public function apply(Builder $query): Builder
    {
        if ($this->name !== null) {
            $query->whereLike('name', "%{$this->name}%");
        }

        if ($this->tipos !== []) {
            $query->whereIn(
                'tipo',
                array_map(
                    fn (PacientTipo $tipo): string => $tipo->value,
                    $this->tipos,
                ),
            );
        }

        return $query;
    }
}
