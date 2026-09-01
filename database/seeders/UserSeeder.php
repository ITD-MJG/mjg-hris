<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the Super Admin user.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'superadmin@medquest.co.id'],
            [
                'name' => 'Super Admin',
                'password' => 'Superadmin2026!',
                'is_active' => true,
            ]
        );

        $user->assignRole('super_admin');
    }
}
