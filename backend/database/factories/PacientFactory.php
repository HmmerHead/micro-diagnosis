<?php

namespace Database\Factories;

use App\Modules\Pacient\Models\Pacient;
use App\Modules\Pacient\Models\PacientTipo;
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
            'pacient_tipo_id' => PacientTipo::query()
                ->inRandomOrder()
                ->firstOrFail()
                ->getKey(),
        ];
    }

    public function forTipo(string $value): static
    {
        $tipoId = PacientTipo::query()
            ->where('value', $value)
            ->firstOrFail()
            ->getKey();

        return $this->state(fn (): array => ['pacient_tipo_id' => $tipoId]);
    }
}
