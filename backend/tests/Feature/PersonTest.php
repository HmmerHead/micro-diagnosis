<?php

namespace Tests\Feature;

use App\Modules\Person\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonTest extends TestCase
{
    use RefreshDatabase;

    public function test_people_can_be_listed_and_a_person_can_be_retrieved(): void
    {
        $firstPerson = Person::factory()->create(['name' => 'Ana Souza']);
        Person::factory()->create(['name' => 'Bruno Lima']);

        $this->getJson('/api/v1/people')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.id', $firstPerson->id)
            ->assertJsonPath('0.name', 'Ana Souza');

        $this->getJson("/api/v1/people/{$firstPerson->id}")
            ->assertOk()
            ->assertJsonPath('id', $firstPerson->id)
            ->assertJsonPath('name', 'Ana Souza');
    }

    public function test_a_person_can_be_created(): void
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

    public function test_person_creation_validates_required_and_bounded_fields(): void
    {
        $this->postJson('/api/v1/people', [
            'name' => '',
            'age' => 151,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'age']);
    }

    public function test_a_person_can_be_updated_partially(): void
    {
        $person = Person::factory()->create([
            'name' => 'Ana Souza',
            'age' => 34,
            'observation' => null,
        ]);

        $this->patchJson("/api/v1/people/{$person->id}", ['age' => 35])
            ->assertOk()
            ->assertJsonPath('name', 'Ana Souza')
            ->assertJsonPath('age', 35);

        $this->assertDatabaseHas('people', ['id' => $person->id, 'age' => 35]);
    }

    public function test_a_person_can_be_deleted(): void
    {
        $person = Person::factory()->create();

        $this->deleteJson("/api/v1/people/{$person->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('people', ['id' => $person->id]);
    }

    public function test_missing_people_return_not_found(): void
    {
        $this->getJson('/api/v1/people/999')
            ->assertNotFound();
    }
}
