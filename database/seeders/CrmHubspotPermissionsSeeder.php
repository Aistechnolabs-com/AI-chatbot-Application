<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CrmHubspotPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'view crm contacts',
            'create crm contacts',
            'edit crm contacts',
            'delete crm contacts',
            'view crm companies',
            'create crm companies',
            'edit crm companies',
            'delete crm companies',
            'view crm deals',
            'create crm deals',
            'edit crm deals',
            'delete crm deals',
            'view crm tickets',
            'create crm tickets',
            'edit crm tickets',
            'delete crm tickets',
            'view crm calls',
            'create crm calls',
            'edit crm calls',
            'delete crm calls',
            'view crm tasks',
            'create crm tasks',
            'edit crm tasks',
            'delete crm tasks',
            'view crm notes',
            'create crm notes',
            'edit crm notes',
            'delete crm notes',
            'view crm mail',
            'create crm mail',
            'edit crm mail',
            'delete crm mail',
            'manage crm settings',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $adminPermissions = [
            'view crm contacts',
            'create crm contacts',
            'edit crm contacts',
            'delete crm contacts',
            'view crm companies',
            'create crm companies',
            'edit crm companies',
            'delete crm companies',
            'view crm deals',
            'create crm deals',
            'edit crm deals',
            'delete crm deals',
            'view crm tickets',
            'create crm tickets',
            'edit crm tickets',
            'delete crm tickets',
            'view crm calls',
            'create crm calls',
            'edit crm calls',
            'delete crm calls',
            'view crm tasks',
            'create crm tasks',
            'edit crm tasks',
            'delete crm tasks',
            'view crm notes',
            'create crm notes',
            'edit crm notes',
            'delete crm notes',
            'view crm mail',
            'create crm mail',
            'edit crm mail',
            'delete crm mail',
            'manage crm settings',
        ];

        $agentPermissions = [
            'view crm contacts',
            'create crm contacts',
            'edit crm contacts',
            'view crm companies',
            'create crm companies',
            'edit crm companies',
            'view crm deals',
            'create crm deals',
            'edit crm deals',
            'view crm tickets',
            'create crm tickets',
            'edit crm tickets',
            'view crm calls',
            'create crm calls',
            'edit crm calls',
            'view crm tasks',
            'create crm tasks',
            'edit crm tasks',
            'view crm notes',
            'create crm notes',
            'edit crm notes',
            'view crm mail',
            'create crm mail',
            'edit crm mail',
        ];

        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $agentRole = Role::firstOrCreate(['name' => 'agent']);
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin']);

        $adminRole->givePermissionTo($adminPermissions);
        $agentRole->givePermissionTo($agentPermissions);
        $superAdminRole->givePermissionTo($permissions);
    }
}

