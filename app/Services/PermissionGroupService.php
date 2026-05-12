<?php

namespace App\Services;

use Spatie\Permission\Models\Permission;
use Illuminate\Support\Collection;

class PermissionGroupService
{
    /**
     * Permission groups configuration with display order and icons
     * Each group has:
     * - name: Display name
     * - icon: MDI icon class
     * - description: Brief description of the group
     * - permissions: Array of permission name patterns to match
     * - order: Display order (lower = first)
     */
    protected static array $groups = [
        'chat' => [
            'name' => 'Chat & Conversations',
            'icon' => 'mdi-message-text',
            'description' => 'Control conversation viewing, unassigned visibility, messaging, assignment, and ownership transfer capabilities. Any chat permission grants access to the Conversations page.',
            'keywords' => ['chat ', 'conversation'], // Note: 'chat ' with space to avoid matching 'chatwoot'
            'exclude_keywords' => ['chatwoot'], // Exclude permissions containing these words
            'order' => 1,
            'cumulative' => true, // Indicates cumulative permission hierarchy
            'cumulative_order' => ['chat view all', 'chat discuss', 'chat assignment', 'chat transfer ownership'],
        ],
        'clients' => [
            'name' => 'Clients',
            'icon' => 'mdi-account-group',
            'description' => 'Manage client records and information. Higher levels include all lower level permissions.',
            'keywords' => ['client'],
            'order' => 2,
            'cumulative' => true,
            'cumulative_order' => ['view clients', 'create clients', 'edit clients', 'delete clients'],
        ],
        'crm' => [
            'name' => 'CRM HubSpot',
            'icon' => 'mdi-briefcase-account',
            'description' => 'Manage HubSpot-style CRM modules (contacts, companies, deals, tickets, calls, tasks, mail, options).',
            'keywords' => ['crm '],
            'order' => 3,
        ],
        'meetings' => [
            'name' => 'Meetings',
            'icon' => 'mdi-calendar-clock',
            'description' => 'Schedule and manage meetings. Higher levels include all lower level permissions.',
            'keywords' => ['meeting'],
            'order' => 3,
            'cumulative' => true,
            'cumulative_order' => ['view meetings', 'create meetings', 'edit meetings', 'delete meetings'],
        ],
        'tags' => [
            'name' => 'Tags',
            'icon' => 'mdi-tag-multiple',
            'description' => 'Create and manage conversation tags. Higher levels include all lower level permissions.',
            'keywords' => ['tag'],
            'order' => 4,
            'cumulative' => true,
            'cumulative_order' => ['view tags', 'create tags', 'edit tags', 'delete tags'],
        ],
        'labels' => [
            'name' => 'Labels',
            'icon' => 'mdi-label',
            'description' => 'Create and manage conversation labels. Higher levels include all lower level permissions.',
            'keywords' => ['label'],
            'order' => 5,
            'cumulative' => true,
            'cumulative_order' => ['view labels', 'create labels', 'edit labels', 'delete labels'],
        ],
        'channels' => [
            'name' => 'Channels',
            'icon' => 'mdi-broadcast',
            'description' => 'Manage communication channels. Higher levels include all lower level permissions.',
            'keywords' => ['channel'],
            'order' => 6,
            'cumulative' => true,
            'cumulative_order' => ['view channels', 'create channels', 'edit channels', 'delete channels'],
        ],
        'users' => [
            'name' => 'Users',
            'icon' => 'mdi-account-multiple',
            'description' => 'Manage system users and access. Higher levels include all lower level permissions.',
            'keywords' => ['user'],
            'exclude_keywords' => ['agent', 'admin'], // Keep manage agents/admins separate
            'order' => 7,
            'cumulative' => true,
            'cumulative_order' => ['view users', 'create users', 'edit users', 'delete users'],
        ],
        'roles' => [
            'name' => 'Roles & Permissions',
            'icon' => 'mdi-shield-account',
            'description' => 'Manage roles and permission assignments. Higher levels include all lower level permissions.',
            'keywords' => ['role'],
            'order' => 8,
            'cumulative' => true,
            'cumulative_order' => ['view roles', 'create roles', 'edit roles', 'delete roles'],
        ],
        'companies' => [
            'name' => 'Companies',
            'icon' => 'mdi-domain',
            'description' => 'Manage company records. Higher levels include all lower level permissions.',
            'keywords' => ['compan'],
            'exclude_keywords' => ['crm '],
            'order' => 9,
            'cumulative' => true,
            'cumulative_order' => ['view companies', 'create companies', 'edit companies', 'delete companies'],
        ],
        'departments' => [
            'name' => 'Departments',
            'icon' => 'mdi-office-building',
            'description' => 'Manage department structure. Higher levels include all lower level permissions.',
            'keywords' => ['department'],
            'order' => 10,
            'cumulative' => true,
            'cumulative_order' => ['view departments', 'create departments', 'edit departments', 'delete departments'],
        ],
        'attachments' => [
            'name' => 'Attachments',
            'icon' => 'mdi-paperclip',
            'description' => 'Manage file attachments. Higher levels include all lower level permissions.',
            'keywords' => ['attachment'],
            'order' => 11,
            'cumulative' => true,
            'cumulative_order' => ['view attachments', 'create attachments', 'edit attachments', 'delete attachments'],
        ],
        'reports' => [
            'name' => 'Reports',
            'icon' => 'mdi-chart-bar',
            'description' => 'View and export reports. Higher levels include all lower level permissions.',
            'keywords' => ['report'],
            'order' => 12,
            'cumulative' => true,
            'cumulative_order' => ['view reports', 'export reports'],
        ],
        'settings' => [
            'name' => 'Settings',
            'icon' => 'mdi-cog',
            'description' => 'System configuration and settings. Higher levels include all lower level permissions.',
            'keywords' => ['setting', 'config', 'chatwoot'],
            'exclude_keywords' => ['crm '],
            'order' => 13,
            'cumulative' => true,
            'cumulative_order' => ['view settings', 'edit settings', 'view chatwoot config', 'manage chatwoot config'],
        ],
        'dashboard' => [
            'name' => 'Dashboard',
            'icon' => 'mdi-view-dashboard',
            'description' => 'Dashboard access and widgets',
            'keywords' => ['dashboard'],
            'order' => 15,
        ],
        'activity_logs' => [
            'name' => 'Activity Logs',
            'icon' => 'mdi-history',
            'description' => 'View activity logs for various modules to track user actions and changes',
            'keywords' => ['activity log'],
            'order' => 15,
            'cumulative' => false, // Each module permission is independent
        ],
        'other' => [
            'name' => 'Other',
            'icon' => 'mdi-dots-horizontal-circle',
            'description' => 'Miscellaneous permissions',
            'keywords' => [],
            'order' => 99,
        ],
    ];

