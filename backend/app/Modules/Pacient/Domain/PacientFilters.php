<?php

namespace App\Modules\Pacient\Domain;

use App\Modules\Pacient\Models\Pacient;
use App\Modules\Pacient\Models\PacientTipo;
use Illuminate\Database\Eloquent\Builder;

final readonly class PacientFilters
{
    public function __construct(
        public ?string $name = null,
        /** @var list<string> */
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
                'pacient_tipo_id',
                PacientTipo::query()
                    ->select('id')
                    ->whereIn('value', $this->tipos),
            );
        }

        return $query;
    }
}
