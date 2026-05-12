<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions organized by groups
        $permissions = [
            // ============ CHAT PERMISSIONS (Cumulative) ============
            // Level 0: View only
            'chat view all',
            // Separate visibility permission (requires view all in UI)
            'chat view unassigned',
            // Level 1: View + Chat + Self-assign
            'chat discuss',
            // Level 2: View + Chat + Assign to others
            'chat assignment',
            // Level 3: Full control - Transfer ownership (includes all below)
            'chat transfer ownership',

            // ============ USER MANAGEMENT ============
            'view users',
            'create users',
            'edit users',
            'delete users',

            // ============ CLIENT MANAGEMENT ============
            'view clients',
            'create clients',
            'edit clients',
            'delete clients',

            // ============ MEETING MANAGEMENT ============
            'view meetings',
            'create meetings',
            'edit meetings',
            'delete meetings',

            // ============ TAGS MANAGEMENT ============
            'view tags',
            'create tags',
            'edit tags',
            'delete tags',

            // ============ LABELS MANAGEMENT ============
            'view labels',
            'create labels',
            'edit labels',
            'delete labels',

            // ============ ATTACHMENT MANAGEMENT ============
            'view attachments',
            'create attachments',
            'edit attachments',
            'delete attachments',

            // ============ CHANNEL MANAGEMENT ============
            'view channels',
            'create channels',
            'edit channels',
            'delete channels',
            'assign channels',

            // ============ COMPANY MANAGEMENT ============
            'view companies',
            'create companies',
            'edit companies',
            'delete companies',

            // ============ DEPARTMENT MANAGEMENT ============
            'view departments',
            'create departments',
            'edit departments',
            'delete departments',

            // ============ ROLE & PERMISSION MANAGEMENT ============
            'view roles',
            'create roles',
            'edit roles',
            'delete roles',
            'assign roles',

            // ============ REPORTS ============
            'view reports',
            'export reports',

            // ============ SYSTEM SETTINGS ============
            'view settings',
            'edit settings',

            // ============ DASHBOARD ============
            'view dashboard',

            // ============ CHATWOOT CONFIG ============
            'manage chatwoot config',
            'view chatwoot config',

            // ============ SUPER ADMIN SPECIFIC ============
            'manage super admin',
            'view all data',
            'manage admins',
            'manage agents',

            // ============ AI LOGS ============
            'view ai logs',

            // ============ ACTIVITY LOGS ============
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

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Create roles and assign permissions
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin']);
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $agentRole = Role::firstOrCreate(['name' => 'agent']);

        // Super Admin gets all permissions
        $superAdminRole->syncPermissions(Permission::all());

        // Admin gets most permissions except super admin specific ones
        $adminPermissions = [
            // Dashboard
            'view dashboard',

            // Chat (Full access including transfer ownership)
            'chat view all',
            'chat view unassigned',
            'chat discuss',
            'chat assignment',
            'chat transfer ownership',

            // Users
            'view users',
            'create users',
            'edit users',
            'delete users',

            // Clients
            'view clients',
            'create clients',
            'edit clients',
            'delete clients',

            // Meetings
            'view meetings',
            'create meetings',
            'edit meetings',
            'delete meetings',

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

            // Attachments
            'view attachments',
            'create attachments',
            'edit attachments',
            'delete attachments',

            // Channels (view only for admin)
            'view channels',

            // Departments (view only for admin)
            'view departments',

            // Reports
            'view reports',
            'export reports',

            // Agent management
            'manage agents',

            // Activity Logs (view all module logs + export)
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
            'export activity logs',


        ];

        $adminRole->syncPermissions($adminPermissions);

        // Agent gets limited permissions
        $agentPermissions = [
            // Dashboard
            'view dashboard',

            // Chat (Discuss level - can chat and self-assign)
            'chat view all',
            'chat view unassigned',
            'chat discuss',

            // Clients (no delete)
            'view clients',
            'create clients',
            'edit clients',

            // Meetings (no delete)
            'view meetings',
            'create meetings',
            'edit meetings',

            // Tags & Labels (view only)
            'view tags',
            'view labels',

            // Attachments (no delete)
            'view attachments',
            'create attachments',
            'edit attachments',

            // Channels (view only)
            'view channels',

            // Reports (view only)
            'view reports',
        ];

        $agentRole->syncPermissions($agentPermissions);

        // Reset cached permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->command->info('Roles, permissions, and users created successfully!');
    }
}
