<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'pmo@utpl.edu.ec'],
            [
                'name' => 'Líder PMO',
                'password' => 'Pmbok2026!',
                'role' => UserRole::Superadmin,
                'is_active' => true,
            ],
        );

        $managers = [
            ['name' => 'Gerente Alpha', 'email' => 'gerente1@utpl.edu.ec'],
            ['name' => 'Gerente Beta', 'email' => 'gerente2@utpl.edu.ec'],
            ['name' => 'Gerente Gamma', 'email' => 'gerente3@utpl.edu.ec'],
        ];

        foreach ($managers as $manager) {
            User::query()->firstOrCreate(
                ['email' => $manager['email']],
                [
                    'name' => $manager['name'],
                    'password' => 'Pmbok2026!',
                    'role' => UserRole::Administrador,
                    'is_active' => true,
                ],
            );
        }
    }
}
