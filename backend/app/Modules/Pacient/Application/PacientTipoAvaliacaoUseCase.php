<?php

namespace App\Modules\Pacient\Application;

use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Models\Pacient;
use App\Modules\Pacient\Models\PacientTipoAvaliacao;

final readonly class PacientTipoAvaliacaoUseCase
{
    public function __construct(
        private PacientTipoAvaliacaoService $service,
        private PacientTipoAvaliacaoPresenter $presenter,
    ) {}

    /**
     * @param  array{
     *     evaluated_at: string,
     *     observation?: string|null,
     *     tipos: list<array{tipo: string, opcao: string}>
     * }  $attributes
     * @return array<string, mixed>
     */
    public function create(Pacient $pacient, Doctor $doctor, array $attributes): array
    {
        return $this->presenter->detail($this->service->create($pacient, $doctor, $attributes));
    }

    /**
     * @param  array{
     *     evaluated_at: string,
     *     observation?: string|null,
     *     expected_revision: int,
     *     correction_reason: string,
     *     tipos: list<array{tipo: string, opcao: string}>
     * }  $attributes
     * @return array<string, mixed>
     */
    public function correct(
        PacientTipoAvaliacao $avaliacao,
        Doctor $doctor,
        array $attributes,
    ): array {
        return $this->presenter->detail($this->service->correct($avaliacao, $doctor, $attributes));
    }

    /** @return array<string, mixed> */
    public function summary(PacientTipoAvaliacao $avaliacao): array
    {
        return $this->presenter->summary($avaliacao);
    }

    /** @return array<string, mixed> */
    public function detail(PacientTipoAvaliacao $avaliacao): array
    {
        return $this->presenter->detail($avaliacao);
    }
}
