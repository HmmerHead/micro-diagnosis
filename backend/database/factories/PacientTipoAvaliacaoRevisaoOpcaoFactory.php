<?php

namespace Database\Factories;

use App\Modules\Pacient\Models\PacientTipo;
use App\Modules\Pacient\Models\PacientTipoAvaliacaoRevisao;
use App\Modules\Pacient\Models\PacientTipoAvaliacaoRevisaoOpcao;
use App\Modules\Pacient\Models\PacientTipoOpcao;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PacientTipoAvaliacaoRevisaoOpcao> */
class PacientTipoAvaliacaoRevisaoOpcaoFactory extends Factory
{
    protected $model = PacientTipoAvaliacaoRevisaoOpcao::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $tipo = PacientTipo::factory()->create();
        $opcao = PacientTipoOpcao::factory()->for($tipo, 'tipo')->create();

        return [
            'revisao_id' => PacientTipoAvaliacaoRevisao::factory(),
            'pacient_tipo_id' => $tipo->id,
            'pacient_tipo_opcao_id' => $opcao->id,
            'tipo_code' => $tipo->code,
            'tipo_label' => $tipo->label,
            'opcao_code' => $opcao->code,
            'opcao_label' => $opcao->label,
        ];
    }
}