    /**
     * Get all permissions grouped for accordion display
     *
     * @return Collection
     */
    public static function getGroupedPermissions(): Collection
    {
        $permissions = Permission::all();
        $grouped = [];
        $categorizedIds = [];

        foreach (self::$groups as $key => $group) {
            if ($key === 'other') {
                continue; // Handle 'other' separately at the end
            }

            $groupPermissions = $permissions->filter(function ($permission) use ($group) {
                // First check exclude keywords - if any match, skip this permission
                $excludeKeywords = $group['exclude_keywords'] ?? [];
                foreach ($excludeKeywords as $excludeKeyword) {
                    if (stripos($permission->name, $excludeKeyword) !== false) {
                        return false;
                    }
                }

                // Then check include keywords
                foreach ($group['keywords'] as $keyword) {
                    if (stripos($permission->name, $keyword) !== false) {
                        return true;
                    }
                }
                return false;
            });

            if ($groupPermissions->isNotEmpty()) {
                $grouped[$key] = [
                    'key' => $key,
                    'name' => $group['name'],
                    'icon' => $group['icon'],
                    'description' => $group['description'],
                    'order' => $group['order'],
                    'cumulative' => $group['cumulative'] ?? false,
                    'cumulative_order' => $group['cumulative_order'] ?? [],
                    'permissions' => $groupPermissions->sortBy('name'),
                ];

                // Track categorized permission IDs
                foreach ($groupPermissions as $perm) {
                    $categorizedIds[] = $perm->id;
                }
            }
        }

        // Find uncategorized permissions and add to "other"
        $uncategorized = $permissions->filter(fn($p) => !in_array($p->id, $categorizedIds));

        if ($uncategorized->isNotEmpty()) {
            $otherGroup = self::$groups['other'];
            $grouped['other'] = [
                'key' => 'other',
                'name' => $otherGroup['name'],
                'icon' => $otherGroup['icon'],
                'description' => $otherGroup['description'],
                'order' => $otherGroup['order'],
                'cumulative' => false,
                'cumulative_order' => [],
                'permissions' => $uncategorized->sortBy('name'),
            ];
        }

        // Convert to collection and sort by order
        return collect($grouped)->sortBy('order');
    }

    /**
     * Get group configuration by key
     *
     * @param string $key
     * @return array|null
     */
    public static function getGroup(string $key): ?array
    {
        return self::$groups[$key] ?? null;
    }

