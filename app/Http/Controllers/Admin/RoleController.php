<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PermissionGroupService;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $roles = Role::with('permissions')->paginate(10);

        // Get statistics for all roles (not just paginated)
        $stats = [
            'total' => Role::count(),
            'editable' => Role::where('name', '!=', 'admin')->where('name', '!=', 'super_admin')->count(),
        ];

        return view('admin.roles.index', compact('roles', 'stats'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Check permission for creating roles
        if (!auth()->user()->can('create roles')) {
            abort(403, 'You do not have permission to create roles. Please contact your administrator to request "create roles" permission.');
        }

        $groupedPermissions = PermissionGroupService::getGroupedPermissions();

        return view('admin.roles.create', compact('groupedPermissions'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Check permission for creating roles
        if (!auth()->user()->can('create roles')) {
            abort(403, 'You do not have permission to store roles. Please contact your administrator to request "create roles" permission.');
        }

        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,id'
        ]);

        try {
            DB::beginTransaction();

            $role = Role::create(['name' => $request->name]);

            if ($request->has('permissions')) {
                // Get permission names from IDs
                $permissionNames = Permission::whereIn('id', $request->permissions)->pluck('name')->toArray();
                $role->syncPermissions($permissionNames);
            }

            DB::commit();

            return redirect()->route('admin.roles.index')
                ->with('success', 'Role created successfully.');

        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Error creating role: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Role $role)
    {
        // Check permission for viewing roles
        if (!auth()->user()->can('view roles')) {
            abort(403, 'You do not have permission to view roles. Please contact your administrator to request "view roles" permission.');
        }

        $role->load('permissions');
        return view('admin.roles.show', compact('role'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Role $role)
    {
        // Check permission for editing roles
        if (!auth()->user()->can('edit roles')) {
            abort(403, 'You do not have permission to edit roles. Please contact your administrator to request "edit roles" permission.');
        }

        // Prevent editing of admin role (except for super admin)
        if ($role->name === 'admin' && !auth()->user()->isSuperAdmin()) {
            return redirect()->route('admin.roles.index')
                ->with('error', 'Cannot edit the admin role. Only super admin can modify admin permissions.');
        }

        $groupedPermissions = PermissionGroupService::getGroupedPermissions();
        $rolePermissions = $role->permissions->pluck('id')->toArray();

        return view('admin.roles.edit', compact('role', 'groupedPermissions', 'rolePermissions'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Role $role)
    {
        // Check permission for editing roles
        if (!auth()->user()->can('edit roles')) {
            abort(403, 'You do not have permission to update roles. Please contact your administrator to request "edit roles" permission.');
        }

        // Prevent editing of admin role (except for super admin)
        if ($role->name === 'admin' && !auth()->user()->isSuperAdmin()) {
            return redirect()->route('admin.roles.index')
                ->with('error', 'Cannot edit the admin role. Only super admin can modify admin permissions.');
        }

        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,id'
        ]);
        try {
            DB::beginTransaction();

            $role->update(['name' => $request->name]);

            if ($request->has('permissions')) {
                // Get permission names from IDs
                $permissionNames = Permission::whereIn('id', $request->permissions)->pluck('name')->toArray();
                $role->syncPermissions($permissionNames);
            } else {
                $role->syncPermissions([]);
            }

            DB::commit();

            return redirect()->route('admin.roles.index')
                ->with('success', 'Role updated successfully.');

            } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Error updating role: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Role $role)
    {
        // Check permission for deleting roles
        if (!auth()->user()->can('delete roles')) {
            abort(403, 'You do not have permission to delete roles. Please contact your administrator to request "delete roles" permission.');
        }

        // Prevent deletion of admin role (except for super admin)
        if ($role->name === 'admin' && !auth()->user()->isSuperAdmin()) {
            return redirect()->route('admin.roles.index')
                ->with('error', 'Cannot delete the admin role. Only super admin can delete admin role.');
        }

        // Check if role has users
        if ($role->users()->count() > 0) {
            return redirect()->route('admin.roles.index')
                ->with('error', 'Cannot delete role that has assigned users.');
        }

        try {
            $role->delete();
            return redirect()->route('admin.roles.index')
                ->with('success', 'Role deleted successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Error deleting role: ' . $e->getMessage());
        }
    }
}
