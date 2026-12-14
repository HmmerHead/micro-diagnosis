<?php

namespace Tests\Feature;

use App\Modules\Pacient\Models\Pacient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PacientTest extends TestCase
{
    use RefreshDatabase;

    public function test_pacients_can_be_listed_and_a_pacient_can_be_retrieved(): void
    {
        $firstPacient = Pacient::factory()->create(['name' => 'Ana Souza']);
        Pacient::factory()->create(['name' => 'Bruno Lima']);

        $this->getJson('/api/v1/people')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $firstPacient->id)
            ->assertJsonPath('0.name', 'Ana Souza');

        $this->getJson("/api/v1/people/{$firstPacient->id}")
            ->assertOk()
            ->assertJsonPath('id', $firstPacient->id)
            ->assertJsonPath('name', 'Ana Souza');
    }

    public function test_a_pacient_can_be_created(): void
    {
        $this->postJson('/api/v1/people', [
            'name' => 'Carla Mendes',
            'age' => 27,
            'observation' => 'Primeiro atendimento.',
        ])
            ->assertCreated()
            ->assertJsonPath('name', 'Carla Mendes')
            ->assertJsonPath('age', 27)
            ->assertJsonPath('observation', 'Primeiro atendimento.');

        $this->assertDatabaseHas('people', [
            'name' => 'Carla Mendes',
            'age' => 27,
            'observation' => 'Primeiro atendimento.',
        ]);
    }

    public function test_pacient_creation_validates_required_and_bounded_fields(): void
    {
        $this->postJson('/api/v1/people', [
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

        $this->patchJson("/api/v1/people/{$pacient->id}", ['age' => 35])
            ->assertOk()
            ->assertJsonPath('name', 'Ana Souza')
            ->assertJsonPath('age', 35);

        $this->assertDatabaseHas('people', ['id' => $pacient->id, 'age' => 35]);
    }

    public function test_a_pacient_can_be_deleted(): void
    {
        $pacient = Pacient::factory()->create();

        $this->deleteJson("/api/v1/people/{$pacient->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('people', ['id' => $pacient->id]);
    }

    public function test_missing_pacients_return_not_found(): void
    {
        $this->getJson('/api/v1/people/999')
            ->assertNotFound();
    }
}