    /**
     * Get all group keys
     *
     * @return array
     */
    public static function getGroupKeys(): array
    {
        return array_keys(self::$groups);
    }

    /**
     * Format permission name for display
     *
     * @param string $permissionName
     * @return string
     */
    public static function formatPermissionName(string $permissionName): string
    {
        // Special formatting for specific permissions
        $specialNames = [
            // Chat permissions
            'chat view all' => 'View All Conversations',
            'chat view unassigned' => 'View Unassigned',
            'chat discuss' => 'Discuss (Chat & Self-assign)',
            'chat assignment' => 'Assignment (Assign to Others)',
            'chat transfer ownership' => 'Chat Transfer Ownership',

            // CRUD permissions with clearer labels
            'view clients' => 'View Clients',
            'create clients' => 'Create Clients',
            'edit clients' => 'Edit Clients',
            'delete clients' => 'Delete Clients',

            'view meetings' => 'View Meetings',
            'create meetings' => 'Create Meetings',
            'edit meetings' => 'Edit Meetings',
            'delete meetings' => 'Delete Meetings',

            'view tags' => 'View Tags',
            'create tags' => 'Create Tags',
            'edit tags' => 'Edit Tags',
            'delete tags' => 'Delete Tags',

            'view labels' => 'View Labels',
            'create labels' => 'Create Labels',
            'edit labels' => 'Edit Labels',
            'delete labels' => 'Delete Labels',

            'view channels' => 'View Channels',
            'create channels' => 'Create Channels',
            'edit channels' => 'Edit Channels',
            'delete channels' => 'Delete Channels',
            'assign channels' => 'Assign Channels',

            'view users' => 'View Users',
            'create users' => 'Create Users',
            'edit users' => 'Edit Users',
            'delete users' => 'Delete Users',

            'view roles' => 'View Roles',
            'create roles' => 'Create Roles',
            'edit roles' => 'Edit Roles',
            'delete roles' => 'Delete Roles',
            'assign roles' => 'Assign Roles',

            'view companies' => 'View Companies',
            'create companies' => 'Create Companies',
            'edit companies' => 'Edit Companies',
            'delete companies' => 'Delete Companies',

            'view departments' => 'View Departments',
            'create departments' => 'Create Departments',
            'edit departments' => 'Edit Departments',
            'delete departments' => 'Delete Departments',

            'view attachments' => 'View Attachments',
            'create attachments' => 'Create/Upload Attachments',
            'edit attachments' => 'Edit Attachments',
            'delete attachments' => 'Delete Attachments',

            'view reports' => 'View Reports',
            'export reports' => 'Export Reports',

            'view settings' => 'View Settings',
            'edit settings' => 'Edit Settings',
            'view chatwoot config' => 'View Chatwoot Config',
            'manage chatwoot config' => 'Manage Chatwoot Config',

            // Activity Log permissions
            'view user activity logs' => 'View User Activity Logs',
            'view department activity logs' => 'View Department Activity Logs',
            'view company activity logs' => 'View Company Activity Logs',
            'view tag activity logs' => 'View Tag Activity Logs',
            'view label activity logs' => 'View Label Activity Logs',
            'view role activity logs' => 'View Role Activity Logs',
            'view client activity logs' => 'View Client Activity Logs',
            'view meeting activity logs' => 'View Meeting Activity Logs',
            'view channel activity logs' => 'View Channel Activity Logs',
            'view conversation activity logs' => 'View Conversation Activity Logs',
            'cleanup activity logs' => 'Cleanup Old Activity Logs',
            'export activity logs' => 'Export Activity Logs',
        ];

        if (isset($specialNames[$permissionName])) {
            return $specialNames[$permissionName];
        }

        // Generic formatting: "view clients" -> "View Clients"
        return ucwords(str_replace('_', ' ', $permissionName));
    }

    /**
     * Get permission badge color based on action type
     *
     * @param string $permissionName
     * @return string
     */
    public static function getPermissionBadgeColor(string $permissionName): string
    {
        $name = strtolower($permissionName);

        if (str_contains($name, 'delete') || str_contains($name, 'destroy')) {
            return 'danger';
        }
        if (str_contains($name, 'create') || str_contains($name, 'add')) {
            return 'success';
        }
        if (str_contains($name, 'edit') || str_contains($name, 'update') || str_contains($name, 'manage')) {
            return 'warning';
        }
        if (str_contains($name, 'view') || str_contains($name, 'read')) {
            return 'info';
        }
        if (str_contains($name, 'assign') || str_contains($name, 'export')) {
            return 'primary';
        }

        return 'secondary';
    }

