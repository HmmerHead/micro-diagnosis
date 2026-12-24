<?php

namespace Tests\Feature;

use App\Modules\Doctor\Models\Doctor;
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

    public function test_dashboard_ranks_tipos_and_orders_only_the_doctors_pacients(): void
    {
        $doctor = Doctor::factory()->create();
        $this->actingAs($doctor->user);
        foreach ([['Zeca', 'um'], ['Ana', 'quatro'], ['Bia', 'um'], ['Caio', 'tres'], ['Davi', 'um']] as [$name, $tipo]) {
            Pacient::factory()->for($doctor)->forTipo($tipo)->create(['name' => $name]);
        }
        Pacient::factory()->for(Doctor::factory())->forTipo('quatro')->create();

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('total', 5)
            ->assertJsonPath('ranking_por_tipo.0', ['tipo' => 'um', 'label' => 'Um', 'total' => 3, 'posicao' => 1])
            ->assertJsonPath('ranking_por_tipo.1', ['tipo' => 'quatro', 'label' => 'Quatro', 'total' => 1, 'posicao' => 2])
            ->assertJsonPath('ranking_por_tipo.2.tipo', 'tres')
            ->assertJsonPath('ranking_por_tipo.3', ['tipo' => 'dois', 'label' => 'Dois', 'total' => 0, 'posicao' => 4])
            ->assertJsonPath('pacientes.data.*.name', ['Ana', 'Caio', 'Bia', 'Davi', 'Zeca'])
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
            ->assertJsonCount(4, 'ranking_por_tipo')
            ->assertJsonCount(0, 'pacientes.data')
            ->assertJsonPath('pacientes.total', 0);
    }

    public function test_dashboard_paginates_only_the_patient_list(): void
    {
        $doctor = Doctor::factory()->create();
        $this->actingAs($doctor->user);
        foreach ([['Zeca', 'um'], ['Ana', 'quatro'], ['Bia', 'um'], ['Caio', 'tres'], ['Davi', 'um']] as [$name, $tipo]) {
            Pacient::factory()->for($doctor)->forTipo($tipo)->create(['name' => $name]);
        }

        $this->getJson('/api/v1/dashboard?per_page=2&page=2')
            ->assertOk()
            ->assertJsonPath('total', 5)
            ->assertJsonPath('ranking_por_tipo.0.total', 3)
            ->assertJsonCount(2, 'pacientes.data')
            ->assertJsonPath('pacientes.data.*.name', ['Bia', 'Davi'])
            ->assertJsonPath('pacientes.current_page', 2)
            ->assertJsonPath('pacientes.per_page', 2)
            ->assertJsonPath('pacientes.total', 5);
    }

    public function test_dashboard_pagination_has_a_unique_stable_order(): void
    {
        $doctor = Doctor::factory()->create();
        $this->actingAs($doctor->user);
        $pacients = Pacient::factory()
            ->for($doctor)
            ->forTipo('quatro')
            ->count(3)
            ->create(['name' => 'Mesmo Nome']);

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
        $matched = Pacient::factory()->for($doctor)->forTipo('um')->create(['name' => 'Ana Lima']);
        $alsoMatched = Pacient::factory()->for($doctor)->forTipo('quatro')->create(['name' => 'Ana Maria']);
        Pacient::factory()->for($doctor)->forTipo('quatro')->create(['name' => 'Bruno Lima']);

        $this->getJson('/api/v1/dashboard?name=ana&tipo[]=um&tipo[]=quatro')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('ranking_por_tipo.0', ['tipo' => 'quatro', 'label' => 'Quatro', 'total' => 1, 'posicao' => 1])
            ->assertJsonPath('ranking_por_tipo.1', ['tipo' => 'um', 'label' => 'Um', 'total' => 1, 'posicao' => 2])
            ->assertJsonCount(2, 'pacientes.data')
            ->assertJsonPath('pacientes.data.*.id', [$alsoMatched->id, $matched->id])
            ->assertJsonPath('pacientes.total', 2);
    }
}
