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
            'code' => fake()->unique()->bothify('tipo-????'),
            'label' => fake()->words(2, true),
            'position' => fake()->unique()->numberBetween(10, 65535),
            'is_active' => true,
        ];
    }
}
