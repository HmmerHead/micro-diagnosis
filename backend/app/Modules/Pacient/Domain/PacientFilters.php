<?php

namespace App\Modules\Pacient\Domain;

use App\Modules\Pacient\Models\Pacient;
use Illuminate\Database\Eloquent\Builder;

final readonly class PacientFilters
{
    public function __construct(
        public ?string $name = null,
        /** @var array<string, list<string>> */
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

        foreach ($this->tipos as $tipoCode => $opcaoCodes) {
            $query->whereHas(
                'latestTipoAvaliacao.latestRevisao.opcoes',
                fn (Builder $opcoes): Builder => $opcoes
                    ->where('tipo_code', $tipoCode)
                    ->whereIn('opcao_code', $opcaoCodes),
            );
        }

        return $query;
    }
}
