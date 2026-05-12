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
     * Adds granular permissions for:
     * - Chat/Conversation controls (View All, Discuss, Assignment) - Cumulative
     * - Tags management
     * - Labels management
     * - Reports
     */
    public function up(): void
    {
        // Reset cached permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // New Chat Permissions (Cumulative: view all < discuss < assignment)
        $chatPermissions = [
            'chat view all',      // Can only view conversations
            'chat discuss',       // Can chat & self-assign (includes view)
            'chat assignment',    // Can assign to others (includes discuss + view)
        ];

        // Tags Permissions
        $tagPermissions = [
            'view tags',
            'create tags',
            'edit tags',
            'delete tags',
        ];

        // Labels Permissions
        $labelPermissions = [
            'view labels',
            'create labels',
            'edit labels',
            'delete labels',
        ];

        // Reports Permissions
        $reportPermissions = [
            'view reports',
            'export reports',
        ];

        // Company Permissions
        $companyPermissions = [
            'view companies',
            'create companies',
            'edit companies',
            'delete companies',
        ];

        // Department Permissions
        $departmentPermissions = [
            'view departments',
            'create departments',
            'edit departments',
            'delete departments',
        ];

        // All new permissions
        $allNewPermissions = array_merge(
            $chatPermissions,
            $tagPermissions,
            $labelPermissions,
            $reportPermissions,
            $companyPermissions,
            $departmentPermissions
        );

        // Create all new permissions
        foreach ($allNewPermissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Assign permissions to roles
        $superAdminRole = Role::where('name', 'super_admin')->first();
        $adminRole = Role::where('name', 'admin')->first();
        $agentRole = Role::where('name', 'agent')->first();

        // Super Admin gets all permissions
        if ($superAdminRole) {
            $superAdminRole->givePermissionTo($allNewPermissions);
        }

        // Admin permissions
        if ($adminRole) {
            $adminPermissions = [
                // Chat - Full access
                'chat view all',
                'chat discuss',
                'chat assignment',
                // Tags
                'view tags',
                'create tags',
                'edit tags',
                'delete tags',
                // Labels
                'view labels',
                'create labels',
                'edit labels',
                'delete labels',
                // Reports
                'view reports',
                'export reports',
                // Departments (view only for admin)
                'view departments',
            ];
            $adminRole->givePermissionTo($adminPermissions);
        }

        // Agent permissions (limited)
        if ($agentRole) {
            $agentPermissions = [
                // Chat - Discuss level (can view + chat + self-assign)
                'chat view all',
                'chat discuss',
                // Tags & Labels - View only
                'view tags',
                'view labels',
                // Reports - View only
                'view reports',
            ];
            $agentRole->givePermissionTo($agentPermissions);
        }

        // Reset cached permissions again
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reset cached permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissionsToRemove = [
            'chat view all',
            'chat discuss',
            'chat assignment',
            'view tags',
            'create tags',
            'edit tags',
            'delete tags',
            'view labels',
            'create labels',
            'edit labels',
            'delete labels',
            'view reports',
            'export reports',
            'view companies',
            'create companies',
            'edit companies',
            'delete companies',
            'view departments',
            'create departments',
            'edit departments',
            'delete departments',
        ];

        foreach ($permissionsToRemove as $permission) {
            Permission::where('name', $permission)->delete();
        }

        // Reset cached permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

