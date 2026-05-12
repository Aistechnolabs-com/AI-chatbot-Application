<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Controller for managing user access API endpoints.
 * Provides cascading dropdown data for Company -> Department -> Channel selection.
 * NEW: Department-based channel access system
 */
class UserAccessController extends Controller
{
    /**
     * Get all companies (for SuperAdmin).
     * Used in user creation forms.
     */
    public function getCompanies(): JsonResponse
    {
        $companies = Company::orderBy('company_name')
            ->select('id', 'company_name')
            ->get();

        return response()->json([
            'success' => true,
            'companies' => $companies,
        ]);
    }

    /**
     * Get departments filtered by company IDs.
     * Used for cascading dropdown: after selecting companies, show relevant departments.
     */
    public function getDepartmentsByCompanies(Request $request): JsonResponse
    {
        $request->validate([
            'company_ids' => 'required|array',
            'company_ids.*' => 'integer|exists:companies,id',
        ]);

        $departments = Department::whereIn('company_id', $request->company_ids)
            ->where('is_active', true)
            ->orderBy('department_name')
            ->select('id', 'department_name', 'company_id')
            ->with('company:id,company_name')
            ->get();

        return response()->json([
            'success' => true,
            'departments' => $departments,
        ]);
    }

    /**
     * Get channels filtered by department IDs.
     * Used for cascading dropdown: after selecting departments, show relevant channels.
     */
    public function getChannelsByDepartments(Request $request): JsonResponse
    {
        $request->validate([
            'department_ids' => 'required|array',
            'department_ids.*' => 'integer|exists:departments,id',
        ]);

        // Get channels that are assigned to these departments (via department_channels pivot)
        $channels = Channel::whereHas('departments', function ($query) use ($request) {
            $query->whereIn('departments.id', $request->department_ids);
        })
            ->where('is_active', true)
            ->orderBy('name')
            ->select('id', 'name', 'type', 'short_code')
            ->with(['departments:id,department_name'])
            ->get();

        return response()->json([
            'success' => true,
            'channels' => $channels,
        ]);
    }

    /**
     * Get all data for a user (for edit forms).
     * Returns user's assigned companies, departments, and channels.
     */
    public function getUserAccessData(User $user): JsonResponse
    {
        $user->load(['companies:id,company_name', 'departments:id,department_name,company_id', 'channels:id,name,type']);

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'companies' => $user->companies->pluck('id'),
                'departments' => $user->departments->pluck('id'),
                'channels' => $user->channels->pluck('id'),
            ],
            'companies' => $user->companies,
            'departments' => $user->departments,
            'channels' => $user->channels,
        ]);
    }

    /**
     * Get accessible data for Admin creating agents.
     * Returns admin's own companies, departments, and assignable channels.
     */
    public function getAdminAccessData(): JsonResponse
    {
        $admin = Auth::user();

        if (!$admin->isAdmin() && !$admin->isSuperAdmin()) {
            return response()->json([
                'success' => false,
                'error' => 'Unauthorized',
            ], 403);
        }

        // For Admin: return their assigned companies, departments, and channels
        $companies = $admin->companies()->select('companies.id', 'company_name')->get();
        $departments = $admin->departments()->select('departments.id', 'department_name', 'company_id')->get();
        $channels = $admin->channels()->select('channels.id', 'name', 'type', 'short_code')->get();

        return response()->json([
            'success' => true,
            'companies' => $companies,
            'departments' => $departments,
            'channels' => $channels,
        ]);
    }

    /**
     * Get channels available for assignment (for admin creating/editing agents).
     * Returns channels from admin's departments that the admin has access to.
     */
    public function getAssignableChannels(Request $request): JsonResponse
    {
        $user = Auth::user();

        if (!$user->isAdmin() && !$user->isSuperAdmin()) {
            return response()->json([
                'success' => false,
                'error' => 'Unauthorized',
            ], 403);
        }

        // For SuperAdmin, return all channels from specified departments
        // For Admin, return only channels they have access to
        $departmentIds = $request->input('department_ids', []);

        if (empty($departmentIds)) {
            // Use admin's own departments if not specified
            $departmentIds = $user->departments()->pluck('departments.id')->toArray();
        }

        if ($user->isSuperAdmin()) {
            // SuperAdmin can assign any channel from the specified departments
            $channels = Channel::whereHas('departments', function ($query) use ($departmentIds) {
                $query->whereIn('departments.id', $departmentIds);
            })
                ->where('is_active', true)
                ->orderBy('name')
                ->select('id', 'name', 'type', 'short_code')
                ->get();
        } else {
            // Admin can only assign channels they have access to
            $adminChannelIds = $user->channels()->pluck('channels.id')->toArray();
            
            $channels = Channel::whereIn('id', $adminChannelIds)
                ->whereHas('departments', function ($query) use ($departmentIds) {
                    $query->whereIn('departments.id', $departmentIds);
                })
                ->where('is_active', true)
                ->orderBy('name')
                ->select('id', 'name', 'type', 'short_code')
                ->get();
        }

        return response()->json([
            'success' => true,
            'channels' => $channels,
        ]);
    }

    /**
     * Get all channels for a department (for channel management).
     * Used to assign channels to departments.
     */
    public function getChannelsForDepartment(Department $department): JsonResponse
    {
        $assignedChannels = $department->accessibleChannels()
            ->select('channels.id', 'name', 'type', 'short_code')
            ->get();

        $allChannels = Channel::where('is_active', true)
            ->orderBy('name')
            ->select('id', 'name', 'type', 'short_code')
            ->get();

        return response()->json([
            'success' => true,
            'assigned_channels' => $assignedChannels,
            'all_channels' => $allChannels,
        ]);
    }

    /**
     * Update department's channel assignments.
     */
    public function updateDepartmentChannels(Request $request, Department $department): JsonResponse
    {
        $request->validate([
            'channel_ids' => 'array',
            'channel_ids.*' => 'integer|exists:channels,id',
        ]);

        $department->syncChannels($request->channel_ids ?? [], Auth::id());

        return response()->json([
            'success' => true,
            'message' => 'Department channels updated successfully.',
        ]);
    }
}

