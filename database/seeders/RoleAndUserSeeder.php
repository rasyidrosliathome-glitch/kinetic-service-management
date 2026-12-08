<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class RoleAndUserSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'customer',
            'technician',
            'inventory_manager',
            'admin',
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
        }

        $users = [
            [
                'name' => 'Customer Demo',
                'email' => 'customer@kinetic.test',
                'role' => 'customer',
            ],
            [
                'name' => 'Technician Demo',
                'email' => 'technician@kinetic.test',
                'role' => 'technician',
            ],
            [
                'name' => 'Inventory Manager Demo',
                'email' => 'inventory@kinetic.test',
                'role' => 'inventory_manager',
            ],
            [
                'name' => 'Workshop Admin Demo',
                'email' => 'admin@kinetic.test',
                'role' => 'admin',
            ],
        ];

        foreach ($users as $account) {
            $user = User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make('password123'),
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles([$account['role']]);
        }
    }
}