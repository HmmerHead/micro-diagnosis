<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Models\Pacient;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\TestDoctorSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class DoctorTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_has_a_user_and_multiple_optional_patients(): void
    {
        $doctor = Doctor::factory()->create();
        $patients = Pacient::factory()->count(2)->create(['doctor_id' => $doctor->id]);

        $this->assertTrue($doctor->user->doctor->is($doctor));
        $this->assertCount(2, $doctor->pacients);
        $this->assertTrue($patients[0]->doctor->is($doctor));

        $doctor->delete();
        $this->assertDatabaseHas('pacients', ['id' => $patients[0]->id, 'doctor_id' => null]);
    }

    public function test_test_seeder_creates_an_active_doctor_who_can_login(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->postJson('/api/v1/auth/login', [
            'email' => 'medico@example.com',
            'password' => 'senha-para-testes',
        ])->assertOk()->assertJsonPath('name', 'Médico de Teste');
    }

    public function test_test_seeder_refuses_to_run_outside_testing(): void
    {
        $this->app['env'] = 'production';

        try {
            $this->expectException(LogicException::class);
            $this->app->make(TestDoctorSeeder::class)->run();
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_database_seeder_does_not_create_test_account_outside_testing(): void
    {
        $this->app['env'] = 'production';

        try {
            $this->app->make(DatabaseSeeder::class)->run();
            $this->assertDatabaseMissing('users', ['email' => 'medico@example.com']);
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_local_database_seeder_creates_a_login_account_without_factories(): void
    {
        $this->app['env'] = 'local';

        try {
            $this->seed(DatabaseSeeder::class);

            $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'is_active' => false]);
            $this->assertDatabaseHas('doctors', [
                'user_id' => User::query()->where('email', 'test@example.com')->value('id'),
            ]);
            $this->assertDatabaseHas('users', ['email' => 'medico@example.com', 'is_active' => true]);
            $this->assertDatabaseHas('doctors', [
                'user_id' => User::query()->where('email', 'medico@example.com')->value('id'),
            ]);
            $this->app['env'] = 'testing';
            $this->postJson('/api/v1/auth/login', [
                'email' => 'medico@example.com',
                'password' => 'senha-para-testes',
            ])->assertOk();
        } finally {
            $this->app['env'] = 'testing';
        }
    }
}
