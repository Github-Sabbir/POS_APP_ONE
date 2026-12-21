<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Category Permissions
            'categories.view',
            'categories.create',
            'categories.edit',
            'categories.delete',

            // Brand Permissions
            'brands.view',
            'brands.create',
            'brands.edit',
            'brands.delete',

            // Unit Permissions
            'units.view',
            'units.create',
            'units.edit',
            'units.delete',

            // Product Permissions
            'products.view',
            'products.create',
            'products.edit',
            'products.delete',

            // Employee Permissions
            'employees.view',
            'employees.view-all',
            'employees.create',
            'employees.edit',
            'employees.delete',
            'employees.restore',
            'employees.force-delete',
            'employees.assign-role',
            'employees.manage-permissions',
            'employees.export',
            'employees.import',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
