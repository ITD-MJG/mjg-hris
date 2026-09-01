<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed the application roles (R9).
     */
    public function run(): void
    {
        Role::findOrCreate('super_admin');
        Role::findOrCreate('admin');
        Role::findOrCreate('hr_manager');
        Role::findOrCreate('employee');
    }
}
