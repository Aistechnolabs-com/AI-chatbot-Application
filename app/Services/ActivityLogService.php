<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;

class ActivityLogService
{
    /**
     * Fields that should never be logged.
     */
    protected array $globalExcludedFields = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'api_token',
        'email_verified_at',
    ];

    /**
     * Log an activity.
     */
    public function log(
        string $module,
        string $action,
        ?Model $entity = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $description = null,
        ?array $excludedFields = []
    ): ?ActivityLog {
        try {
            $user = Auth::user();
            
            // Filter out excluded fields
            $allExcludedFields = array_merge($this->globalExcludedFields, $excludedFields);
            $oldValues = $this->filterExcludedFields($oldValues, $allExcludedFields);
            $newValues = $this->filterExcludedFields($newValues, $allExcludedFields);
            
            // Get changed fields
            $changedFields = $this->getChangedFields($oldValues ?? [], $newValues ?? []);
            
            // Generate description if not provided
            if (!$description && $entity) {
                $description = $this->generateDescription(
                    $action,
                    $this->getEntityName($entity),
                    $changedFields
                );
            }

            return ActivityLog::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name ?? 'System',
                'user_role' => $user?->roles->first()?->name ?? null,
                'module' => $module,
                'entity_type' => $entity ? get_class($entity) : null,
                'entity_id' => $entity?->id,
                'entity_name' => $entity ? $this->getEntityName($entity) : null,
                'action' => $action,
                'description' => $description,
                'old_values' => !empty($oldValues) ? $oldValues : null,
                'new_values' => !empty($newValues) ? $newValues : null,
                'changed_fields' => !empty($changedFields) ? $changedFields : null,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create activity log', [
                'error' => $e->getMessage(),
                'module' => $module,
                'action' => $action,
            ]);
            return null;
        }
    }

    /**
     * Log a custom activity without a model.
     */
    public function logCustom(
        string $module,
        string $action,
        string $description,
        ?string $entityName = null,
        ?array $metadata = null
    ): ?ActivityLog {
        try {
            $user = Auth::user();

            return ActivityLog::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name ?? 'System',
                'user_role' => $user?->roles->first()?->name ?? null,
                'module' => $module,
                'entity_type' => null,
                'entity_id' => null,
                'entity_name' => $entityName,
                'action' => $action,
                'description' => $description,
                'old_values' => null,
                'new_values' => $metadata,
                'changed_fields' => null,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create custom activity log', [
                'error' => $e->getMessage(),
                'module' => $module,
                'action' => $action,
            ]);
            return null;
        }
    }

    /**
     * Filter out excluded fields from values array.
     */
    protected function filterExcludedFields(?array $values, array $excludedFields): ?array
    {
        if (empty($values)) {
            return $values;
        }

        return array_diff_key($values, array_flip($excludedFields));
    }

    /**
     * Get the list of changed fields between old and new values.
     */
    public function getChangedFields(array $old, array $new): array
    {
        $changedFields = [];

        // For created action, all new fields are "changed"
        if (empty($old) && !empty($new)) {
            return array_keys($new);
        }

        // For deleted action, all old fields are "changed"
        if (!empty($old) && empty($new)) {
            return array_keys($old);
        }

        // For updated action, compare old and new
        $allFields = array_unique(array_merge(array_keys($old), array_keys($new)));
        
        foreach ($allFields as $field) {
            $oldValue = $old[$field] ?? null;
            $newValue = $new[$field] ?? null;
            
            // Skip timestamps that change on every update
            if (in_array($field, ['updated_at', 'created_at'])) {
                continue;
            }

            if ($oldValue !== $newValue) {
                $changedFields[] = $field;
            }
        }

        return $changedFields;
    }

    /**
     * Get entity name for display.
     */
    protected function getEntityName(Model $entity): string
    {
        // Try common name attributes
        $nameAttributes = ['name', 'title', 'subject', 'company_name', 'email'];
        
        foreach ($nameAttributes as $attribute) {
            if (!empty($entity->{$attribute})) {
                return $entity->{$attribute};
            }
        }

        // Fallback to model class name + ID
        return class_basename($entity) . ' #' . $entity->id;
    }

    /**
     * Generate a human-readable description.
     */
    public function generateDescription(string $action, string $entityName, array $changedFields): string
    {
        $actionLabel = ActivityLog::getActionLabel($action);
        
        if ($action === ActivityLog::ACTION_CREATED) {
            return "{$actionLabel}: '{$entityName}'";
        }
        
        if ($action === ActivityLog::ACTION_DELETED) {
            return "{$actionLabel}: '{$entityName}'";
        }
        
        if ($action === ActivityLog::ACTION_UPDATED && !empty($changedFields)) {
            $fieldCount = count($changedFields);
            if ($fieldCount <= 3) {
                $fieldNames = array_map(fn($f) => ucwords(str_replace('_', ' ', $f)), $changedFields);
                return "{$actionLabel}: '{$entityName}' - Changed " . implode(', ', $fieldNames);
            }
            return "{$actionLabel}: '{$entityName}' - Changed {$fieldCount} fields";
        }

        return "{$actionLabel}: '{$entityName}'";
    }

    /**
     * Cleanup logs older than specified days.
     */
    public function cleanupOldLogs(int $days = 60): int
    {
        $cutoffDate = now()->subDays($days);
        
        $count = ActivityLog::where('created_at', '<', $cutoffDate)->count();
        
        if ($count > 0) {
            ActivityLog::where('created_at', '<', $cutoffDate)->delete();
            
            // Log the cleanup action itself
            $this->logCustom(
                ActivityLog::MODULE_SYSTEM,
                ActivityLog::ACTION_CLEANUP,
                "Deleted {$count} activity logs older than {$days} days"
            );
        }
        
        return $count;
    }

    /**
     * Export logs to CSV.
     */
    public function exportToCsv(Collection $logs, string $module): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $moduleName = ActivityLog::getModules()[$module] ?? ucfirst($module);
        $filename = "activity_logs_{$module}_" . date('Y-m-d_His') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($logs) {
            $file = fopen('php://output', 'w');
            
            // CSV header
            fputcsv($file, [
                'Date/Time',
                'User Name',
                'User Role',
                'Module',
                'Action',
                'Entity Name',
                'Description',
                'Changed Fields',
                'IP Address',
            ]);
            
            // CSV data
            foreach ($logs as $log) {
                fputcsv($file, [
                    $log->created_at->format('Y-m-d H:i:s'),
                    $log->user_name,
                    $log->user_role ?? 'N/A',
                    ActivityLog::getModules()[$log->module] ?? $log->module,
                    ActivityLog::getActionLabel($log->action),
                    $log->entity_name ?? 'N/A',
                    $log->description ?? '',
                    $log->changed_fields ? implode(', ', $log->changed_fields) : '',
                    $log->ip_address ?? 'N/A',
                ]);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export logs to PDF.
     */
    public function exportToPdf(Collection $logs, string $module): \Illuminate\Http\Response
    {
        $moduleName = ActivityLog::getModules()[$module] ?? ucfirst($module);
        $filename = "activity_logs_{$module}_" . date('Y-m-d_His') . '.pdf';
        
        $pdf = Pdf::loadView('activity-logs.pdf', [
            'logs' => $logs,
            'module' => $module,
            'moduleName' => $moduleName,
            'generatedAt' => now()->format('Y-m-d H:i:s'),
        ]);
        
        return $pdf->download($filename);
    }
}

