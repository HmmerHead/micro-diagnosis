<?php

namespace Database\Factories;

use App\Modules\Pacient\Models\PacientTipo;
use App\Modules\Pacient\Models\PacientTipoOpcao;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PacientTipoOpcao> */
class PacientTipoOpcaoFactory extends Factory
{
    protected $model = PacientTipoOpcao::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'pacient_tipo_id' => PacientTipo::factory(),
            'code' => fake()->unique()->bothify('opcao-????'),
            'label' => fake()->word(),
            'position' => fake()->numberBetween(1, 100),
            'is_active' => true,
        ];
    }
}
