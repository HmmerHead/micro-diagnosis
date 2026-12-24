<?php

namespace App\Modules\Pacient\Application;

use App\Modules\Pacient\Models\PacientTipoAvaliacao;
use App\Modules\Pacient\Models\PacientTipoAvaliacaoRevisao;
use App\Modules\Pacient\Models\PacientTipoAvaliacaoRevisaoOpcao;

final readonly class PacientTipoAvaliacaoPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function summary(PacientTipoAvaliacao $avaliacao): array
    {
        $avaliacao->loadMissing('latestRevisao.opcoes');
        $revision = $avaliacao->latestRevisao;

        if ($revision === null) {
            return [
                'id' => $avaliacao->id,
                'created_at' => $avaliacao->created_at?->toISOString(),
                'revisao_atual' => null,
            ];
        }

        return [
            'id' => $avaliacao->id,
            'created_at' => $avaliacao->created_at?->toISOString(),
            'revisao_atual' => $this->revision($revision),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(PacientTipoAvaliacao $avaliacao): array
    {
        $avaliacao->loadMissing(['latestRevisao.opcoes', 'revisoes.opcoes']);
        $response = $this->summary($avaliacao);
        $response['revisoes'] = $avaliacao->revisoes
            ->sortByDesc('revision')
            ->map(fn (PacientTipoAvaliacaoRevisao $revision): array => $this->revision($revision))
            ->values();

        return $response;
    }

    /**
     * @return array{
     *     id: int,
     *     revision: int,
     *     evaluated_at: string,
     *     observation: string|null,
     *     correction_reason: string|null,
     *     is_correction: bool,
     *     created_at: string|null,
     *     tipos: list<array{
     *         tipo: array{code: string, label: string},
     *         opcao: array{code: string, label: string}
     *     }>
     * }
     */
    private function revision(PacientTipoAvaliacaoRevisao $revision): array
    {
        $revision->loadMissing('opcoes');

        return [
            'id' => (int) $revision->id,
            'revision' => $revision->revision,
            'evaluated_at' => $revision->evaluated_at->toDateString(),
            'observation' => $revision->observation,
            'correction_reason' => $revision->correction_reason,
            'is_correction' => $revision->revision > 1,
            'created_at' => $revision->created_at?->toISOString(),
            'tipos' => $revision->opcoes
                ->sortBy('id')
                ->map(fn (PacientTipoAvaliacaoRevisaoOpcao $opcao): array => [
                    'tipo' => [
                        'code' => $opcao->tipo_code,
                        'label' => $opcao->tipo_label,
                    ],
                    'opcao' => [
                        'code' => $opcao->opcao_code,
                        'label' => $opcao->opcao_label,
                    ],
                ])
                ->values()
                ->all(),
        ];
    }
}
