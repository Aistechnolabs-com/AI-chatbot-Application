<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ActivityLogController extends Controller
{
    protected ActivityLogService $activityLogService;

    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }

    /**
     * Display activity logs for a specific module.
     */
    public function index(Request $request, string $module)
    {
        // Check permission for the specific module
        $permissionName = $this->getPermissionName($module);
        
        if (!auth()->user()->isSuperAdmin() && !auth()->user()->can($permissionName)) {
            abort(403, 'You do not have permission to view these activity logs.');
        }

        $logs = ActivityLog::query()
            ->forModule($module)
            ->dateRange($request->date_from, $request->date_to)
            ->when($request->action, fn($q) => $q->where('action', $request->action))
            ->when($request->user_id, fn($q) => $q->where('user_id', $request->user_id))
            ->when($request->entity_search, fn($q) => $q->where('entity_name', 'like', '%' . $request->entity_search . '%'))
            ->with('user:id,name')
            ->orderBy('created_at', 'desc')
            ->paginate(config('activity-log.per_page', 25));

        $moduleName = ActivityLog::getModules()[$module] ?? ucfirst($module);

        // Get filter options
        $actions = $this->getAvailableActions($module);
        $users = $this->getUsersWithActivity($module);

        return view('activity-logs.index', compact('logs', 'module', 'moduleName', 'actions', 'users'));
    }

    /**
     * Get available actions for a module.
     */
    protected function getAvailableActions(string $module): array
    {
        return ActivityLog::query()
            ->forModule($module)
            ->distinct()
            ->pluck('action')
            ->mapWithKeys(fn($action) => [$action => ActivityLog::getActionLabel($action)])
            ->toArray();
    }

    /**
     * Get users who have performed actions in a module.
     */
    protected function getUsersWithActivity(string $module): \Illuminate\Support\Collection
    {
        $userIds = ActivityLog::query()
            ->forModule($module)
            ->whereNotNull('user_id')
            ->distinct()
            ->pluck('user_id');

        return User::whereIn('id', $userIds)
            ->select('id', 'name')
            ->orderBy('name')
            ->get();
    }

    /**
     * Show detailed view of a single activity log.
     */
    public function show(ActivityLog $activityLog)
    {
        // Check permission for the module
        $permissionName = $this->getPermissionName($activityLog->module);
        
        if (!auth()->user()->isSuperAdmin() && !auth()->user()->can($permissionName)) {
            abort(403, 'You do not have permission to view this activity log.');
        }

        $moduleName = ActivityLog::getModules()[$activityLog->module] ?? ucfirst($activityLog->module);

        return view('activity-logs.show', compact('activityLog', 'moduleName'));
    }

    /**
     * Export logs to CSV.
     */
    public function exportCsv(Request $request, string $module)
    {
        // Check export permission
        if (!auth()->user()->isSuperAdmin() && !auth()->user()->can('export activity logs')) {
            abort(403, 'You do not have permission to export activity logs.');
        }

        // Also check module permission
        $permissionName = $this->getPermissionName($module);
        if (!auth()->user()->isSuperAdmin() && !auth()->user()->can($permissionName)) {
            abort(403, 'You do not have permission to view these activity logs.');
        }

        $logs = ActivityLog::query()
            ->forModule($module)
            ->dateRange($request->date_from, $request->date_to)
            ->when($request->action, fn($q) => $q->where('action', $request->action))
            ->when($request->user_id, fn($q) => $q->where('user_id', $request->user_id))
            ->when($request->entity_search, fn($q) => $q->where('entity_name', 'like', '%' . $request->entity_search . '%'))
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->activityLogService->exportToCsv($logs, $module);
    }

    /**
     * Export logs to PDF.
     */
    public function exportPdf(Request $request, string $module)
    {
        // Check export permission
        if (!auth()->user()->isSuperAdmin() && !auth()->user()->can('export activity logs')) {
            abort(403, 'You do not have permission to export activity logs.');
        }

        // Also check module permission
        $permissionName = $this->getPermissionName($module);
        if (!auth()->user()->isSuperAdmin() && !auth()->user()->can($permissionName)) {
            abort(403, 'You do not have permission to view these activity logs.');
        }

        $logs = ActivityLog::query()
            ->forModule($module)
            ->dateRange($request->date_from, $request->date_to)
            ->when($request->action, fn($q) => $q->where('action', $request->action))
            ->when($request->user_id, fn($q) => $q->where('user_id', $request->user_id))
            ->when($request->entity_search, fn($q) => $q->where('entity_name', 'like', '%' . $request->entity_search . '%'))
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->activityLogService->exportToPdf($logs, $module);
    }

    /**
     * Cleanup old activity logs.
     * Only super_admin can cleanup logs.
     */
    public function cleanup(Request $request)
    {
        // Only super_admin can cleanup logs
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Only Super Admin can cleanup activity logs.');
        }

        $days = config('activity-log.retention_days', 60);
        $deletedCount = $this->activityLogService->cleanupOldLogs($days);

        return back()->with('success', "Successfully deleted {$deletedCount} activity logs older than {$days} days.");
    }

    /**
     * Get the permission name for a module.
     */
    protected function getPermissionName(string $module): string
    {
        $moduleToPermission = [
            'users' => 'view user activity logs',
            'departments' => 'view department activity logs',
            'companies' => 'view company activity logs',
            'tags' => 'view tag activity logs',
            'labels' => 'view label activity logs',
            'roles' => 'view role activity logs',
            'clients' => 'view client activity logs',
            'meetings' => 'view meeting activity logs',
            'channels' => 'view channel activity logs',
            'conversations' => 'view conversation activity logs',
        ];

        return $moduleToPermission[$module] ?? "view {$module} activity logs";
    }
}

