<?php

namespace App\Http\Controllers;

use App\Models\Label;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class LabelController extends Controller
{
    private const CACHE_TTL_SECONDS = 300;
    private const CACHE_VERSION_KEY = 'labels.cache_version';

    /**
     * Display a listing of labels accessible by the current user.
     * UPDATED: Filter based on user's department access (using departments pivot table)
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Get labels accessible by this user (global + their individual labels)
        $query = Label::accessibleByUser($user)
            ->with(['creator', 'updater', 'departments']);

        // Filter labels by user's accessible departments (unless super_admin)
        if (!$user->hasRole('super_admin')) {
            $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
            $query->where(function($q) use ($userDepartmentIds, $user) {
                // Labels that have at least one department matching user's departments
                $q->whereHas('departments', function($dq) use ($userDepartmentIds) {
                    $dq->whereIn('departments.id', $userDepartmentIds);
                })
                // OR labels with NO departments (old labels or global without department)
                ->orWhereDoesntHave('departments')
                // OR individual labels created by this user
                ->orWhere(function($sq) use ($user) {
                    $sq->where('is_global', false)
                       ->where('created_by', $user->id);
                });
            });
        }

        // Filter by type if requested
        if ($request->filled('type')) {
            if ($request->type === 'global') {
                $query->global();
            } elseif ($request->type === 'individual') {
                $query->individual();
            }
        }

        // Filter by department (using pivot table)
        $departmentId = $request->get('department_id');
        if ($departmentId && $departmentId !== 'all') {
            $query->whereHas('departments', function($q) use ($departmentId) {
                $q->where('departments.id', $departmentId);
            });
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $labels = $query->ordered()->paginate(15);

        // Statistics - Optimized: Single query with conditional aggregation
        $stats = Cache::remember(
            $this->labelsCacheKey("stats.user.{$user->id}"),
            self::CACHE_TTL_SECONDS,
            function () use ($user) {
                $baseQuery = Label::accessibleByUser($user);
                
                // Apply department filter for non-super-admins
                if (!$user->hasRole('super_admin')) {
                    $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
                    $baseQuery->where(function($q) use ($userDepartmentIds, $user) {
                        // Labels that have at least one department matching user's departments
                        $q->whereHas('departments', function($dq) use ($userDepartmentIds) {
                            $dq->whereIn('departments.id', $userDepartmentIds);
                        })
                        // OR labels with NO departments
                        ->orWhereDoesntHave('departments')
                        // OR individual labels created by this user
                        ->orWhere(function($sq) use ($user) {
                            $sq->where('is_global', false)
                               ->where('created_by', $user->id);
                        });
                    });
                }

                $stats = $baseQuery
                    ->selectRaw('
                        COUNT(*) as total,
                        SUM(CASE WHEN is_global = 1 THEN 1 ELSE 0 END) as global,
                        SUM(CASE WHEN is_global = 0 THEN 1 ELSE 0 END) as individual,
                        SUM(CASE WHEN created_by = ? THEN 1 ELSE 0 END) as my_labels
                    ', [$user->id])
                    ->first();

                return [
                    'total' => (int) $stats->total,
                    'global' => (int) $stats->global,
                    'individual' => (int) $stats->individual,
                    'my_labels' => (int) $stats->my_labels,
                ];
            }
        );

        // Get only departments the user has access to
        if ($user->hasRole('super_admin')) {
            $departments = Department::active()->orderBy('department_name')->get();
        } else {
            $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
            $departments = Department::active()->whereIn('id', $userDepartmentIds)->orderBy('department_name')->get();
        }

        return view('labels.index', compact('labels', 'stats', 'departments', 'departmentId'));
    }

    /**
     * Show the form for creating a new label.
     * UPDATED: Only show departments the user has access to
     */
    public function create()
    {
        $user = Auth::user();
        if (!$user->can('create labels')) {
            abort(403, 'You do not have permission to create labels.');
        }
        
        // Get only departments the user has access to
        if ($user->hasRole('super_admin')) {
            $departments = Department::active()->get();
        } else {
            $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
            $departments = Department::active()->whereIn('id', $userDepartmentIds)->get();
        }
        
        return view('labels.create', compact('departments'));
    }

    /**
     * Store a newly created label in storage.
     * UPDATED: Validate user has access to selected departments (multiple)
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user->can('create labels')) {
            abort(403, 'You do not have permission to create labels.');
        }
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'color' => 'required|string|max:7',
            'description' => 'nullable|string|max:1000',
            'is_global' => 'required|boolean',
            'department_ids' => 'required|array|min:1',
            'department_ids.*' => 'exists:departments,id',
        ], [
            'department_ids.required' => 'Please select at least one department.',
            'department_ids.min' => 'Please select at least one department.',
        ]);
        
        // Validate user has access to all selected departments
        if (!$user->hasRole('super_admin')) {
            $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
            $invalidDepartments = array_diff($request->department_ids, $userDepartmentIds);
            if (!empty($invalidDepartments)) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'You do not have access to one or more selected departments.');
            }
        }

        // Remove department_ids from validated data (will be attached separately)
        $labelData = collect($validated)->except('department_ids')->toArray();
        $labelData['created_by'] = Auth::id();
        $labelData['is_active'] = true;

        $label = Label::create($labelData);
        
        // Attach departments to label
        $label->departments()->attach($request->department_ids);

        $this->invalidateLabelsCache();

        Log::info('Label created', [
            'label_id' => $label->id,
            'name' => $label->name,
            'type' => $label->type,
            'departments' => $request->department_ids,
            'created_by' => Auth::user()->name,
        ]);

        return redirect()->route('crm.labels.index')
            ->with('success', 'Label created successfully!');
    }

    /**
     * Display the specified label.
     * UPDATED: Check department access
     */
    public function show(Label $label)
    {
        $user = Auth::user();

        // Check if user has access to this label
        if (!$label->isVisibleTo($user)) {
            abort(403, 'Unauthorized access to this label.');
        }
        
        // Check department access for non-super-admins
        if (!$user->hasRole('super_admin') && $label->department_id) {
            $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
            if (!in_array($label->department_id, $userDepartmentIds) && !$label->is_global) {
                abort(403, 'You do not have access to this label.');
            }
        }

        $label->load([
            'creator',
            'updater',
            'conversations' => function ($query) {
                $query->latest()
                    ->limit(10)
                    ->with('client:id,name,email'); // Eager load client to prevent N+1
            }
        ]);

        return view('labels.show', compact('label'));
    }

    /**
     * Show the form for editing the specified label.
     * UPDATED: Only show departments the user has access to (multiple departments support)
     */
    public function edit(Label $label)
    {
        $user = Auth::user();

        // Only the creator or super admin can edit the label
        if ($label->created_by !== $user->id && !$user->isSuperAdmin()) {
            abort(403, 'You can only edit labels you created.');
        }
        
        // Load label's departments
        $label->load('departments');
        $labelDepartmentIds = $label->departments->pluck('id')->toArray();
        
        // Check if user has access to at least one of this label's departments
        if (!$user->hasRole('super_admin') && !empty($labelDepartmentIds)) {
            $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
            $hasAccess = !empty(array_intersect($labelDepartmentIds, $userDepartmentIds));
            if (!$hasAccess) {
                abort(403, 'You do not have access to edit this label.');
            }
        }

        // Get only departments the user has access to
        if ($user->hasRole('super_admin')) {
            $departments = Department::active()->orderBy('department_name')->get();
        } else {
            $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
            $departments = Department::active()->whereIn('id', $userDepartmentIds)->orderBy('department_name')->get();
            
            // Include label's current departments even if user doesn't have access (for display)
            $missingDepts = array_diff($labelDepartmentIds, $userDepartmentIds);
            if (!empty($missingDepts)) {
                $additionalDepts = Department::whereIn('id', $missingDepts)->get();
                $departments = $departments->merge($additionalDepts);
            }
        }
        
        return view('labels.edit', compact('label', 'departments'));
    }

    /**
     * Update the specified label in storage.
     * UPDATED: Validate user has access to selected departments (multiple)
     */
    public function update(Request $request, Label $label)
    {
        $user = Auth::user();

        // Only the creator or super admin can update the label
        if ($label->created_by !== $user->id && !$user->isSuperAdmin()) {
            abort(403, 'You can only update labels you created.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'color' => 'required|string|max:7',
            'description' => 'nullable|string|max:1000',
            'is_global' => 'required|boolean',
            'is_active' => 'boolean',
            'department_ids' => 'required|array|min:1',
            'department_ids.*' => 'exists:departments,id',
        ], [
            'department_ids.required' => 'Please select at least one department.',
            'department_ids.min' => 'Please select at least one department.',
        ]);
        
        // Validate user has access to all selected departments
        if (!$user->hasRole('super_admin')) {
            $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
            $invalidDepartments = array_diff($request->department_ids, $userDepartmentIds);
            if (!empty($invalidDepartments)) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'You do not have access to one or more selected departments.');
            }
        }

        // Remove department_ids from validated data (will be synced separately)
        $labelData = collect($validated)->except('department_ids')->toArray();
        $labelData['updated_by'] = $user->id;

        $label->update($labelData);
        
        // Sync departments
        $label->departments()->sync($request->department_ids);

        $this->invalidateLabelsCache();

        Log::info('Label updated', [
            'label_id' => $label->id,
            'name' => $label->name,
            'departments' => $request->department_ids,
            'updated_by' => $user->name,
        ]);

        return redirect()->route('crm.labels.index')
            ->with('success', 'Label updated successfully!');
    }

    /**
     * Remove the specified label from storage.
     */
    /**
     * UPDATED: Check department access before deletion
     */
    public function destroy(Label $label)
    {
        $user = Auth::user();

        // Only the creator or super admin can delete the label
        if ($label->created_by !== $user->id && !$user->isSuperAdmin()) {
            abort(403, 'You can only delete labels you created.');
        }
        
        // Check department access for non-super-admins
        if (!$user->hasRole('super_admin') && $label->department_id) {
            $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
            if (!in_array($label->department_id, $userDepartmentIds)) {
                abort(403, 'You do not have access to this label.');
            }
        }

        $labelName = $label->name;
        $label->delete();

        $this->invalidateLabelsCache();

        Log::info('Label deleted', [
            'label_name' => $labelName,
            'deleted_by' => $user->name,
        ]);

        return redirect()->route('crm.labels.index')
            ->with('success', 'Label deleted successfully!');
    }

    /**
     * Toggle the active status of a label.
     */
    /**
     * UPDATED: Check department access before toggling status
     */
    public function toggleStatus(Label $label)
    {
        $user = Auth::user();

        // Only the creator or super admin can toggle status
        if ($label->created_by !== $user->id && !$user->isSuperAdmin()) {
            abort(403, 'You can only toggle labels you created.');
        }
        
        // Check department access for non-super-admins
        if (!$user->hasRole('super_admin') && $label->department_id) {
            $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
            if (!in_array($label->department_id, $userDepartmentIds)) {
                abort(403, 'You do not have access to this label.');
            }
        }

        $label->update([
            'is_active' => !$label->is_active,
            'updated_by' => $user->id,
        ]);

        $this->invalidateLabelsCache();

        $status = $label->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Label {$status} successfully!");
    }

    /**
     * Get labels for API (used in conversation interface).
     * UPDATED: Filter by user's department access using many-to-many relationship
     * 
     * Logic:
     * - Super Admin: sees ALL active labels
     * - Other users:
     *   - Individual labels (is_global=false): Only if created by this user
     *   - Global labels (is_global=true): Only if label has at least one department 
     *     that the user has access to (via department_label pivot table)
     */
    public function getForConversation(Request $request)
    {
        $user = Auth::user();

        // Cache labels for 5 minutes since they don't change frequently
        $cacheKey = $this->labelsCacheKey("conversation.user.{$user->id}.v2");
        
        $labels = Cache::remember(
            $cacheKey,
            self::CACHE_TTL_SECONDS,
            function () use ($user) {
                $query = Label::active()->with('departments:id,department_name');
                
                // Super Admin sees all labels
                if ($user->hasRole('super_admin')) {
                    return $query->orderBy('name')
                        ->get(['id', 'name', 'color', 'is_global', 'created_by', 'department_id']);
                }
                
                // Get user's accessible department IDs
                $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
                
                // Filter labels based on visibility rules
                $query->where(function($q) use ($userDepartmentIds, $user) {
                    // 1. Individual labels: Show only if created by this user
                    $q->where(function($sq) use ($user) {
                        $sq->where('is_global', false)
                           ->where('created_by', $user->id);
                    })
                    // 2. Global labels: Show only if label has at least one department 
                    //    that matches user's departments (using department_label pivot)
                    ->orWhere(function($sq) use ($userDepartmentIds) {
                        $sq->where('is_global', true)
                           ->whereHas('departments', function($dq) use ($userDepartmentIds) {
                               $dq->whereIn('departments.id', $userDepartmentIds);
                           });
                    });
                });
                
                return $query->orderBy('name')
                    ->get(['id', 'name', 'color', 'is_global', 'created_by', 'department_id']);
            }
        );

        return response()->json([
            'success' => true,
            'available_labels' => $labels,
        ]);
    }

    /**
     * Assign a label to a conversation.
     */
    /**
     * UPDATED: Check department access before assigning
     */
    public function assignToConversation(Request $request)
    {
        $validated = $request->validate([
            'conversation_id' => 'required|exists:conversations,id',
            'label_id' => 'required|exists:labels,id',
        ]);

        $user = Auth::user();

        // Optimize: Only select needed columns
        $label = Label::select('id', 'name', 'is_global', 'created_by', 'department_id')
            ->findOrFail($validated['label_id']);

        // Check if user has access to this label
        if (!$label->isVisibleTo($user)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have access to this label.',
            ], 403);
        }
        
        // Check department access for non-super-admins
        if (!$user->hasRole('super_admin') && $label->department_id && !$label->is_global) {
            $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
            if (!in_array($label->department_id, $userDepartmentIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have access to this label.',
                ], 403);
            }
        }

        $conversation = \App\Models\Conversation::findOrFail($validated['conversation_id']);

        // Check if already assigned - use exists() for better performance
        if ($conversation->labels()->where('label_id', $label->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Label already assigned to this conversation.',
            ], 400);
        }

        // Assign the label
        $conversation->labels()->attach($label->id, [
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        // Increment usage count (using increment for atomic operation)
        $label->increment('usage_count');

        // Clear cache when label is assigned
        $this->invalidateLabelsCache();

        Log::info('Label assigned to conversation', [
            'label_id' => $label->id,
            'label_name' => $label->name,
            'conversation_id' => $conversation->id,
            'assigned_by' => $user->name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Label assigned successfully!',
            'label' => $label,
        ]);
    }

    /**
     * Remove a label from a conversation.
     */
    /**
     * UPDATED: Check department access before removing
     */
    public function removeFromConversation(Request $request)
    {
        $validated = $request->validate([
            'conversation_id' => 'required|exists:conversations,id',
            'label_id' => 'required|exists:labels,id',
        ]);

        $user = Auth::user();

        // Optimize: Only select needed columns
        $label = Label::select('id', 'name', 'usage_count', 'is_global', 'created_by', 'department_id')
            ->findOrFail($validated['label_id']);

        // Check if user has access to this label
        if (!$label->isVisibleTo($user)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have access to this label.',
            ], 403);
        }
        
        // Check department access for non-super-admins
        if (!$user->hasRole('super_admin') && $label->department_id && !$label->is_global) {
            $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
            if (!in_array($label->department_id, $userDepartmentIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have access to this label.',
                ], 403);
            }
        }

        $conversation = \App\Models\Conversation::findOrFail($validated['conversation_id']);

        // Remove the label
        $conversation->labels()->detach($label->id);

        // Decrement usage count (using decrement for atomic operation)
        if ($label->usage_count > 0) {
            $label->decrement('usage_count');
        }

        // Clear cache when label is removed
        $this->invalidateLabelsCache();

        Log::info('Label removed from conversation', [
            'label_id' => $label->id,
            'label_name' => $label->name,
            'conversation_id' => $conversation->id,
            'removed_by' => $user->name,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Label removed successfully!',
        ]);
    }

    /**
     * Build a versioned cache key to make cache invalidation O(1).
     */
    private function labelsCacheKey(string $suffix): string
    {
        $version = Cache::get(self::CACHE_VERSION_KEY, 1);

        return "labels.v{$version}.{$suffix}";
    }

    /**
     * Bump version to invalidate all label-related caches without tag support.
     */
    private function invalidateLabelsCache(): void
    {
        if (!Cache::has(self::CACHE_VERSION_KEY)) {
            Cache::forever(self::CACHE_VERSION_KEY, 1);
        }

        Cache::increment(self::CACHE_VERSION_KEY);
    }
}
