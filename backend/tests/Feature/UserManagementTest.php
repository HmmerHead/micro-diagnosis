<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_command_creates_and_reactivates_a_user(): void
    {
        $this->artisan('user:manage', ['email' => 'user@example.com'])
            ->expectsQuestion('Nova senha (mínimo 12 caracteres)', 'a-strong-password')
            ->expectsQuestion('Confirme a senha', 'a-strong-password')
            ->expectsQuestion('Nome', 'Maria')
            ->expectsChoice('Perfil', 'professional', ['administrator', 'professional'])
            ->assertSuccessful();

        $user = User::query()->where('email', 'user@example.com')->firstOrFail();
        $this->assertSame('professional', $user->role);
        $this->assertTrue(Hash::check('a-strong-password', $user->password));

        $user->update(['is_active' => false]);
        $this->artisan('user:manage', ['email' => $user->email])
            ->expectsChoice('Ação', 'redefinir senha e ativar', ['alterar perfil', 'redefinir senha e ativar', 'desativar'])
            ->expectsQuestion('Nova senha (mínimo 12 caracteres)', 'another-password')
            ->expectsQuestion('Confirme a senha', 'another-password')
            ->assertSuccessful();
        $this->assertTrue($user->fresh()->is_active);
        $this->assertTrue(Hash::check('another-password', $user->fresh()->password));
    }

    public function test_migration_grants_existing_users_admin_and_disables_example_account(): void
    {
        $migration = require database_path('migrations/2026_12_14_000001_add_access_to_users.php');
        $migration->down();
        DB::table('users')->insert([
            ['name' => 'Existing', 'email' => 'existing@example.com', 'password' => 'hash'],
            ['name' => 'Example', 'email' => 'test@example.com', 'password' => 'hash'],
        ]);
        $migration->up();

        $this->assertDatabaseHas('users', ['email' => 'existing@example.com', 'role' => 'administrator', 'is_active' => true]);
        $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'role' => 'administrator', 'is_active' => false]);
    }
}
