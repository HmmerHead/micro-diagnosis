<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Models\PacientTipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_and_reactivates_a_doctor_account(): void
    {
        $this->artisan('user:manage', ['email' => 'user@example.com'])
            ->expectsQuestion('Nova senha (mínimo 12 caracteres)', 'a-strong-password')
            ->expectsQuestion('Confirme a senha', 'a-strong-password')
            ->expectsQuestion('Nome', 'Maria')
            ->assertSuccessful();

        $user = User::query()->where('email', 'user@example.com')->firstOrFail();
        $this->assertDatabaseHas('doctors', ['user_id' => $user->id]);
        $this->assertTrue(Hash::check('a-strong-password', $user->password));

        $user->update(['is_active' => false]);
        $this->artisan('user:manage', ['email' => $user->email])
            ->expectsChoice('Ação', 'redefinir senha e ativar', ['redefinir senha e ativar', 'desativar'])
            ->expectsQuestion('Nova senha (mínimo 12 caracteres)', 'another-password')
            ->expectsQuestion('Confirme a senha', 'another-password')
            ->assertSuccessful();
        $this->assertTrue($user->fresh()->is_active);
        $this->assertTrue(Hash::check('another-password', $user->fresh()->password));
    }

    public function test_doctor_migration_preserves_existing_users_and_patients(): void
    {
        $migration = require database_path('migrations/2026_12_14_000002_create_doctors_and_link_pacients.php');
        $migration->down();
        $user = User::factory()->create(['is_active' => false]);
        $pacientId = DB::table('pacients')->insertGetId([
            'name' => 'Existing',
            'age' => 30,
            'pacient_tipo_id' => PacientTipo::query()->where('value', 'um')->firstOrFail()->id,
        ]);
        $migration->up();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => false]);
        $this->assertDatabaseHas('doctors', ['user_id' => $user->id]);
        $this->assertDatabaseHas('pacients', ['id' => $pacientId, 'doctor_id' => null]);
    }

    public function test_role_removal_migration_preserves_accounts(): void
    {
        $migration = require database_path('migrations/2026_12_14_000003_remove_role_from_users.php');
        $migration->down();
        $user = User::factory()->has(Doctor::factory())->create();
        DB::table('users')->where('id', $user->id)->update(['role' => 'professional']);

        $migration->up();

        $this->assertFalse(Schema::hasColumn('users', 'role'));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => true]);
        $this->assertDatabaseHas('doctors', ['user_id' => $user->id]);
    }

    public function test_pending_migrations_can_be_previewed(): void
    {
        DB::table('migrations')
            ->whereIn('migration', [
                '2026_12_14_000002_create_doctors_and_link_pacients',
                '2026_12_14_000003_remove_role_from_users',
            ])->delete();

        $this->artisan('migrate', ['--pretend' => true])->assertSuccessful();
    }
}
