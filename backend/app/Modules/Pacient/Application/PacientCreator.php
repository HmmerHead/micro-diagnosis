<?php

namespace App\Modules\Pacient\Application;

use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Models\Pacient;
use Illuminate\Support\Facades\DB;

final readonly class PacientCreator
{
    public function __construct(private PacientTipoAvaliacaoService $avaliacaoService) {}

    /**
     * @param  array{
     *     name: string,
     *     age: int,
     *     observation?: string|null,
     *     avaliacao: array{
     *         evaluated_at: string,
     *         observation?: string|null,
     *         tipos: list<array{tipo: string, opcao: string}>
     *     }
     * }  $attributes
     */
    public function create(Doctor $doctor, array $attributes): Pacient
    {
        $avaliacao = $attributes['avaliacao'];
        unset($attributes['avaliacao']);

        return DB::transaction(function () use ($doctor, $attributes, $avaliacao): Pacient {
            $pacient = $doctor->pacients()->create($attributes);
            $this->avaliacaoService->create($pacient, $doctor, $avaliacao);

            return $pacient->load('latestTipoAvaliacao.latestRevisao.opcoes');
        });
    }
}
