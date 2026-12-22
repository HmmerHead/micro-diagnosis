<?php

namespace Database\Factories;

use App\Modules\Pacient\Enums\PacientTipo;
use App\Modules\Pacient\Models\Pacient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pacient>
 */
class PacientFactory extends Factory
{
    protected $model = Pacient::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'age' => fake()->numberBetween(0, 100),
            'observation' => fake()->optional()->sentence(),
            'tipo' => fake()->randomElement(PacientTipo::cases()),
        ];
    }
}
