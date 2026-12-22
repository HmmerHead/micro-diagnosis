<?php

namespace Database\Seeders;

use App\Modules\Pacient\Models\Pacient;
use Illuminate\Database\Seeder;

class PacientSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            [
                'name' => 'Ana Souza',
                'age' => 34,
                'observation' => 'Retorno agendado para o próximo mês.',
                'tipo' => 'dois',
            ],
            [
                'name' => 'Bruno Lima',
                'age' => 52,
                'observation' => 'Relatou sensibilidade a medicamentos.',
                'tipo' => 'quatro',
            ],
            [
                'name' => 'Carla Mendes',
                'age' => 27,
                'observation' => null,
                'tipo' => 'um',
            ],
        ] as $pacient) {
            Pacient::query()->firstOrCreate(
                ['name' => $pacient['name'], 'age' => $pacient['age']],
                ['observation' => $pacient['observation'], 'tipo' => $pacient['tipo']],
            );
        }
    }
}
