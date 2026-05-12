<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adds the new 'chat transfer ownership' permission as Level 3 (highest)
     * in the cumulative chat permission hierarchy:
     * 
     * Level 3: chat transfer ownership  → Full control (includes all below)
     * Level 2: chat assignment          → Assign to others (includes below)
     * Level 1: chat discuss             → Chat + Self-assign (includes below)
     * Level 0: chat view all            → Read-only access
     */
    public function up(): void
    {
        // Create the new permission
        $permission = Permission::firstOrCreate([
            'name' => 'chat transfer ownership',
            'guard_name' => 'web'
        ]);
        
        // Grant to super_admin role (they should have all permissions)
        $superAdminRole = Role::where('name', 'super_admin')->first();
        if ($superAdminRole && !$superAdminRole->hasPermissionTo('chat transfer ownership')) {
            $superAdminRole->givePermissionTo($permission);
        }
        
        // Grant to admin role (admins should be able to transfer ownership)
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole && !$adminRole->hasPermissionTo('chat transfer ownership')) {
            $adminRole->givePermissionTo($permission);
        }
        
        // Note: Agent role does NOT get this permission by default
        // They need to be explicitly granted via custom roles
        
        // Clear permission cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove permission from all roles first
        $permission = Permission::where('name', 'chat transfer ownership')->first();
        
        if ($permission) {
            // Remove from all roles
            DB::table('role_has_permissions')
                ->where('permission_id', $permission->id)
                ->delete();
            
            // Remove from all users (direct permissions)
            DB::table('model_has_permissions')
                ->where('permission_id', $permission->id)
                ->delete();
            
            // Delete the permission
            $permission->delete();
        }
        
        // Clear permission cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
