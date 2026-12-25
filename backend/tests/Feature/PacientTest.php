<?php

namespace Tests\Feature;

use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Application\PacientTipoAvaliacaoService;
use App\Modules\Pacient\Models\Pacient;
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
            ->assertJsonPath('data.0.tipo_avaliacao_atual', null)
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 10)
            ->assertJsonPath('total', 2);

        $this->getJson("/api/v1/pacients/{$firstPacient->id}")
            ->assertOk()
            ->assertJsonPath('id', $firstPacient->id)
            ->assertJsonPath('name', 'Ana Souza');
    }

    public function test_a_pacient_can_be_created_with_an_initial_avaliacao(): void
    {
        $other = Doctor::factory()->create();
        $avaliacao = $this->avaliacaoPayload();

        $this->postJson('/api/v1/pacients', [
            'name' => 'Carla Mendes',
            'age' => 27,
            'observation' => 'Observação geral.',
            'doctor_id' => $other->id,
            'avaliacao' => $avaliacao,
        ])
            ->assertCreated()
            ->assertJsonPath('name', 'Carla Mendes')
            ->assertJsonPath('age', 27)
            ->assertJsonPath('observation', 'Observação geral.')
            ->assertJsonPath('tipo_avaliacao_atual.revisao_atual.revision', 1)
            ->assertJsonPath('tipo_avaliacao_atual.revisao_atual.observation', 'Primeira avaliação.')
            ->assertJsonPath('tipo_avaliacao_atual.revisao_atual.tipos.0.opcao.code', '1')
            ->assertJsonMissingPath('doctor_id');

        $pacient = Pacient::query()->where('name', 'Carla Mendes')->firstOrFail();

        $this->assertSame($this->doctor->id, $pacient->doctor_id);
        $this->assertDatabaseCount('pacient_tipo_avaliacoes', 1);
        $this->assertDatabaseCount('pacient_tipo_revisoes', 1);
        $this->assertDatabaseCount('pacient_tipo_revisao_opcoes', 3);
    }

    public function test_type_schema_is_dynamic_and_relational(): void
    {
        $this->assertTrue(Schema::hasTable('pacient_tipos'));
        $this->assertTrue(Schema::hasTable('pacient_tipo_opcoes'));
        $this->assertFalse(Schema::hasColumn('pacients', 'tipo'));
        $this->assertFalse(Schema::hasColumn('pacients', 'pacient_tipo_id'));
        $this->assertDatabaseCount('pacient_tipos', 3);
        $this->assertDatabaseCount('pacient_tipo_opcoes', 8);
    }

    public function test_pacient_creation_validates_required_and_bounded_fields(): void
    {
        $this->postJson('/api/v1/pacients', [
            'name' => '',
            'age' => 151,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'age', 'avaliacao']);
    }

    public function test_a_pacient_can_be_updated_partially_without_creating_an_avaliacao(): void
    {
        $pacient = Pacient::factory()->for($this->doctor)->create([
            'name' => 'Ana Souza',
            'age' => 34,
            'observation' => null,
        ]);

        $this->patchJson("/api/v1/pacients/{$pacient->id}", [
            'age' => 35,
            'observation' => 'Observação geral atualizada.',
        ])
            ->assertOk()
            ->assertJsonPath('name', 'Ana Souza')
            ->assertJsonPath('age', 35)
            ->assertJsonPath('observation', 'Observação geral atualizada.')
            ->assertJsonPath('tipo_avaliacao_atual', null);

        $this->assertDatabaseHas('pacients', [
            'id' => $pacient->id,
            'age' => 35,
            'observation' => 'Observação geral atualizada.',
        ]);
        $this->assertDatabaseCount('pacient_tipo_avaliacoes', 0);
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
        $this->getJson('/api/v1/pacients/999')->assertNotFound();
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

    public function test_pacients_can_be_filtered_by_name_and_current_avaliacao(): void
    {
        $excluded = Pacient::factory()->for($this->doctor)->create(['name' => 'Ana Souza']);
        $matched = Pacient::factory()->for($this->doctor)->create(['name' => 'Ana Maria']);
        $alsoMatched = Pacient::factory()->for($this->doctor)->create(['name' => 'Ana Lima']);
        $otherName = Pacient::factory()->for($this->doctor)->create(['name' => 'Bruno Lima']);
        $foreign = Pacient::factory()->for(Doctor::factory())->create(['name' => 'Ana Maria']);

        $service = app(PacientTipoAvaliacaoService::class);
        $service->create($excluded, $this->doctor, $this->avaliacaoPayload('1'));
        $service->create($matched, $this->doctor, $this->avaliacaoPayload('2'));
        $service->create($alsoMatched, $this->doctor, $this->avaliacaoPayload('2'));
        $service->create($otherName, $this->doctor, $this->avaliacaoPayload('2'));
        $service->create($foreign, $foreign->doctor, $this->avaliacaoPayload('2'));

        $this->getJson('/api/v1/pacients?name=ana&tipos[tipo_a][]=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.*.id', [$matched->id, $alsoMatched->id])
            ->assertJsonPath('total', 2);
    }

    public function test_filter_parameters_are_validated(): void
    {
        $this->getJson('/api/v1/pacients?name='.str_repeat('a', 256))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        $this->getJson('/api/v1/pacients?tipos[inexistente][]=1')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tipos.inexistente']);
    }

    /**
     * @return array{
     *     evaluated_at: string,
     *     observation: string,
     *     tipos: list<array{tipo: string, opcao: string}>
     * }
     */
    private function avaliacaoPayload(string $tipoA = '1'): array
    {
        return [
            'evaluated_at' => '2026-01-10',
            'observation' => 'Primeira avaliação.',
            'tipos' => [
                ['tipo' => 'tipo_a', 'opcao' => $tipoA],
                ['tipo' => 'tipo_b', 'opcao' => 'sim'],
                ['tipo' => 'tipo_c', 'opcao' => 'superficial'],
            ],
        ];
    }
}
