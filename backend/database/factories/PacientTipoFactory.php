<?php

namespace Database\Factories;

use App\Modules\Pacient\Models\PacientTipo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PacientTipo>
 */
class PacientTipoFactory extends Factory
{
    protected $model = PacientTipo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'value' => fake()->unique()->bothify('tipo-????'),
            'label' => fake()->words(2, true),
            'weight' => fake()->unique()->numberBetween(10, 65535),
        ];
    }
}
