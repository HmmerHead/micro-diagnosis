<?php

namespace Tests\Feature;

use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Models\Pacient;
use App\Modules\Pacient\Models\PacientTipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PacientTest extends TestCase
{
    use RefreshDatabase;

    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->doctor = Doctor::factory()->create();
        $this->actingAs($this->doctor->user);
    }

    public function test_pacients_can_be_listed_and_a_pacient_can_be_retrieved(): void
    {
        $firstPacient = Pacient::factory()->for($this->doctor)->create(['name' => 'Ana Souza']);
        Pacient::factory()->for($this->doctor)->create(['name' => 'Bruno Lima']);

        $this->getJson('/api/v1/pacients')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $firstPacient->id)
            ->assertJsonPath('data.0.name', 'Ana Souza')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 10)
            ->assertJsonPath('total', 2);

        $this->getJson("/api/v1/pacients/{$firstPacient->id}")
            ->assertOk()
            ->assertJsonPath('id', $firstPacient->id)
            ->assertJsonPath('name', 'Ana Souza');
    }

    public function test_a_pacient_can_be_created(): void
    {
        $other = Doctor::factory()->create();
        $this->postJson('/api/v1/pacients', [
            'name' => 'Carla Mendes',
            'age' => 27,
            'observation' => 'Primeiro atendimento.',
            'tipo' => 'tres',
            'doctor_id' => $other->id,
        ])
            ->assertCreated()
            ->assertJsonPath('tipo', 'tres')
            ->assertJsonPath('name', 'Carla Mendes')
            ->assertJsonPath('age', 27)
            ->assertJsonPath('observation', 'Primeiro atendimento.')
            ->assertJsonMissingPath('pacient_tipo_id')
            ->assertJsonMissingPath('pacient_tipo');

        $this->assertDatabaseHas('pacients', [
            'name' => 'Carla Mendes',
            'age' => 27,
            'observation' => 'Primeiro atendimento.',
            'pacient_tipo_id' => PacientTipo::query()->where('value', 'tres')->firstOrFail()->id,
            'doctor_id' => $this->doctor->id,
        ]);
    }

    public function test_pacient_tipo_is_stored_as_a_separate_entity(): void
    {
        $tipo = PacientTipo::query()->where('value', 'um')->firstOrFail();
        $pacient = Pacient::factory()->for($this->doctor)->forTipo('um')->create();

        $this->assertTrue(Schema::hasTable('pacient_tipos'));
        $this->assertFalse(Schema::hasColumn('pacients', 'tipo'));
        $this->assertTrue($pacient->pacientTipo->is($tipo));
        $this->assertSame('um', $pacient->tipo);
    }

    public function test_pacient_creation_validates_required_and_bounded_fields(): void
    {
        $this->postJson('/api/v1/pacients', [
            'name' => '',
            'age' => 151,
            'tipo' => 'cinco',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'age', 'tipo']);
    }

    public function test_a_pacient_can_be_updated_partially(): void
    {
        $pacient = Pacient::factory()->for($this->doctor)->create([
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
        $pacient = Pacient::factory()->for($this->doctor)->create();

        $this->deleteJson("/api/v1/pacients/{$pacient->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('pacients', ['id' => $pacient->id]);
    }

    public function test_missing_pacients_return_not_found(): void
    {
        $this->getJson('/api/v1/pacients/999')
            ->assertNotFound();
    }

    public function test_a_pacient_tipo_can_be_updated(): void
    {
        $pacient = Pacient::factory()->for($this->doctor)->forTipo('um')->create();

        $this->patchJson("/api/v1/pacients/{$pacient->id}", ['tipo' => 'quatro'])
            ->assertOk()
            ->assertJsonPath('tipo', 'quatro');
        $this->patchJson("/api/v1/pacients/{$pacient->id}", ['tipo' => 'seis'])
            ->assertUnprocessable();

        $this->assertDatabaseHas('pacients', [
            'id' => $pacient->id,
            'pacient_tipo_id' => PacientTipo::query()->where('value', 'quatro')->firstOrFail()->id,
        ]);
    }

    public function test_doctors_only_access_their_own_pacients(): void
    {
        $own = Pacient::factory()->for($this->doctor)->create();
        $foreign = Pacient::factory()->for(Doctor::factory())->create();
        Pacient::factory()->create();

        $this->getJson('/api/v1/pacients')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
        $this->getJson("/api/v1/pacients/{$foreign->id}")->assertNotFound();
        $this->patchJson("/api/v1/pacients/{$foreign->id}", ['age' => 1])->assertNotFound();
        $this->deleteJson("/api/v1/pacients/{$foreign->id}")->assertNotFound();
        $this->assertDatabaseHas('pacients', ['id' => $foreign->id]);
    }

    public function test_pacients_are_paginated_in_id_order(): void
    {
        $pacients = Pacient::factory()->for($this->doctor)->count(45)->create();
        Pacient::factory()->for(Doctor::factory())->create();

        $this->getJson('/api/v1/pacients?per_page=20&page=2')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('per_page', 20)
            ->assertJsonPath('last_page', 3)
            ->assertJsonPath('total', 45)
            ->assertJsonPath('data.0.id', $pacients[20]->id)
            ->assertJsonPath('data.19.id', $pacients[39]->id);
    }

    public function test_pagination_parameters_are_validated(): void
    {
        $this->getJson('/api/v1/pacients?page=0&per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['page', 'per_page']);
    }

    public function test_pacients_can_be_filtered_by_name_and_tipo(): void
    {
        Pacient::factory()->for($this->doctor)->forTipo('um')->create([
            'name' => 'Ana Souza',
        ]);
        $matched = Pacient::factory()->for($this->doctor)->forTipo('dois')->create([
            'name' => 'Ana Maria',
        ]);
        $alsoMatched = Pacient::factory()->for($this->doctor)->forTipo('quatro')->create([
            'name' => 'Ana Lima',
        ]);
        Pacient::factory()->for($this->doctor)->forTipo('dois')->create([
            'name' => 'Bruno Lima',
        ]);
        Pacient::factory()->for(Doctor::factory())->forTipo('dois')->create([
            'name' => 'Ana Maria',
        ]);

        $this->getJson('/api/v1/pacients?name=ana&tipo=dois')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matched->id);

        $this->getJson('/api/v1/pacients?name=ana&tipo[]=dois&tipo[]=quatro')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.*.id', [$matched->id, $alsoMatched->id])
            ->assertJsonPath('total', 2)
            ->assertJsonPath('per_page', 10);
    }

    public function test_filter_parameters_are_validated(): void
    {
        $this->getJson('/api/v1/pacients?name='.str_repeat('a', 256).'&tipo=cinco')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'tipo.0']);
    }
}
