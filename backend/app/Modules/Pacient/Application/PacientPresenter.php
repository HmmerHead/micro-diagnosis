<?php

namespace App\Modules\Pacient\Application;

use App\Modules\Pacient\Models\Pacient;

final readonly class PacientPresenter
{
    public function __construct(private PacientTipoAvaliacaoPresenter $avaliacaoPresenter) {}

    /** @return array<string, mixed> */
    public function present(Pacient $pacient): array
    {
        $pacient->loadMissing('latestTipoAvaliacao.latestRevisao.opcoes');
        $avaliacao = $pacient->latestTipoAvaliacao;

        return [
            'id' => $pacient->id,
            'name' => $pacient->name,
            'age' => $pacient->age,
            'observation' => $pacient->observation,
            'tipo_avaliacao_atual' => $avaliacao === null
                ? null
                : $this->avaliacaoPresenter->summary($avaliacao),
            'created_at' => $pacient->created_at?->toISOString(),
            'updated_at' => $pacient->updated_at?->toISOString(),
        ];
    }
}
