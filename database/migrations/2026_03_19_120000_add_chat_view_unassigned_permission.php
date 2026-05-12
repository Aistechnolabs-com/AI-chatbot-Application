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
     * Adds the new independent 'chat view unassigned' permission.
     * This permission depends on conversation view access, but it is not
     * included automatically by higher chat levels like discuss/assignment.
     */
    public function up(): void
    {
        $permission = Permission::firstOrCreate([
            'name' => 'chat view unassigned',
            'guard_name' => 'web',
        ]);

        $chatPermissions = [
            'chat view all',
            'chat discuss',
            'chat assignment',
            'chat transfer ownership',
        ];

        Role::whereHas('permissions', function ($query) use ($chatPermissions) {
            $query->whereIn('name', $chatPermissions);
        })->get()->each(function (Role $role) use ($permission) {
            if (!$role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        });

        $chatPermissionIds = Permission::whereIn('name', $chatPermissions)->pluck('id');

        $userIds = DB::table('model_has_permissions')
            ->where('model_type', \App\Models\User::class)
            ->whereIn('permission_id', $chatPermissionIds)
            ->pluck('model_id')
            ->unique();

        foreach ($userIds as $userId) {
            $alreadyHasPermission = DB::table('model_has_permissions')
                ->where('permission_id', $permission->id)
                ->where('model_type', \App\Models\User::class)
                ->where('model_id', $userId)
                ->exists();

            if (!$alreadyHasPermission) {
                DB::table('model_has_permissions')->insert([
                    'permission_id' => $permission->id,
                    'model_type' => \App\Models\User::class,
                    'model_id' => $userId,
                ]);
            }
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permission = Permission::where('name', 'chat view unassigned')->first();

        if ($permission) {
            DB::table('role_has_permissions')
                ->where('permission_id', $permission->id)
                ->delete();

            DB::table('model_has_permissions')
                ->where('permission_id', $permission->id)
                ->delete();

            $permission->delete();
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
