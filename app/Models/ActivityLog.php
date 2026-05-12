<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    /**
     * Indicates if the model should be timestamped.
     * We only use created_at, not updated_at.
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'user_name',
        'user_role',
        'module',
        'entity_type',
        'entity_id',
        'entity_name',
        'action',
        'description',
        'old_values',
        'new_values',
        'changed_fields',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'changed_fields' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Module constants
     */
    const MODULE_USERS = 'users';
    const MODULE_DEPARTMENTS = 'departments';
    const MODULE_COMPANIES = 'companies';
    const MODULE_TAGS = 'tags';
    const MODULE_LABELS = 'labels';
    const MODULE_ROLES = 'roles';
    const MODULE_CLIENTS = 'clients';
    const MODULE_MEETINGS = 'meetings';
    const MODULE_CHANNELS = 'channels';
    const MODULE_CONVERSATIONS = 'conversations';
    const MODULE_SYSTEM = 'system';

    /**
     * Action constants
     */
    const ACTION_CREATED = 'created';
    const ACTION_UPDATED = 'updated';
    const ACTION_DELETED = 'deleted';
    const ACTION_RESTORED = 'restored';
    const ACTION_STATUS_CHANGED = 'status_changed';
    const ACTION_ASSIGNED = 'assigned';
    const ACTION_TRANSFERRED = 'transferred';
    const ACTION_ROLE_ASSIGNED = 'role_assigned';
    const ACTION_ROLE_REVOKED = 'role_revoked';
    const ACTION_PERMISSION_UPDATED = 'permission_updated';
    const ACTION_CLEANUP = 'cleanup';

    /**
     * Get all available modules with their display names.
     */
    public static function getModules(): array
    {
        return [
            self::MODULE_USERS => 'User Management',
            self::MODULE_DEPARTMENTS => 'Department',
            self::MODULE_COMPANIES => 'Company',
            self::MODULE_TAGS => 'Tags',
            self::MODULE_LABELS => 'Labels',
            self::MODULE_ROLES => 'Roles Management',
            self::MODULE_CLIENTS => 'Client',
            self::MODULE_MEETINGS => 'Meeting',
            self::MODULE_CHANNELS => 'Channels',
            self::MODULE_CONVERSATIONS => 'Conversation/Chat',
        ];
    }

    /**
     * Get action display name.
     */
    public static function getActionLabel(string $action): string
    {
        $labels = [
            self::ACTION_CREATED => 'Created',
            self::ACTION_UPDATED => 'Updated',
            self::ACTION_DELETED => 'Deleted',
            self::ACTION_RESTORED => 'Restored',
            self::ACTION_STATUS_CHANGED => 'Status Changed',
            self::ACTION_ASSIGNED => 'Assigned',
            self::ACTION_TRANSFERRED => 'Transferred',
            self::ACTION_ROLE_ASSIGNED => 'Role Assigned',
            self::ACTION_ROLE_REVOKED => 'Role Revoked',
            self::ACTION_PERMISSION_UPDATED => 'Permission Updated',
            self::ACTION_CLEANUP => 'Cleanup',
        ];

        return $labels[$action] ?? ucfirst($action);
    }

    /**
     * Get the action badge color class.
     */
    public function getActionBadgeClass(): string
    {
        return match($this->action) {
            self::ACTION_CREATED => 'bg-success',
            self::ACTION_UPDATED, self::ACTION_STATUS_CHANGED => 'bg-warning',
            self::ACTION_DELETED => 'bg-danger',
            self::ACTION_RESTORED => 'bg-info',
            self::ACTION_ASSIGNED, self::ACTION_TRANSFERRED => 'bg-primary',
            self::ACTION_ROLE_ASSIGNED, self::ACTION_ROLE_REVOKED => 'bg-secondary',
            self::ACTION_PERMISSION_UPDATED => 'bg-dark',
            default => 'bg-secondary',
        };
    }

    /**
     * Get the user who performed the action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope to filter by module.
     */
    public function scopeForModule($query, string $module)
    {
        return $query->where('module', $module);
    }

    /**
     * Scope to filter by date range.
     */
    public function scopeDateRange($query, ?string $from, ?string $to)
    {
        return $query
            ->when($from, fn($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn($q) => $q->whereDate('created_at', '<=', $to));
    }

    /**
     * Scope to filter by action type.
     */
    public function scopeForAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope to get logs for a specific entity.
     */
    public function scopeForEntity($query, string $entityType, int $entityId)
    {
        return $query->where('entity_type', $entityType)->where('entity_id', $entityId);
    }

    /**
     * Get a summary of changes for display.
     */
    public function getChangesSummary(): string
    {
        if (empty($this->changed_fields)) {
            return $this->description ?? '';
        }

        $count = count($this->changed_fields);
        
        if ($count === 1) {
            return "Changed: " . $this->formatFieldName($this->changed_fields[0]);
        }
        
        if ($count <= 3) {
            $fields = array_map([$this, 'formatFieldName'], $this->changed_fields);
            return "Changed: " . implode(', ', $fields);
        }

        return "Changed {$count} fields";
    }

    /**
     * Format field name for display.
     */
    public function formatFieldName(string $field): string
    {
        // Get custom label from module-specific config
        $customLabels = config("activity-log.field_labels.{$this->module}", []);
        
        if (isset($customLabels[$field])) {
            return $customLabels[$field];
        }

        // Fallback to common field labels
        $commonLabels = config("activity-log.field_labels.common", []);
        
        if (isset($commonLabels[$field])) {
            return $commonLabels[$field];
        }

        // Convert snake_case to Title Case
        return ucwords(str_replace('_', ' ', $field));
    }

    /**
     * Get detailed changes array for display.
     */
    public function getDetailedChanges(): array
    {
        $changes = [];
        
        if (empty($this->changed_fields)) {
            return $changes;
        }

        foreach ($this->changed_fields as $field) {
            $oldValue = $this->old_values[$field] ?? null;
            $newValue = $this->new_values[$field] ?? null;
            
            $changes[] = [
                'field' => $field,
                'field_label' => $this->formatFieldName($field),
                'old_value' => $this->formatValue($field, $oldValue),
                'new_value' => $this->formatValue($field, $newValue),
            ];
        }

        return $changes;
    }

    /**
     * Format a value for display.
     */
    protected function formatValue(string $field, mixed $value): string
    {
        if (is_null($value)) {
            return '(empty)';
        }

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if (is_array($value)) {
            return json_encode($value);
        }

        // Check for status fields
        if (in_array($field, ['status', 'is_active', 'active'])) {
            $statusLabels = config('activity-log.status_labels', []);
            return $statusLabels[$value] ?? ucfirst($value);
        }

        // Resolve foreign key IDs to names
        $resolvedValue = $this->resolveRelationshipValue($field, $value);
        if ($resolvedValue !== null) {
            return $resolvedValue;
        }

        // Truncate long strings
        if (is_string($value) && strlen($value) > 100) {
            return substr($value, 0, 100) . '...';
        }

        return (string) $value;
    }

    /**
     * Resolve foreign key IDs to human-readable names.
     */
    protected function resolveRelationshipValue(string $field, mixed $value): ?string
    {
        if (!is_numeric($value)) {
            return null;
        }

        $id = (int) $value;

        // User-related fields
        $userFields = [
            'created_by', 'updated_by', 'user_id', 'owner_id', 
            'assigned_to', 'assigned_by', 'pinned_by', 'admin_id'
        ];
        if (in_array($field, $userFields)) {
            $user = User::find($id);
            return $user ? "{$user->name} (ID: {$id})" : "(User ID: {$id})";
        }

        // Department-related fields
        $departmentFields = ['department_id', 'primary_department_id'];
        if (in_array($field, $departmentFields)) {
            $department = Department::find($id);
            return $department ? "{$department->department_name} (ID: {$id})" : "(Department ID: {$id})";
        }

        // Company-related fields
        if ($field === 'company_id') {
            $company = Company::find($id);
            return $company ? "{$company->company_name} (ID: {$id})" : "(Company ID: {$id})";
        }

        // Channel-related fields
        if ($field === 'channel_id') {
            $channel = Channel::find($id);
            return $channel ? "{$channel->name} (ID: {$id})" : "(Channel ID: {$id})";
        }

        // Client-related fields
        $clientFields = ['client_id', 'clients_id'];
        if (in_array($field, $clientFields)) {
            $client = Client::find($id);
            return $client ? "{$client->name} (ID: {$id})" : "(Client ID: {$id})";
        }

        return null;
    }
}

