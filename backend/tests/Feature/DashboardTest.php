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
            Pacient::factory()->for($doctor)->create(['name' => $name, 'tipo' => $tipo]);
        }
        Pacient::factory()->for(Doctor::factory())->create(['tipo' => 'quatro']);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('total', 5)
            ->assertJsonPath('ranking_por_tipo.0', ['tipo' => 'um', 'label' => 'Um', 'total' => 3, 'posicao' => 1])
            ->assertJsonPath('ranking_por_tipo.1', ['tipo' => 'quatro', 'label' => 'Quatro', 'total' => 1, 'posicao' => 2])
            ->assertJsonPath('ranking_por_tipo.2.tipo', 'tres')
            ->assertJsonPath('ranking_por_tipo.3', ['tipo' => 'dois', 'label' => 'Dois', 'total' => 0, 'posicao' => 4])
            ->assertJsonPath('pacientes.*.name', ['Ana', 'Caio', 'Bia', 'Davi', 'Zeca']);
    }

    public function test_dashboard_is_empty_for_a_doctor_without_pacients(): void
    {
        $this->actingAs(Doctor::factory()->create()->user);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonCount(4, 'ranking_por_tipo')
            ->assertJsonCount(0, 'pacientes');
    }
}
