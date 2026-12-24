<?php

namespace Database\Seeders;

use App\Modules\Pacient\Models\PacientTipo;
use Illuminate\Database\Seeder;

class PacientTipoSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->tipos() as $tipo) {
            PacientTipo::query()->updateOrCreate(
                ['value' => $tipo['value']],
                [
                    'label' => $tipo['label'],
                    'weight' => $tipo['weight'],
                ],
            );
        }
    }

    /**
     * @return list<array{value: string, label: string, weight: int}>
     */
    private function tipos(): array
    {
        return [
            ['value' => 'um', 'label' => 'Um', 'weight' => 1],
            ['value' => 'dois', 'label' => 'Dois', 'weight' => 2],
            ['value' => 'tres', 'label' => 'Três', 'weight' => 3],
            ['value' => 'quatro', 'label' => 'Quatro', 'weight' => 4],
        ];
    }
}
