<?php

namespace Tests\Feature;

use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Models\Pacient;
use App\Modules\Pacient\Models\PacientTipoOpcao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PacientTipoAvaliacaoTest extends TestCase
{
    use RefreshDatabase;

    private Doctor $doctor;

    private Pacient $pacient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->doctor = Doctor::factory()->create();
        $this->pacient = Pacient::factory()->for($this->doctor)->create([
            'observation' => 'Observação geral.',
        ]);
        $this->actingAs($this->doctor->user);
    }

    public function test_active_type_configuration_can_be_listed(): void
    {
        $this->getJson('/api/v1/pacient-tipos')
            ->assertOk()
            ->assertJsonCount(3)
            ->assertJsonPath('0.code', 'tipo_a')
            ->assertJsonPath('0.label', 'Flora')
            ->assertJsonCount(3, '0.opcoes')
            ->assertJsonPath('1.code', 'tipo_b')
            ->assertJsonPath('1.label', 'Candidiase')
            ->assertJsonCount(2, '1.opcoes')
            ->assertJsonPath('2.code', 'tipo_c')
            ->assertJsonPath('2.label', 'Célula')
            ->assertJsonCount(3, '2.opcoes')
            ->assertJsonPath('2.opcoes.*.code', [
                'superficial',
                'intermediaria',
                'profunda',
            ]);
    }

    public function test_a_new_avaliacao_stores_a_complete_combination(): void
    {
        $this->postJson(
            "/api/v1/patients/{$this->pacient->id}/tipo-avaliacoes",
            $this->avaliacaoPayload(),
        )
            ->assertCreated()
            ->assertJsonPath('revisao_atual.revision', 1)
            ->assertJsonPath('revisao_atual.is_correction', false)
            ->assertJsonPath('revisao_atual.observation', 'Primeira avaliação.')
            ->assertJsonCount(3, 'revisao_atual.tipos');

        $this->assertDatabaseCount('pacient_tipo_avaliacoes', 1);
        $this->assertDatabaseCount('pacient_tipo_revisoes', 1);
        $this->assertDatabaseCount('pacient_tipo_revisao_opcoes', 3);
    }

    public function test_a_new_visit_creates_another_avaliacao(): void
    {
        $this->createAvaliacao();

        $this->postJson(
            "/api/v1/patients/{$this->pacient->id}/tipo-avaliacoes",
            $this->avaliacaoPayload('2', '2026-02-10', 'Segunda avaliação.'),
        )
            ->assertCreated()
            ->assertJsonPath('revisao_atual.revision', 1);

        $this->assertDatabaseCount('pacient_tipo_avaliacoes', 2);
        $this->assertDatabaseCount('pacient_tipo_revisoes', 2);
    }

    public function test_the_latest_evaluation_is_selected_by_visit_date_after_corrections(): void
    {
        $newerId = $this->createAvaliacao('1', '2026-02-10');
        $olderId = $this->createAvaliacao('2', '2026-01-10');

        $this->getJson("/api/v1/patients/{$this->pacient->id}")
            ->assertOk()
            ->assertJsonPath('tipo_avaliacao_atual.id', $newerId)
            ->assertJsonPath('tipo_avaliacao_atual.revisao_atual.tipos.0.opcao.code', '1');

        $this->postJson(
            "/api/v1/patients/{$this->pacient->id}/tipo-avaliacoes/{$newerId}/correcoes",
            [
                ...$this->avaliacaoPayload('1', '2026-01-01'),
                'expected_revision' => 1,
                'correction_reason' => 'A data da visita estava incorreta.',
            ],
        )->assertOk();

        $this->getJson("/api/v1/patients/{$this->pacient->id}")
            ->assertOk()
            ->assertJsonPath('tipo_avaliacao_atual.id', $olderId)
            ->assertJsonPath('tipo_avaliacao_atual.revisao_atual.tipos.0.opcao.code', '2');

        $this->getJson("/api/v1/patients/{$this->pacient->id}/tipo-avaliacoes")
            ->assertOk()
            ->assertJsonPath('data.0.id', $olderId)
            ->assertJsonPath('data.1.id', $newerId);
    }

    public function test_a_correction_replaces_the_visible_revision_without_creating_an_evolution(): void
    {
        $avaliacaoId = $this->createAvaliacao();

        $this->postJson(
            "/api/v1/patients/{$this->pacient->id}/tipo-avaliacoes/{$avaliacaoId}/correcoes",
            [
                ...$this->avaliacaoPayload('2', observation: 'Observação corrigida.'),
                'expected_revision' => 1,
                'correction_reason' => 'A opção e a observação estavam incorretas.',
            ],
        )
            ->assertOk()
            ->assertJsonPath('revisao_atual.revision', 2)
            ->assertJsonPath('revisao_atual.is_correction', true)
            ->assertJsonPath('revisao_atual.observation', 'Observação corrigida.')
            ->assertJsonPath('revisao_atual.tipos.0.opcao.code', '2')
            ->assertJsonCount(2, 'revisoes')
            ->assertJsonPath('revisoes.1.tipos.0.opcao.code', '1');

        $this->getJson("/api/v1/patients/{$this->pacient->id}/tipo-avaliacoes")
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.revisao_atual.revision', 2);

        $this->assertDatabaseCount('pacient_tipo_avaliacoes', 1);
        $this->assertDatabaseCount('pacient_tipo_revisoes', 2);
        $this->assertDatabaseCount('pacient_tipo_revisao_opcoes', 6);
        $this->assertDatabaseHas('pacients', [
            'id' => $this->pacient->id,
            'observation' => 'Observação geral.',
        ]);
    }

    public function test_correction_requires_a_reason_and_an_actual_change(): void
    {
        $avaliacaoId = $this->createAvaliacao();

        $this->postJson(
            "/api/v1/patients/{$this->pacient->id}/tipo-avaliacoes/{$avaliacaoId}/correcoes",
            $this->avaliacaoPayload(),
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['correction_reason']);

        $this->postJson(
            "/api/v1/patients/{$this->pacient->id}/tipo-avaliacoes/{$avaliacaoId}/correcoes",
            [
                ...$this->avaliacaoPayload(),
                'expected_revision' => 1,
                'correction_reason' => 'Sem alteração real.',
            ],
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tipos']);
    }

    public function test_a_stale_correction_is_rejected(): void
    {
        $avaliacaoId = $this->createAvaliacao();
        $url = "/api/v1/patients/{$this->pacient->id}/tipo-avaliacoes/{$avaliacaoId}/correcoes";

        $this->postJson($url, [
            ...$this->avaliacaoPayload('2', observation: 'Primeira correção.'),
            'expected_revision' => 1,
            'correction_reason' => 'Primeira aba corrigiu a avaliação.',
        ])
            ->assertOk()
            ->assertJsonPath('revisao_atual.revision', 2);

        $this->postJson($url, [
            ...$this->avaliacaoPayload('1', observation: 'Correção obsoleta.'),
            'expected_revision' => 1,
            'correction_reason' => 'Segunda aba usa a versão antiga.',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['expected_revision']);

        $this->assertDatabaseCount('pacient_tipo_revisoes', 2);
    }

    public function test_every_active_type_and_matching_option_is_required(): void
    {
        $payload = $this->avaliacaoPayload();
        array_pop($payload['tipos']);

        $this->postJson(
            "/api/v1/patients/{$this->pacient->id}/tipo-avaliacoes",
            $payload,
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tipos']);

        $payload = $this->avaliacaoPayload();
        $payload['tipos'][0]['opcao'] = 'sim';

        $this->postJson(
            "/api/v1/patients/{$this->pacient->id}/tipo-avaliacoes",
            $payload,
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tipos.0.opcao']);
    }

    public function test_revision_snapshots_labels_and_doctor_ownership(): void
    {
        $avaliacaoId = $this->createAvaliacao();
        $opcao = PacientTipoOpcao::query()->where('code', '1')->firstOrFail();
        $opcao->update(['label' => 'Opção 1 renomeada']);

        $this->getJson(
            "/api/v1/patients/{$this->pacient->id}/tipo-avaliacoes/{$avaliacaoId}",
        )
            ->assertOk()
            ->assertJsonPath('revisao_atual.tipos.0.opcao.label', '1');

        $foreign = Pacient::factory()->for(Doctor::factory())->create();

        $this->getJson("/api/v1/patients/{$foreign->id}/tipo-avaliacoes")
            ->assertNotFound();
        $this->postJson(
            "/api/v1/patients/{$foreign->id}/tipo-avaliacoes",
            $this->avaliacaoPayload(),
        )
            ->assertNotFound();
    }

    private function createAvaliacao(
        string $tipoA = '1',
        string $evaluatedAt = '2026-01-10',
    ): int {
        $response = $this->postJson(
            "/api/v1/patients/{$this->pacient->id}/tipo-avaliacoes",
            $this->avaliacaoPayload($tipoA, $evaluatedAt),
        )->assertCreated();

        return (int) $response->json('id');
    }

    /**
     * @return array{
     *     evaluated_at: string,
     *     observation: string,
     *     tipos: list<array{tipo: string, opcao: string}>
     * }
     */
    private function avaliacaoPayload(
        string $tipoA = '1',
        string $evaluatedAt = '2026-01-10',
        string $observation = 'Primeira avaliação.',
    ): array {
        return [
            'evaluated_at' => $evaluatedAt,
            'observation' => $observation,
            'tipos' => [
                ['tipo' => 'tipo_a', 'opcao' => $tipoA],
                ['tipo' => 'tipo_b', 'opcao' => 'sim'],
                ['tipo' => 'tipo_c', 'opcao' => 'superficial'],
            ],
        ];
    }
}
