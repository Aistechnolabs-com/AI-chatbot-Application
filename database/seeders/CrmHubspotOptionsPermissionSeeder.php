<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CrmHubspotOptionsPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $globalOptionsPermissions = [
            Permission::firstOrCreate(['name' => 'create global crm options', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'edit global crm options', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'delete global crm options', 'guard_name' => 'web']),
        ];

        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $adminRole->givePermissionTo($globalOptionsPermissions);

        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin']);
        $superAdminRole->givePermissionTo($globalOptionsPermissions);
    }
}

