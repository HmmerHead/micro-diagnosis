<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Pacient\Models\PacientTipo;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PacientSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class PacientSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_creates_fifty_pacients_with_tipos_and_initial_avaliacoes(): void
    {
        $this->seed(DatabaseSeeder::class);

        $doctor = User::query()->where('email', 'medico@example.com')->firstOrFail()->doctor;
        $pacients = $doctor->pacients()->get();

        $this->assertCount(50, $pacients);
        $this->assertDatabaseCount('pacient_tipos', 3);
        $this->assertDatabaseCount('pacient_tipo_opcoes', 8);
        $this->assertDatabaseCount('pacient_tipo_avaliacoes', 50);
        $this->assertDatabaseCount('pacient_tipo_revisoes', 50);
        $this->assertDatabaseCount('pacient_tipo_revisao_opcoes', 150);
        $this->assertEquals(
            ['tipo_a', 'tipo_b', 'tipo_c'],
            PacientTipo::query()->orderBy('position')->pluck('code')->all(),
        );
        $this->assertEquals(
            ['Flora', 'Candidiase', 'Célula'],
            PacientTipo::query()->orderBy('position')->pluck('label')->all(),
        );
        $this->assertEquals(
            ['superficial', 'intermediaria', 'profunda'],
            PacientTipo::query()
                ->where('code', 'tipo_c')
                ->firstOrFail()
                ->opcoes()
                ->where('is_active', true)
                ->orderBy('position')
                ->pluck('code')
                ->all(),
        );
    }

    public function test_seed_can_be_repeated_without_creating_duplicate_pacients(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $doctor = User::query()->where('email', 'medico@example.com')->firstOrFail()->doctor;

        $this->assertDatabaseCount('pacients', 50);
        $this->assertDatabaseCount('pacient_tipos', 3);
        $this->assertDatabaseCount('pacient_tipo_opcoes', 8);
        $this->assertDatabaseCount('pacient_tipo_avaliacoes', 50);
        $this->assertDatabaseCount('pacient_tipo_revisoes', 50);
        $this->assertCount(50, $doctor->pacients);
    }

    public function test_patient_seeder_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        try {
            $this->expectException(LogicException::class);
            $this->app->make(PacientSeeder::class)->run();
        } finally {
            $this->app['env'] = 'testing';
        }
    }
}
