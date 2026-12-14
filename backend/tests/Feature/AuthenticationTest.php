<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Pacient\Models\Pacient;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        User::factory()->create(['email' => 'user@example.com', 'password' => 'correct-password']);
        $this->getJson('/api/v1/auth/csrf')->assertOk()->assertJsonStructure(['token']);
        $this->postJson('/api/v1/auth/login', ['email' => 'user@example.com', 'password' => 'wrong'])
            ->assertUnprocessable();
        $this->postJson('/api/v1/auth/login', ['email' => 'user@example.com', 'password' => 'correct-password'])
            ->assertOk()->assertJsonPath('email', 'user@example.com')->assertJsonStructure(['csrf_token']);
        $this->getJson('/api/v1/auth/user')->assertOk();
        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->getJson('/api/v1/auth/user')->assertUnauthorized();
    }

    public function test_inactive_accounts_cannot_login_or_continue_using_a_session(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive@example.com',
            'password' => 'correct-password',
            'is_active' => false,
        ]);
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'correct-password'])
            ->assertUnprocessable();
        $this->actingAs($user)->getJson('/api/v1/pacients')->assertForbidden();
    }

    public function test_professional_can_manage_but_not_delete_patients(): void
    {
        $user = User::factory()->create(['role' => 'professional']);
        $pacient = Pacient::factory()->create();
        $this->actingAs($user);
        $this->getJson('/api/v1/pacients')->assertOk();
        $this->postJson('/api/v1/pacients', ['name' => 'Maria', 'age' => 30])->assertCreated();
        $this->patchJson("/api/v1/pacients/{$pacient->id}", ['age' => 40])->assertOk();
        $this->deleteJson("/api/v1/pacients/{$pacient->id}")->assertForbidden();
        $this->assertDatabaseHas('pacients', ['id' => $pacient->id]);
    }

    public function test_unknown_role_is_denied(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'unknown']))
            ->getJson('/api/v1/pacients')->assertForbidden();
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
