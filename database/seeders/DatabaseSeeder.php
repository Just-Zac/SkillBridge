<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Demo client account
        User::firstOrCreate(
            ['email' => 'client@example.com'],
            [
                'name'              => 'Demo Client',
                'password'          => Hash::make('password'),
                'role'              => 'client',
                'email_verified_at' => now(),
            ]
        );

        // Demo admin account
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name'              => 'Platform Admin',
                'password'          => Hash::make('password'),
                'role'              => 'admin',
                'email_verified_at' => now(),
            ]
        );

        $this->call([
            SkillSeeder::class,
            FreelancerSeeder::class,
            ProjectSeeder::class,
        ]);
    }
}
