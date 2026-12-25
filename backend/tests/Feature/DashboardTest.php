<?php

namespace Tests\Feature;

use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Application\PacientTipoAvaliacaoService;
use App\Modules\Pacient\Models\Pacient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_requires_authentication(): void
    {
        $this->getJson('/api/v1/dashboard')->assertUnauthorized();
    }

    public function test_dashboard_ranks_current_combinations_and_orders_only_the_doctors_pacients(): void
    {
        $doctor = Doctor::factory()->create();
        $this->actingAs($doctor->user);

        foreach ([
            ['Zeca', '1'],
            ['Ana', '3'],
            ['Bia', '1'],
            ['Caio', '2'],
            ['Davi', '1'],
        ] as [$name, $tipoA]) {
            $this->createEvaluatedPacient($doctor, $name, $tipoA);
        }

        $this->createEvaluatedPacient(Doctor::factory()->create(), 'Outra', '3');

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('total', 5)
            ->assertJsonPath('ranking_por_tipo.0.tipo', 'tipo_a')
            ->assertJsonPath('ranking_por_tipo.0.opcoes.0', [
                'opcao' => '1',
                'label' => '1',
                'total' => 3,
                'posicao' => 1,
            ])
            ->assertJsonPath('ranking_por_tipo.0.opcoes.1.opcao', '3')
            ->assertJsonPath('ranking_por_tipo.1.tipo', 'tipo_b')
            ->assertJsonPath('ranking_por_tipo.2.tipo', 'tipo_c')
            ->assertJsonPath('pacientes.data.*.name', ['Ana', 'Bia', 'Caio', 'Davi', 'Zeca'])
            ->assertJsonPath('pacientes.current_page', 1)
            ->assertJsonPath('pacientes.per_page', 20)
            ->assertJsonPath('pacientes.total', 5);
    }

    public function test_dashboard_is_empty_for_a_doctor_without_pacients(): void
    {
        $this->actingAs(Doctor::factory()->create()->user);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonCount(3, 'ranking_por_tipo')
            ->assertJsonCount(3, 'ranking_por_tipo.0.opcoes')
            ->assertJsonCount(2, 'ranking_por_tipo.1.opcoes')
            ->assertJsonCount(3, 'ranking_por_tipo.2.opcoes')
            ->assertJsonCount(0, 'pacientes.data')
            ->assertJsonPath('pacientes.total', 0);
    }

    public function test_dashboard_paginates_only_the_patient_list(): void
    {
        $doctor = Doctor::factory()->create();
        $this->actingAs($doctor->user);

        foreach (['Zeca', 'Ana', 'Bia', 'Caio', 'Davi'] as $name) {
            $this->createEvaluatedPacient($doctor, $name, '1');
        }

        $this->getJson('/api/v1/dashboard?per_page=2&page=2')
            ->assertOk()
            ->assertJsonPath('total', 5)
            ->assertJsonPath('ranking_por_tipo.0.opcoes.0.total', 5)
            ->assertJsonCount(2, 'pacientes.data')
            ->assertJsonPath('pacientes.data.*.name', ['Caio', 'Davi'])
            ->assertJsonPath('pacientes.current_page', 2)
            ->assertJsonPath('pacientes.per_page', 2)
            ->assertJsonPath('pacientes.total', 5);
    }

    public function test_dashboard_pagination_has_a_unique_stable_order(): void
    {
        $doctor = Doctor::factory()->create();
        $this->actingAs($doctor->user);
        $pacients = collect();

        $pacients->push($this->createEvaluatedPacient($doctor, 'Mesmo Nome', '1'));
        $pacients->push($this->createEvaluatedPacient($doctor, 'Mesmo Nome', '1'));
        $pacients->push($this->createEvaluatedPacient($doctor, 'Mesmo Nome', '1'));

        $this->getJson('/api/v1/dashboard?per_page=1&page=1')
            ->assertOk()
            ->assertJsonPath('pacientes.data.0.id', $pacients[0]->id);

        $this->getJson('/api/v1/dashboard?per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('pacientes.data.0.id', $pacients[1]->id);
    }

    public function test_dashboard_filters_metrics_and_patient_list_together(): void
    {
        $doctor = Doctor::factory()->create();
        $this->actingAs($doctor->user);
        $matched = $this->createEvaluatedPacient($doctor, 'Ana Lima', '1');
        $alsoMatched = $this->createEvaluatedPacient($doctor, 'Ana Maria', '3');
        $this->createEvaluatedPacient($doctor, 'Bruno Lima', '3');

        $this->getJson('/api/v1/dashboard?name=ana&tipos[tipo_a][]=1&tipos[tipo_a][]=3')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('ranking_por_tipo.0.opcoes.0.total', 1)
            ->assertJsonPath('ranking_por_tipo.0.opcoes.1.total', 1)
            ->assertJsonCount(2, 'pacientes.data')
            ->assertJsonPath('pacientes.data.*.id', [$matched->id, $alsoMatched->id])
            ->assertJsonPath('pacientes.total', 2);
    }

    private function createEvaluatedPacient(
        Doctor $doctor,
        string $name,
        string $tipoA,
    ): Pacient {
        $pacient = Pacient::factory()->for($doctor)->create(['name' => $name]);

        app(PacientTipoAvaliacaoService::class)->create($pacient, $doctor, [
            'evaluated_at' => '2026-01-10',
            'observation' => null,
            'tipos' => [
                ['tipo' => 'tipo_a', 'opcao' => $tipoA],
                ['tipo' => 'tipo_b', 'opcao' => 'sim'],
                ['tipo' => 'tipo_c', 'opcao' => 'superficial'],
            ],
        ]);

        return $pacient;
    }
}
