<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin utama
        User::firstOrCreate(
            ['email' => 'admin@learnhub.id'],
            [
                'name'     => 'Admin LearnHub',
                'password' => 'Admin123456',
                'role'     => 'admin',
                'status'   => 'active',
            ]
        );

        // Instruktur / admin tambahan
        User::firstOrCreate(
            ['email' => 'budi@learnhub.id'],
            [
                'name'     => 'Budi Santoso',
                'password' => 'Password123',
                'role'     => 'admin',
                'status'   => 'active',
                'bio'      => 'Senior Software Engineer dengan 10+ tahun pengalaman.',
                'location' => 'Jakarta',
            ]
        );

        // Students
        User::firstOrCreate(
            ['email' => 'andi@email.com'],
            [
                'name'     => 'Andi Pratama',
                'password' => 'Password123',
                'role'     => 'student',
                'status'   => 'active',
                'location' => 'Jakarta',
            ]
        );

        // Generate 20 student dummy
        User::factory()->count(20)->create();

        // 2 student blocked
        User::factory()->blocked()->count(2)->create();

        $this->command->info('✅ Users seeded: ' . User::count() . ' users');
    }
}