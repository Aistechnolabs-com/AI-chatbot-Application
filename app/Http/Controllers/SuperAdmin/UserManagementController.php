<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserManagementController extends Controller
{
    // Middleware is applied in routes/web.php

    /**
     * Display all users under this super admin.
     */
    public function index()
    {
        // Load admins with their agents and new relationships
        $admins = User::role('admin')
            ->select('id', 'name', 'email', 'username', 'status', 'created_at')
            ->with([
                'agents' => function ($query) {
                    $query->select('id', 'name', 'email', 'username', 'status', 'created_at', 'admin_id');
                },
                'companies:id,company_name',
                'departments:id,department_name',
                'channels:id,name,type',
            ])
            ->withCount(['agents', 'companies', 'departments', 'channels'])
            ->orderByDesc('created_at')
            ->get();

        // We only need the total number of agents here, avoid loading full models
        $agentsCount = User::role('agent')->count();

        return view('super-admin.users.index', compact('admins', 'agentsCount'));
    }

    /**
     * Show the form for creating a new admin.
     * NEW: Now includes companies, departments, and channels selection
     */
    public function createAdmin()
    {
        $companies = Company::orderBy('company_name')->get();
        $departments = Department::active()->with('company:id,company_name')->orderBy('department_name')->get();

        return view('super-admin.users.create-admin', compact('companies', 'departments'));
    }

    /**
     * Store a newly created admin.
     * NEW: Now handles companies, departments, and channels assignments
     */
    public function storeAdmin(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'username' => 'required|string|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'company_ids' => 'required|array|min:1',
            'company_ids.*' => 'integer|exists:companies,id',
            'department_ids' => 'required|array|min:1',
            'department_ids.*' => 'integer|exists:departments,id',
            'channel_ids' => 'nullable|array',
            'channel_ids.*' => 'integer|exists:channels,id',
        ]);

        try {
            $admin = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'username' => $request->username,
                'password' => Hash::make($request->password),
                'phone' => $request->phone,
                'status' => 'active',
            ]);

            $admin->assignRole('admin');

            // Assign companies, departments, and channels
            $admin->syncCompanies($request->company_ids, Auth::id());
            $admin->syncDepartments($request->department_ids, Auth::id());

            if ($request->has('channel_ids') && !empty($request->channel_ids)) {
                $admin->syncChannels($request->channel_ids, Auth::id());
            }

            Log::info('Admin created with department-based access', [
                'admin_id' => $admin->id,
                'companies' => $request->company_ids,
                'departments' => $request->department_ids,
                'channels' => $request->channel_ids ?? [],
            ]);

            return redirect()->route('super-admin.users.index')
                            ->with('success', 'Admin created successfully with company, department, and channel access.');
        } catch (\Exception $e) {
            Log::error('Error creating admin: ' . $e->getMessage());
            return redirect()->back()
                            ->withInput()
                            ->with('error', 'Failed to create admin. Please try again.');
        }
    }

    /**
     * Show the form for creating a new agent under a specific admin.
     * UPDATED: Agent can only be assigned companies/departments/channels that the admin has access to
     */
    public function createAgent(User $admin)
    {
        // Ensure the user is an admin
        if (!$admin->hasRole('admin')) {
            abort(403, 'Unauthorized access.');
        }

        // Load admin's access data - these are the ONLY options available for the agent
        $admin->load(['companies:id,company_name', 'departments:id,department_name,company_id', 'channels:id,name,type,short_code']);

        // Get only the admin's companies, departments, and channels for selection
        $companies = $admin->companies;
        $departments = $admin->departments->load('company:id,company_name');
        $availableChannels = $admin->channels;

        return view('super-admin.users.create-agent', compact('admin', 'companies', 'departments', 'availableChannels'));
    }

    /**
     * Store a newly created agent under a specific admin.
     * UPDATED: Agent can only be assigned companies/departments/channels from admin's access
     */
    public function storeAgent(Request $request, User $admin)
    {
        // Ensure the user is an admin
        if (!$admin->hasRole('admin')) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'username' => 'required|string|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'company_ids' => 'required|array|min:1',
            'company_ids.*' => 'integer|exists:companies,id',
            'department_ids' => 'required|array|min:1',
            'department_ids.*' => 'integer|exists:departments,id',
            'channel_ids' => 'nullable|array',
            'channel_ids.*' => 'integer|exists:channels,id',
        ]);

        try {
            // Validate that selected items are within admin's access
            $adminCompanyIds = $admin->companies()->pluck('companies.id')->toArray();
            $adminDepartmentIds = $admin->departments()->pluck('departments.id')->toArray();
            $adminChannelIds = $admin->channels()->pluck('channels.id')->toArray();

            // Filter to only allow what admin has access to
            $validCompanyIds = array_intersect($request->company_ids, $adminCompanyIds);
            $validDepartmentIds = array_intersect($request->department_ids, $adminDepartmentIds);
            $validChannelIds = $request->channel_ids ? array_intersect($request->channel_ids, $adminChannelIds) : [];

            if (empty($validCompanyIds)) {
                return redirect()->back()->withInput()->with('error', 'Please select valid companies from the admin\'s access.');
            }
            if (empty($validDepartmentIds)) {
                return redirect()->back()->withInput()->with('error', 'Please select valid departments from the admin\'s access.');
            }

            $agent = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'username' => $request->username,
                'password' => Hash::make($request->password),
                'phone' => $request->phone,
                'status' => 'active',
                'admin_id' => $admin->id,
            ]);

            $agent->assignRole('agent');

            // Assign only validated companies, departments, and channels from admin's access
            $agent->syncCompanies($validCompanyIds, Auth::id());
            $agent->syncDepartments($validDepartmentIds, Auth::id());

            if (!empty($validChannelIds)) {
                $agent->syncChannels($validChannelIds, Auth::id());
            }

            Log::info('Agent created with access from admin\'s pool', [
                'agent_id' => $agent->id,
                'admin_id' => $admin->id,
                'companies' => $validCompanyIds,
                'departments' => $validDepartmentIds,
                'channels' => $validChannelIds,
            ]);

            return redirect()->route('super-admin.users.index')
                            ->with('success', 'Agent created successfully under ' . $admin->name . '.');
        } catch (\Exception $e) {
            Log::error('Error creating agent: ' . $e->getMessage());
            return redirect()->back()
                            ->withInput()
                            ->with('error', 'Failed to create agent. Please try again.');
        }
    }

    /**
     * Show the form for editing a user.
     * UPDATED: Both admins and agents now have company/department/channel selection
     */
    public function edit(User $user)
    {
        // Super Admin can edit any user (admin or agent)
        // Load user's current access data
        $user->load(['companies:id,company_name', 'departments:id,department_name,company_id', 'channels:id,name,type']);

        $companies = Company::orderBy('company_name')->get();
        $departments = Department::active()->with('company:id,company_name')->orderBy('department_name')->get();

        return view('super-admin.users.edit', compact('user', 'companies', 'departments'));
    }

    /**
     * Update the specified user.
     * UPDATED: Both admins and agents now have their own company/department/channel assignments
     */
    public function update(Request $request, User $user)
    {
        // Super Admin can update any user (admin or agent)
        $validationRules = [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'username' => 'required|string|max:255|unique:users,username,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'status' => 'required|in:active,inactive',
            'password' => 'nullable|string|min:8|confirmed',
            'channel_ids' => 'nullable|array',
            'channel_ids.*' => 'integer|exists:channels,id',
        ];

        // Both admins and agents require company/department selection
        if ($user->isAdmin() || $user->isAgent()) {
            $validationRules['company_ids'] = 'required|array|min:1';
            $validationRules['company_ids.*'] = 'integer|exists:companies,id';
            $validationRules['department_ids'] = 'required|array|min:1';
            $validationRules['department_ids.*'] = 'integer|exists:departments,id';
        }

        $request->validate($validationRules);

        try {
            $updateData = [
                'name' => $request->name,
                'email' => $request->email,
                'username' => $request->username,
                'phone' => $request->phone,
                'status' => $request->status,
            ];

            if ($request->filled('password')) {
                $updateData['password'] = Hash::make($request->password);
            }

            $user->update($updateData);

            // Update access assignments for both admins and agents
            if ($user->isAdmin() || $user->isAgent()) {
                $user->syncCompanies($request->company_ids ?? [], Auth::id());
                $user->syncDepartments($request->department_ids ?? [], Auth::id());
            }

            // Update channel access
            if ($request->has('channel_ids')) {
                $user->syncChannels($request->channel_ids ?? [], Auth::id());
            }

            Log::info('User updated with company/department/channel access', [
                'user_id' => $user->id,
                'is_admin' => $user->isAdmin(),
                'is_agent' => $user->isAgent(),
                'companies' => $request->company_ids ?? [],
                'departments' => $request->department_ids ?? [],
                'channels' => $request->channel_ids ?? [],
            ]);

            return redirect()->route('super-admin.users.index')
                            ->with('success', 'User updated successfully.');
        } catch (\Exception $e) {
            Log::error('Error updating user: ' . $e->getMessage());
            return redirect()->back()
                            ->withInput()
                            ->with('error', 'Failed to update user. Please try again.');
        }
    }

    /**
     * Remove the specified user.
     */
    public function destroy(User $user)
    {
        // Super Admin can delete any user (admin or agent)
        // No additional checks needed as middleware already ensures super_admin role

        // Prevent deleting super admin
        if ($user->hasRole('super_admin')) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Cannot delete super admin user.'
                ], 400);
            }
            return redirect()->route('super-admin.users.index')
                            ->with('error', 'Cannot delete super admin user.');
        }

        // If deleting an admin, reassign their agents or prevent deletion
        if ($user->hasRole('admin') && $user->agents()->count() > 0) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Cannot delete admin with existing agents. Please reassign agents first.'
                ], 400);
            }
            return redirect()->route('super-admin.users.index')
                            ->with('error', 'Cannot delete admin with existing agents. Please reassign agents first.');
        }

        // If deleting an agent, check if they own any conversations
        if ($user->hasRole('agent') && $user->ownedConversations()->count() > 0) {
            if (request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Cannot delete agent who owns conversations. Please transfer ownership of their conversations first.'
                ], 400);
            }
            return redirect()->route('super-admin.users.index')
                            ->with('error', 'Cannot delete agent who owns conversations. Please transfer ownership of their conversations first.');
        }

        $user->delete();

        if (request()->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully.'
            ]);
        }

        return redirect()->route('super-admin.users.index')
                        ->with('success', 'User deleted successfully.');
    }

    /**
     * Show form to reassign agents from one admin to another.
     */
    public function reassignAgents(User $admin)
    {
        // Ensure the admin belongs to the current super admin
        if ( !$admin->hasRole('admin')) {
            abort(403, 'Unauthorized access.');
        }

        $agents = $admin->agents;
        $otherAdmins = User::role('admin')->where('id', '!=', $admin->id)->get();

        return view('super-admin.users.reassign-agents', compact('admin', 'agents', 'otherAdmins'));
    }

    /**
     * Process agent reassignment.
     */
    public function processReassignment(Request $request, User $admin)
    {
        // Ensure the admin belongs to the current super admin
        if ( !$admin->hasRole('admin')) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'new_admin_id' => 'required|exists:users,id',
            'agent_ids' => 'required|array',
            'agent_ids.*' => 'exists:users,id',
        ]);

        $newAdmin = User::find($request->new_admin_id);

        // Ensure the new admin belongs to the current super admin
        if ( !$newAdmin->hasRole('admin')) {
            abort(403, 'Invalid target admin.');
        }

        // Reassign agents
        User::whereIn('id', $request->agent_ids)
            ->where('admin_id', $admin->id)
            ->update(['admin_id' => $newAdmin->id]);

        return redirect()->route('super-admin.users.index')
                        ->with('success', 'Agents reassigned successfully to ' . $newAdmin->name . '.');
    }
}
