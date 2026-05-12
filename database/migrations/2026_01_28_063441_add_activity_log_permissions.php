<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Clear permission cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Activity log permissions to create
        $activityLogPermissions = [
            'view user activity logs',
            'view department activity logs',
            'view company activity logs',
            'view tag activity logs',
            'view label activity logs',
            'view role activity logs',
            'view client activity logs',
            'view meeting activity logs',
            'view channel activity logs',
            'view conversation activity logs',
            'cleanup activity logs',
            'export activity logs',
        ];

        // Create permissions
        foreach ($activityLogPermissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Assign all activity log permissions to super_admin
        $superAdminRole = Role::where('name', 'super_admin')->first();
        if ($superAdminRole) {
            $superAdminRole->givePermissionTo($activityLogPermissions);
        }

        // Assign view and export permissions to admin (not cleanup)
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole) {
            $adminPermissions = array_filter($activityLogPermissions, function ($perm) {
                return $perm !== 'cleanup activity logs';
            });
            $adminRole->givePermissionTo($adminPermissions);
        }

        // Clear cache again
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Clear permission cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $activityLogPermissions = [
            'view user activity logs',
            'view department activity logs',
            'view company activity logs',
            'view tag activity logs',
            'view label activity logs',
            'view role activity logs',
            'view client activity logs',
            'view meeting activity logs',
            'view channel activity logs',
            'view conversation activity logs',
            'cleanup activity logs',
            'export activity logs',
        ];

        // Remove permissions from roles first
        $roles = Role::all();
        foreach ($roles as $role) {
            $role->revokePermissionTo($activityLogPermissions);
        }

        // Delete the permissions
        Permission::whereIn('name', $activityLogPermissions)->delete();

        // Clear cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
