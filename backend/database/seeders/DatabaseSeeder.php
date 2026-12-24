<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(PacientTipoSeeder::class);

        $user = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make(Str::random(64)),
                'is_active' => false,
            ],
        );
        $user->doctor()->firstOrCreate();

        if (app()->environment('local', 'testing')) {
            $this->call([
                TestDoctorSeeder::class,
                PacientSeeder::class,
            ]);
        }
    }
}
