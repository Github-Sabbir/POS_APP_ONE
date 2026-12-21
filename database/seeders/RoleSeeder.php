<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Clear cached permissions and roles.
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Create the three standard ERP roles.
        $roles = [
            'Admin',
            'Manager',
            'Staff',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate([
                'name' => $role,
                'guard_name' => 'web',
            ]);
        }

        // Clear cache after creating roles.
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
