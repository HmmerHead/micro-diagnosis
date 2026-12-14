<?php

namespace Database\Seeders;

use App\Modules\Person\Models\Person;
use Illuminate\Database\Seeder;

class PersonSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            [
                'name' => 'Ana Souza',
                'age' => 34,
                'observation' => 'Retorno agendado para o próximo mês.',
            ],
            [
                'name' => 'Bruno Lima',
                'age' => 52,
                'observation' => 'Relatou sensibilidade a medicamentos.',
            ],
            [
                'name' => 'Carla Mendes',
                'age' => 27,
                'observation' => null,
            ],
        ] as $person) {
            Person::query()->firstOrCreate(
                ['name' => $person['name'], 'age' => $person['age']],
                ['observation' => $person['observation']],
            );
        }
    }
}