    /**
     * Check if a permission is cumulative (higher level includes lower)
     *
     * @param string $permissionName
     * @param string $groupKey
     * @return bool
     */
    public static function isCumulativePermission(string $permissionName, string $groupKey): bool
    {
        $group = self::$groups[$groupKey] ?? null;
        if (!$group || !($group['cumulative'] ?? false)) {
            return false;
        }

        return in_array($permissionName, $group['cumulative_order'] ?? []);
    }

    /**
     * Get cumulative permission level (0 = lowest, higher = more access)
     *
     * @param string $permissionName
     * @param string $groupKey
     * @return int
     */
    public static function getCumulativeLevel(string $permissionName, string $groupKey): int
    {
        $group = self::$groups[$groupKey] ?? null;
        if (!$group || !($group['cumulative'] ?? false)) {
            return 0;
        }

        $order = $group['cumulative_order'] ?? [];
        $index = array_search($permissionName, $order);

        return $index !== false ? $index : 0;
    }

    /**
     * Get cumulative permission description
     *
     * @param string $permissionName
     * @return string|null
     */
    public static function getCumulativeDescription(string $permissionName): ?string
    {
        $descriptions = [
            // Chat permissions
            'chat view all' => 'Grants access to Conversations page. Can view conversations without ability to interact',
            'chat view unassigned' => 'Requires View All. Can view unassigned conversations in accessible channels without changing other chat permissions',
            'chat discuss' => 'Includes View + Can send messages and self-assign conversations',
            'chat assignment' => 'Includes Discuss + Can assign conversations to other users',
            'chat transfer ownership' => 'Includes Assignment + Can transfer conversation ownership',

            // Clients
            'view clients' => 'Can view client list and details',
            'create clients' => 'Includes View + Can create new clients',
            'edit clients' => 'Includes Create + Can edit existing clients',
            'delete clients' => 'Includes Edit + Can delete clients',

            // Meetings
            'view meetings' => 'Can view meeting list and details',
            'create meetings' => 'Includes View + Can schedule new meetings',
            'edit meetings' => 'Includes Create + Can edit existing meetings',
            'delete meetings' => 'Includes Edit + Can delete meetings',

            // Tags
            'view tags' => 'Can view tag list and details',
            'create tags' => 'Includes View + Can create new tags',
            'edit tags' => 'Includes Create + Can edit existing tags',
            'delete tags' => 'Includes Edit + Can delete tags',

            // Labels
            'view labels' => 'Can view label list and details',
            'create labels' => 'Includes View + Can create new labels',
            'edit labels' => 'Includes Create + Can edit existing labels',
            'delete labels' => 'Includes Edit + Can delete labels',

            // Channels
            'view channels' => 'Can view channel list and details',
            'create channels' => 'Includes View + Can create new channels',
            'edit channels' => 'Includes Create + Can edit existing channels',
            'delete channels' => 'Includes Edit + Can delete channels',

            // Users
            'view users' => 'Can view user list and details',
            'create users' => 'Includes View + Can create new users',
            'edit users' => 'Includes Create + Can edit existing users',
            'delete users' => 'Includes Edit + Can delete users',

            // Roles
            'view roles' => 'Can view role list and details',
            'create roles' => 'Includes View + Can create new roles',
            'edit roles' => 'Includes Create + Can edit existing roles',
            'delete roles' => 'Includes Edit + Can delete roles',

            // Companies
            'view companies' => 'Can view company list and details',
            'create companies' => 'Includes View + Can create new companies',
            'edit companies' => 'Includes Create + Can edit existing companies',
            'delete companies' => 'Includes Edit + Can delete companies',

            // Departments
            'view departments' => 'Can view department list and details',
            'create departments' => 'Includes View + Can create new departments',
            'edit departments' => 'Includes Create + Can edit existing departments',
            'delete departments' => 'Includes Edit + Can delete departments',

            // Attachments
            'view attachments' => 'Can view attachment list and details',
            'create attachments' => 'Includes View + Can upload new attachments',
            'edit attachments' => 'Includes Create + Can edit existing attachments',
            'delete attachments' => 'Includes Edit + Can delete attachments',

            // Reports
            'view reports' => 'Can view reports',
            'export reports' => 'Includes View + Can export reports',

            // Settings
            'view settings' => 'Can view system settings',
            'edit settings' => 'Includes View Settings + Can modify settings',
            'view chatwoot config' => 'Includes Edit Settings + Can view Chatwoot configuration',
            'manage chatwoot config' => 'Includes View Chatwoot + Can manage Chatwoot configuration',
        ];

        return $descriptions[$permissionName] ?? null;
    }
}
