<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use LogicException;

class TestDoctorSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('A conta de teste só pode ser criada nos ambientes local e de testes.');
        }

        $user = User::query()->updateOrCreate(
            ['email' => 'medico@example.com'],
            ['name' => 'Médico de Teste', 'password' => 'senha-para-testes', 'is_active' => true],
        );
        $user->doctor()->firstOrCreate();
    }
}
