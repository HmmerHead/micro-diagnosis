<?php

namespace Database\Factories;

use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Models\PacientTipoAvaliacao;
use App\Modules\Pacient\Models\PacientTipoAvaliacaoRevisao;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PacientTipoAvaliacaoRevisao> */
class PacientTipoAvaliacaoRevisaoFactory extends Factory
{
    protected $model = PacientTipoAvaliacaoRevisao::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'avaliacao_id' => PacientTipoAvaliacao::factory(),
            'doctor_id' => Doctor::factory(),
            'revision' => 1,
            'evaluated_at' => fake()->dateTimeBetween('-1 year'),
            'observation' => fake()->optional()->sentence(),
            'correction_reason' => null,
        ];
    }
}
