<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PermissionGroupService;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;

class PermissionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $permissions = Permission::with('roles')->paginate(15);

        // Get statistics for all permissions (not just paginated)
        $stats = [
            'total' => Permission::count(),
            'assigned' => Permission::has('roles')->count(),
            'unassigned' => Permission::doesntHave('roles')->count(),
        ];

        return view('admin.permissions.index', compact('permissions', 'stats'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Check permission for creating roles
        if (!auth()->user()->can('create roles')) {
            abort(403, 'You do not have permission to create permissions. Please contact your administrator to request "create roles" permission.');
        }

        return view('admin.permissions.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Check permission for creating roles
        if (!auth()->user()->can('create roles')) {
            abort(403, 'You do not have permission to store permissions. Please contact your administrator to request "create roles" permission.');
        }

        $request->validate([
            'name' => 'required|string|max:255|unique:permissions,name|regex:/^[a-zA-Z_-]+$/',
            'guard_name' => 'nullable|string|max:255'
        ], [
            'name.regex' => 'Permission name can only contain letters (a-z, A-Z), hyphens (-), and underscores (_). Special characters like @, !, # are not allowed.'
        ]);

        try {
            $permission = Permission::create([
                'name' => $request->name,
                'guard_name' => $request->guard_name ?? 'web'
            ]);

            return redirect()->route('admin.permissions.index')
                ->with('success', 'Permission created successfully.');

        } catch (\Exception $e) {
            return back()->with('error', 'Error creating permission: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Permission $permission)
    {
        // Check permission for viewing roles
        if (!auth()->user()->can('view roles')) {
            abort(403, 'You do not have permission to view permissions. Please contact your administrator to request "view roles" permission.');
        }

        $permission->load('roles');
        return view('admin.permissions.show', compact('permission'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Permission $permission)
    {
        // Check permission for editing roles
        if (!auth()->user()->can('edit roles')) {
            abort(403, 'You do not have permission to edit permissions. Please contact your administrator to request "edit roles" permission.');
        }

        return view('admin.permissions.edit', compact('permission'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Permission $permission)
    {
        // Check permission for editing roles
        if (!auth()->user()->can('edit roles')) {
            abort(403, 'You do not have permission to update permissions. Please contact your administrator to request "edit roles" permission.');
        }

        $request->validate([
            'name' => 'required|string|max:255|unique:permissions,name,' . $permission->id . '|regex:/^[a-zA-Z_-]+$/',
            'guard_name' => 'nullable|string|max:255'
        ], [
            'name.regex' => 'Permission name can only contain letters (a-z, A-Z), hyphens (-), and underscores (_). Special characters like @, !, # are not allowed.'
        ]);

        try {
            $permission->update([
                'name' => $request->name,
                'guard_name' => $request->guard_name ?? 'web'
            ]);

            return redirect()->route('admin.permissions.index')
                ->with('success', 'Permission updated successfully.');

        } catch (\Exception $e) {
            return back()->with('error', 'Error updating permission: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Permission $permission)
    {
        // Check permission for deleting roles
        if (!auth()->user()->can('delete roles')) {
            abort(403, 'You do not have permission to delete permissions. Please contact your administrator to request "delete roles" permission.');
        }

        // Check if permission is assigned to any roles
        if ($permission->roles()->count() > 0) {
            return redirect()->route('admin.permissions.index')
                ->with('error', 'Cannot delete permission that is assigned to roles.');
        }

        try {
            $permission->delete();
            return redirect()->route('admin.permissions.index')
                ->with('success', 'Permission deleted successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Error deleting permission: ' . $e->getMessage());
        }
    }

    /**
     * Show permission assignments to roles
     */
    public function assignments()
    {
        // Check permission for assigning roles
        if (!auth()->user()->can('assign roles')) {
            abort(403, 'You do not have permission to view permission assignments. Please contact your administrator to request "assign roles" permission.');
        }

        $roles = Role::with('permissions')->get();
        $permissions = Permission::all();
        $groupedPermissions = PermissionGroupService::getGroupedPermissions();

        return view('admin.permissions.assignments', compact('roles', 'permissions', 'groupedPermissions'));
    }

    /**
     * Update permission assignments
     */
    public function updateAssignments(Request $request)
    {
        // Check permission for assigning roles
        if (!auth()->user()->can('assign roles')) {
            abort(403, 'You do not have permission to update permission assignments. Please contact your administrator to request "assign roles" permission.');
        }

        $request->validate([
            'role_id' => 'required|exists:roles,id',
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,id'
        ]);

        try {
            DB::beginTransaction();

            $role = Role::findOrFail($request->role_id);

            // Prevent modifying admin role permissions (except for super admin)
            if ($role->name === 'admin' && !auth()->user()->isSuperAdmin()) {
                return back()->with('error', 'Cannot modify admin role permissions. Only super admin can modify admin permissions.');
            }

            if ($request->has('permissions')) {
                // Get permission names from IDs
                $permissionNames = Permission::whereIn('id', $request->permissions)->pluck('name')->toArray();
                $role->syncPermissions($permissionNames);
            } else {
                $role->syncPermissions([]);
            }

            DB::commit();

            return back()->with('success', 'Role permissions updated successfully.');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Error updating role permissions: ' . $e->getMessage());
        }
    }
}
