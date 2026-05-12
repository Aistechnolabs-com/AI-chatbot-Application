<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class FollowUpPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Follow-up permissions
        $followUpPermissions = [
            'view follow-ups',
            'create follow-ups',
            'edit follow-ups',
            'delete follow-ups',
        ];

        // Business hours permissions
        // $businessHoursPermissions = [
        //     'view business-hours',
        //     'create business-hours',
        //     'edit business-hours',
        //     'delete business-hours',
        // ];

        // Follow-up times permissions
        $followUpTimesPermissions = [
            'view follow-up-times',
            'create follow-up-times',
            'edit follow-up-times',
            'delete follow-up-times',
        ];

        // Create permissions
        $allPermissions = array_merge($followUpPermissions, $followUpTimesPermissions);

        foreach ($allPermissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Assign permissions to roles
        $adminRole = Role::where('name', 'admin')->first();
        $superAdminRole = Role::where('name', 'super_admin')->first();
        $agentRole = Role::where('name', 'agent')->first();

        if ($adminRole) {
            // Admin gets all permissions
            $adminRole->givePermissionTo($allPermissions);
        }


        if ($superAdminRole) {
            // Super Admin gets all permissions
            $superAdminRole->givePermissionTo($allPermissions);
        }

        if ($agentRole) {
            // Sales gets view and limited edit permissions
            $agentRole->givePermissionTo([
                'view follow-ups',
                'edit follow-ups', // Can update follow-up status
                'view follow-up-times', // Can view follow-up times
            ]);
        }

        $this->command->info('Follow-up and business hours permissions created and assigned successfully!');
    }
}
