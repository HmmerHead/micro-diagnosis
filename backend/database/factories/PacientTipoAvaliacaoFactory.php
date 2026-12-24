<?php

namespace Database\Factories;

use App\Modules\Pacient\Models\Pacient;
use App\Modules\Pacient\Models\PacientTipoAvaliacao;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PacientTipoAvaliacao> */
class PacientTipoAvaliacaoFactory extends Factory
{
    protected $model = PacientTipoAvaliacao::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'pacient_id' => Pacient::factory(),
        ];
    }
}
