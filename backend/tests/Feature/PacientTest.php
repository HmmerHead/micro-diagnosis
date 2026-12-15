<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Models\Pacient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PacientTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->has(Doctor::factory())->create());
    }

    public function test_pacients_can_be_listed_and_a_pacient_can_be_retrieved(): void
    {
        $firstPacient = Pacient::factory()->create(['name' => 'Ana Souza']);
        Pacient::factory()->create(['name' => 'Bruno Lima']);

        $this->getJson('/api/v1/pacients')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $firstPacient->id)
            ->assertJsonPath('0.name', 'Ana Souza');

        $this->getJson("/api/v1/pacients/{$firstPacient->id}")
            ->assertOk()
            ->assertJsonPath('id', $firstPacient->id)
            ->assertJsonPath('name', 'Ana Souza');
    }

    public function test_a_pacient_can_be_created(): void
    {
        $doctor = Doctor::factory()->create();
        $this->postJson('/api/v1/pacients', [
            'name' => 'Carla Mendes',
            'age' => 27,
            'observation' => 'Primeiro atendimento.',
            'doctor_id' => $doctor->id,
        ])
            ->assertCreated()
            ->assertJsonPath('name', 'Carla Mendes')
            ->assertJsonPath('age', 27)
            ->assertJsonPath('observation', 'Primeiro atendimento.');

        $this->assertDatabaseHas('pacients', [
            'name' => 'Carla Mendes',
            'age' => 27,
            'observation' => 'Primeiro atendimento.',
            'doctor_id' => null,
        ]);
    }

    public function test_pacient_creation_validates_required_and_bounded_fields(): void
    {
        $this->postJson('/api/v1/pacients', [
            'name' => '',
            'age' => 151,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'age']);
    }

    public function test_a_pacient_can_be_updated_partially(): void
    {
        $pacient = Pacient::factory()->create([
            'name' => 'Ana Souza',
            'age' => 34,
            'observation' => null,
        ]);

        $this->patchJson("/api/v1/pacients/{$pacient->id}", ['age' => 35])
            ->assertOk()
            ->assertJsonPath('name', 'Ana Souza')
            ->assertJsonPath('age', 35);

        $this->assertDatabaseHas('pacients', ['id' => $pacient->id, 'age' => 35]);
    }

    public function test_a_pacient_can_be_deleted(): void
    {
        $pacient = Pacient::factory()->create();

        $this->deleteJson("/api/v1/pacients/{$pacient->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('pacients', ['id' => $pacient->id]);
    }

    public function test_missing_pacients_return_not_found(): void
    {
        $this->getJson('/api/v1/pacients/999')
            ->assertNotFound();
    }
}
