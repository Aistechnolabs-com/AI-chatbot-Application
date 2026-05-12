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
     * Removes the unused 'manage conversations' permission that was legacy and never used.
     */
    public function up(): void
    {
        // Find and delete the unused permission
        $permission = Permission::where('name', 'manage conversations')->first();
        
        if ($permission) {
            // This will also remove the permission from any roles that have it
            $permission->delete();
            
            // Clear the permission cache
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Re-create the permission if needed for rollback
        Permission::firstOrCreate(['name' => 'manage conversations', 'guard_name' => 'web']);
        
        // Re-assign to admin role (original state)
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole) {
            $adminRole->givePermissionTo('manage conversations');
        }
        
        // Clear the permission cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
