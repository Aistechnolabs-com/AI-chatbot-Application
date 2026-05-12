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
     * 
     * Removes 'view conversations' permission as it's now clubbed with chat permissions.
     * Route access to /conversations is now granted by any chat permission:
     * - chat view all
     * - chat discuss  
     * - chat assignment
     * 
     * This migration ensures roles that had 'view conversations' get 'chat view all'
     * if they don't already have any chat permission.
     */
    public function up(): void
    {
        $viewConversations = Permission::where('name', 'view conversations')->first();
        
        if (!$viewConversations) {
            return; // Permission doesn't exist, nothing to do
        }

        // Get all roles that have 'view conversations'
        $rolesWithViewConversations = $viewConversations->roles;
        
        // Chat permissions (in order of capability)
        $chatPermissions = ['chat view all', 'chat discuss', 'chat assignment'];
        
        foreach ($rolesWithViewConversations as $role) {
            // Check if role already has any chat permission
            $hasChatPermission = false;
            foreach ($chatPermissions as $chatPerm) {
                if ($role->hasPermissionTo($chatPerm)) {
                    $hasChatPermission = true;
                    break;
                }
            }
            
            // If role had 'view conversations' but no chat permission, grant 'chat view all'
            if (!$hasChatPermission) {
                $chatViewAll = Permission::where('name', 'chat view all')->first();
                if ($chatViewAll) {
                    $role->givePermissionTo($chatViewAll);
                }
            }
        }
        
        // Now remove the 'view conversations' permission
        $viewConversations->delete();
        
        // Clear the permission cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Re-create the permission
        $viewConversations = Permission::firstOrCreate([
            'name' => 'view conversations', 
            'guard_name' => 'web'
        ]);
        
        // Re-assign to roles that have any chat permission
        $chatPermissions = ['chat view all', 'chat discuss', 'chat assignment'];
        
        $roles = Role::all();
        foreach ($roles as $role) {
            foreach ($chatPermissions as $chatPerm) {
                if ($role->hasPermissionTo($chatPerm)) {
                    $role->givePermissionTo($viewConversations);
                    break;
                }
            }
        }
        
        // Clear the permission cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
