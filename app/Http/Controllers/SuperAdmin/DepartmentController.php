<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Models\Channel;
use App\Models\Company;
use App\Models\Department;
use App\Services\LeadIdService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class DepartmentController extends Controller
{
    /**
     * Display a listing of departments.
     * NEW: Now includes channel and user counts
     */
    public function index(Request $request)
    {
        $query = Department::with(['company', 'creator'])
            ->withCount(['accessibleChannels', 'users']);

        // Filter by company if requested
        if ($request->has('company_id') && $request->company_id) {
            $query->byCompany($request->company_id);
        }

        // Search functionality
        if ($request->has('search') && $request->search) {
            $query->search($request->search);
        }

        // Filter by status
        if ($request->has('status')) {
            if ($request->status === 'active') {
                $query->active();
            } elseif ($request->status === 'inactive') {
                $query->inactive();
            }
        }

        $departments = $query->orderBy('created_at', 'desc')->paginate(15);
        $companies = Company::orderBy('company_name')->get();

        return view('super-admin.departments.index', compact('departments', 'companies'));
    }

    /**
     * Show the form for creating a new department.
     */
    public function create()
    {
        $companies = Company::orderBy('company_name')->get();
        return view('super-admin.departments.create', compact('companies'));
    }

    /**
     * Store a newly created department in storage.
     */
    public function store(StoreDepartmentRequest $request)
    {
        try {
            // Validate unique lead_id_prefix if provided
            if ($request->filled('lead_id_prefix')) {
                $leadIdService = new LeadIdService();
                $prefix = strtoupper(trim($request->lead_id_prefix));
                
                if (!$leadIdService->isPrefixUnique($prefix)) {
                    return redirect()->back()
                        ->withInput()
                        ->with('error', 'Lead ID Prefix must be unique. This prefix is already used by another department.');
                }
            }

            Department::create([
                'department_name' => $request->department_name,
                'lead_id_prefix' => $request->filled('lead_id_prefix') ? strtoupper(trim($request->lead_id_prefix)) : null,
                'company_id' => $request->company_id,
                'description' => $request->description,
                'is_active' => $request->has('is_active') ? true : false,
                'created_by' => auth()->id(),
            ]);

            return redirect()->route('super-admin.departments.index')
                ->with('success', 'Department created successfully.');
        } catch (\Exception $e) {
            Log::error('Error creating department: ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to create department. Please try again.');
        }
    }

    /**
     * Display the specified department.
     * NEW: Now includes accessible channels and users
     */
    public function show(Department $department)
    {
        $department->load(['company', 'creator', 'clients', 'meetings', 'accessibleChannels', 'users']);

        return view('super-admin.departments.show', compact('department'));
    }

    /**
     * Show the form for editing the specified department.
     * NEW: Now includes channel assignments
     */
    public function edit(Department $department)
    {
        $department->load(['accessibleChannels']);
        $companies = Company::orderBy('company_name')->get();
        $allChannels = Channel::active()->orderBy('name')->get();
        
        return view('super-admin.departments.edit', compact('department', 'companies', 'allChannels'));
    }

    /**
     * Update the specified department in storage.
     * NEW: Now handles channel assignments (many-to-many) and lead_id_prefix
     */
    public function update(UpdateDepartmentRequest $request, Department $department)
    {
        try {
            // Validate unique lead_id_prefix if provided
            if ($request->filled('lead_id_prefix')) {
                $leadIdService = new LeadIdService();
                $prefix = strtoupper(trim($request->lead_id_prefix));
                
                if (!$leadIdService->isPrefixUnique($prefix, $department->id)) {
                    return redirect()->back()
                        ->withInput()
                        ->with('error', 'Lead ID Prefix must be unique. This prefix is already used by another department.');
                }
            }

            $department->update([
                'department_name' => $request->department_name,
                'lead_id_prefix' => $request->filled('lead_id_prefix') ? strtoupper(trim($request->lead_id_prefix)) : null,
                'company_id' => $request->company_id,
                'description' => $request->description,
                'is_active' => $request->has('is_active') ? true : false,
            ]);

            // Sync channel assignments if provided
            if ($request->has('channel_ids')) {
                $department->syncChannels($request->channel_ids ?? [], Auth::id());
                Log::info('Department channels synced', [
                    'department_id' => $department->id,
                    'channel_ids' => $request->channel_ids ?? [],
                ]);
            }

            return redirect()->route('super-admin.departments.index')
                ->with('success', 'Department updated successfully.');
        } catch (\Exception $e) {
            Log::error('Error updating department: ' . $e->getMessage());
            return redirect()->back()
                ->withInput()
                ->with('error', 'Failed to update department. Please try again.');
        }
    }

    /**
     * Soft delete the specified department.
     */
    public function destroy(Department $department)
    {
        try {
            // Check if department has associated records
            $clientsCount = $department->clients()->count();
            $meetingsCount = $department->meetings()->count();
            $channelsCount = $department->channels()->count();

            if ($clientsCount > 0 || $meetingsCount > 0 || $channelsCount > 0) {
                return redirect()->back()
                    ->with('error', "Cannot delete department. It has {$clientsCount} clients, {$meetingsCount} meetings, and {$channelsCount} channels associated with it.");
            }

            $department->delete();

            return redirect()->route('super-admin.departments.index')
                ->with('success', 'Department deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Error deleting department: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Failed to delete department. Please try again.');
        }
    }

    /**
     * Restore a soft-deleted department.
     */
    public function restore($id)
    {
        try {
            $department = Department::onlyTrashed()->findOrFail($id);
            $department->restore();

            return redirect()->route('super-admin.departments.index')
                ->with('success', 'Department restored successfully.');
        } catch (\Exception $e) {
            Log::error('Error restoring department: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Failed to restore department. Please try again.');
        }
    }

    /**
     * Permanently delete a soft-deleted department.
     */
    public function forceDelete($id)
    {
        try {
            $department = Department::onlyTrashed()->findOrFail($id);
            $department->forceDelete();

            return redirect()->route('super-admin.departments.index', ['show_deleted' => true])
                ->with('success', 'Department permanently deleted.');
        } catch (\Exception $e) {
            Log::error('Error permanently deleting department: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Failed to permanently delete department. Please try again.');
        }
    }
}
