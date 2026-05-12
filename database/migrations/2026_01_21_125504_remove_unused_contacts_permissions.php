<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

return new class extends Migration
{
    /**
     * The unused "contacts" permissions to remove.
     * These were never implemented in the system.
     */
    private array $unusedPermissions = [
        'view contacts',
        'create contacts',
        'edit contacts',
        'delete contacts',
        'manage contacts',
    ];

    /**
     * Run the migrations.
     * Removes the unused "contacts" permissions from the system.
     */
    public function up(): void
    {
        // Get the permission IDs to be removed
        $permissionIds = DB::table('permissions')
            ->whereIn('name', $this->unusedPermissions)
            ->pluck('id')
            ->toArray();

        if (empty($permissionIds)) {
            // Permissions don't exist, nothing to do
            return;
        }

        // Remove from role_has_permissions pivot table
        DB::table('role_has_permissions')
            ->whereIn('permission_id', $permissionIds)
            ->delete();

        // Remove from model_has_permissions pivot table (direct user permissions)
        DB::table('model_has_permissions')
            ->whereIn('permission_id', $permissionIds)
            ->delete();

        // Remove the permissions themselves
        DB::table('permissions')
            ->whereIn('name', $this->unusedPermissions)
            ->delete();

        // Clear permission cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     * Recreates the contacts permissions (but they remain unused).
     */
    public function down(): void
    {
        foreach ($this->unusedPermissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web'
            ]);
        }

        // Clear permission cache
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
