<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Models\Pacient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_endpoints_require_authentication(): void
    {
        $pacient = Pacient::factory()->create();
        $this->getJson('/api/v1/pacients')->assertUnauthorized();
        $this->getJson("/api/v1/pacients/{$pacient->id}")->assertUnauthorized();
        $this->postJson('/api/v1/pacients', [])->assertUnauthorized();
        $this->patchJson("/api/v1/pacients/{$pacient->id}", [])->assertUnauthorized();
        $this->deleteJson("/api/v1/pacients/{$pacient->id}")->assertUnauthorized();
    }

    public function test_login_session_and_logout(): void
    {
        User::factory()->has(Doctor::factory())->create(['email' => 'user@example.com', 'password' => 'correct-password']);
        $this->getJson('/api/v1/auth/csrf')->assertOk()->assertJsonStructure(['token']);
        $this->postJson('/api/v1/auth/login', ['email' => 'user@example.com', 'password' => 'wrong'])
            ->assertUnprocessable();
        $this->postJson('/api/v1/auth/login', ['email' => 'user@example.com', 'password' => 'correct-password'])
            ->assertOk()->assertJsonPath('email', 'user@example.com')->assertJsonStructure(['csrf_token'])
            ->assertJsonMissingPath('role');
        $this->getJson('/api/v1/auth/user')->assertOk()->assertJsonMissingPath('role');
        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->getJson('/api/v1/auth/user')->assertUnauthorized();
    }

    public function test_inactive_accounts_cannot_login_or_continue_using_a_session(): void
    {
        $user = User::factory()->has(Doctor::factory())->create([
            'email' => 'inactive@example.com',
            'password' => 'correct-password',
            'is_active' => false,
        ]);
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'correct-password'])
            ->assertUnprocessable();
        $this->actingAs($user)->getJson('/api/v1/pacients')->assertForbidden();
    }

    public function test_deactivated_account_cannot_continue_using_its_session(): void
    {
        $user = User::factory()->has(Doctor::factory())->create(['password' => 'correct-password']);
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'correct-password'])
            ->assertOk();
        $user->update(['is_active' => false]);
        Auth::forgetGuards();

        $this->getJson('/api/v1/auth/user')->assertForbidden();
        $this->getJson('/api/v1/pacients')->assertForbidden();
    }

    public function test_active_doctor_can_manage_only_own_patients(): void
    {
        $user = User::factory()->has(Doctor::factory())->create();
        $pacient = Pacient::factory()->create(['doctor_id' => $user->doctor->id]);
        $this->actingAs($user);
        $this->getJson('/api/v1/pacients')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonMissingPath('data.0.doctor_id');
        $this->postJson('/api/v1/pacients', [
            'name' => 'Maria',
            'age' => 30,
            'avaliacao' => [
                'evaluated_at' => '2026-01-10',
                'tipos' => [
                    ['tipo' => 'tipo_a', 'opcao' => '1'],
                    ['tipo' => 'tipo_b', 'opcao' => 'sim'],
                    ['tipo' => 'tipo_c', 'opcao' => 'superficial'],
                ],
            ],
        ])->assertCreated();
        $this->patchJson("/api/v1/pacients/{$pacient->id}", ['age' => 40])->assertOk();
        $this->deleteJson("/api/v1/pacients/{$pacient->id}")->assertNoContent();
        $this->assertDatabaseMissing('pacients', ['id' => $pacient->id]);
    }

    public function test_user_without_doctor_cannot_login_or_use_a_session(): void
    {
        $user = User::factory()->create(['password' => 'correct-password']);
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'correct-password'])
            ->assertUnprocessable();
        $this->actingAs($user)->getJson('/api/v1/pacients')->assertForbidden();
    }

    public function test_login_attempts_are_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'user@example.com', 'password' => 'wrong'])
                ->assertUnprocessable();
        }
        $this->postJson('/api/v1/auth/login', ['email' => 'user@example.com', 'password' => 'wrong'])
            ->assertTooManyRequests();
    }
}
