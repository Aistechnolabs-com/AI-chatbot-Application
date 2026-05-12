# Technical Design Document: Activity Log Module

**Version:** 1.0  
**Date:** January 28, 2026  
**Author:** Development Team

---

## 1. Overview

### 1.1 Purpose
The Activity Log module provides comprehensive auditing and tracking of user actions across all system modules. It captures detailed information including who performed the action, what was changed (with before/after values), and when it occurred.

### 1.2 Scope
Activity logging will be implemented for the following modules:
- User Management
- Department
- Company
- Tags
- Labels
- Roles Management
- Client
- Meeting
- Channels
- Conversation/Chat

---

## 2. Database Design

### 2.1 Activity Logs Table Schema

```sql
CREATE TABLE activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    
    -- Who performed the action
    user_id BIGINT UNSIGNED NULL,
    user_name VARCHAR(255) NOT NULL,           -- Stored for historical reference
    user_role VARCHAR(100) NULL,               -- Role at time of action
    
    -- What module/entity was affected
    module VARCHAR(50) NOT NULL,               -- e.g., 'users', 'clients', 'meetings'
    entity_type VARCHAR(100) NOT NULL,         -- Model class name
    entity_id BIGINT UNSIGNED NULL,            -- ID of the affected record
    entity_name VARCHAR(255) NULL,             -- Human-readable identifier
    
    -- Action details
    action VARCHAR(50) NOT NULL,               -- 'created', 'updated', 'deleted', 'restored'
    description TEXT NULL,                     -- Human-readable description
    
    -- Change tracking (JSON)
    old_values JSON NULL,                      -- Previous values (for updates/deletes)
    new_values JSON NULL,                      -- New values (for creates/updates)
    changed_fields JSON NULL,                  -- List of changed field names
    
    -- Metadata
    ip_address VARCHAR(45) NULL,
    user_agent TEXT NULL,
    
    -- Timestamps
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_user_id (user_id),
    INDEX idx_module (module),
    INDEX idx_entity (entity_type, entity_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at),
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);
```

### 2.2 Module Constants

| Module Key | Display Name | Entity Type |
|------------|--------------|-------------|
| `users` | User Management | `App\Models\User` |
| `departments` | Department | `App\Models\Department` |
| `companies` | Company | `App\Models\Company` |
| `tags` | Tags | `App\Models\Tag` |
| `labels` | Labels | `App\Models\Label` |
| `roles` | Roles Management | `Spatie\Permission\Models\Role` |
| `clients` | Client | `App\Models\Client` |
| `meetings` | Meeting | `App\Models\Meeting` |
| `channels` | Channels | `App\Models\Channel` |
| `conversations` | Conversation/Chat | `App\Models\Conversation` |

### 2.3 Action Types

| Action | Description |
|--------|-------------|
| `created` | New record created |
| `updated` | Existing record modified |
| `deleted` | Record deleted |
| `restored` | Soft-deleted record restored |
| `status_changed` | Status field changed |
| `assigned` | Assignment action (conversations) |
| `transferred` | Ownership transferred (conversations) |
| `role_assigned` | Role assigned to user |
| `role_revoked` | Role removed from user |
| `permission_updated` | Permissions changed |

---

## 3. Permission Structure

### 3.1 Activity Log Permissions

Each module will have its own view permission for activity logs:

```php
$activityLogPermissions = [
    'view user activity logs',
    'view department activity logs',
    'view company activity logs',
    'view tag activity logs',
    'view label activity logs',
    'view role activity logs',
    'view client activity logs',
    'view meeting activity logs',
    'view channel activity logs',
    'view conversation activity logs',
    'cleanup activity logs',        // Permission to delete old logs
    'export activity logs',         // Permission to export logs
];
```

### 3.2 Permission Assignment

| Role | Permissions |
|------|-------------|
| Super Admin | All activity log permissions (implicit) |
| Admin | Configurable per-module |
| Agent | Typically none (configurable) |
| Custom Roles | Configurable per-module |

---

## 4. Architecture

### 4.1 Service Layer

```
app/
├── Services/
│   └── ActivityLogService.php      # Core logging service
├── Traits/
│   └── LogsActivity.php            # Trait for models
├── Observers/
│   └── ActivityLogObserver.php     # Model observer for automatic logging
```

### 4.2 ActivityLogService Class

```php
namespace App\Services;

class ActivityLogService
{
    /**
     * Log an activity
     */
    public function log(
        string $module,
        string $action,
        ?Model $entity = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $description = null
    ): ActivityLog;

    /**
     * Get changed fields with before/after values
     */
    public function getChangedFields(array $old, array $new): array;

    /**
     * Format field value for display
     */
    public function formatFieldValue(string $field, mixed $value): string;

    /**
     * Generate human-readable description
     */
    public function generateDescription(
        string $action,
        string $entityName,
        array $changedFields
    ): string;

    /**
     * Cleanup logs older than specified days
     */
    public function cleanupOldLogs(int $days = 60): int;

    /**
     * Export logs to CSV
     */
    public function exportToCsv(Collection $logs): string;

    /**
     * Export logs to PDF
     */
    public function exportToPdf(Collection $logs): string;
}
```

### 4.3 LogsActivity Trait

```php
namespace App\Traits;

trait LogsActivity
{
    protected static function bootLogsActivity(): void
    {
        static::created(fn($model) => self::logActivity('created', $model));
        static::updated(fn($model) => self::logActivity('updated', $model));
        static::deleted(fn($model) => self::logActivity('deleted', $model));
    }

    protected static function logActivity(string $action, Model $model): void
    {
        app(ActivityLogService::class)->log(
            module: static::getActivityLogModule(),
            action: $action,
            entity: $model,
            oldValues: $action === 'updated' ? $model->getOriginal() : null,
            newValues: $model->getAttributes()
        );
    }

    // Override in each model
    abstract public static function getActivityLogModule(): string;
    
    // Fields to exclude from logging
    public static function getExcludedLogFields(): array
    {
        return ['password', 'remember_token', 'updated_at'];
    }
}
```

---

## 5. Model Integration

### 5.1 Models with Activity Logging

Each model will use the `LogsActivity` trait:

```php
// Example: User Model
class User extends Authenticatable
{
    use LogsActivity;

    public static function getActivityLogModule(): string
    {
        return 'users';
    }

    public static function getActivityLogName(): string
    {
        return $this->name ?? $this->email;
    }

    public static function getExcludedLogFields(): array
    {
        return ['password', 'remember_token', 'updated_at', 'email_verified_at'];
    }
}
```

### 5.2 Field Display Names

```php
// config/activity-log.php
return [
    'field_labels' => [
        'users' => [
            'name' => 'Full Name',
            'email' => 'Email Address',
            'status' => 'Account Status',
            'role' => 'Role',
        ],
        'clients' => [
            'company_name' => 'Company Name',
            'contact_person' => 'Contact Person',
            'status' => 'Client Status',
        ],
        // ... other modules
    ],
    
    'status_labels' => [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'pending' => 'Pending',
        'suspended' => 'Suspended',
    ],
];
```

---

## 6. Controller Design

### 6.1 ActivityLogController

```php
namespace App\Http\Controllers;

class ActivityLogController extends Controller
{
    public function __construct(
        private ActivityLogService $activityLogService
    ) {}

    /**
     * Display activity logs for a specific module
     */
    public function index(Request $request, string $module)
    {
        $this->authorize("view {$module} activity logs");
        
        $logs = ActivityLog::query()
            ->where('module', $module)
            ->when($request->date_from, fn($q) => 
                $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => 
                $q->whereDate('created_at', '<=', $request->date_to))
            ->with('user:id,name')
            ->orderBy('created_at', 'desc')
            ->paginate(25);

        return view('activity-logs.index', compact('logs', 'module'));
    }

    /**
     * Show detailed view of a single activity log
     */
    public function show(ActivityLog $activityLog)
    {
        $this->authorize("view {$activityLog->module} activity logs");
        return view('activity-logs.show', compact('activityLog'));
    }

    /**
     * Export logs to CSV/PDF
     */
    public function export(Request $request, string $module, string $format)
    {
        $this->authorize('export activity logs');
        
        $logs = ActivityLog::query()
            ->where('module', $module)
            ->when($request->date_from, fn($q) => 
                $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => 
                $q->whereDate('created_at', '<=', $request->date_to))
            ->orderBy('created_at', 'desc')
            ->get();

        return match($format) {
            'csv' => $this->activityLogService->exportToCsv($logs),
            'pdf' => $this->activityLogService->exportToPdf($logs),
            default => abort(400, 'Invalid export format')
        };
    }

    /**
     * Cleanup old logs
     */
    public function cleanup(Request $request)
    {
        $this->authorize('cleanup activity logs');
        
        $deletedCount = $this->activityLogService->cleanupOldLogs(60); // 2 months
        
        return back()->with('success', "Successfully deleted {$deletedCount} old activity logs.");
    }
}
```

---

## 7. Routes

### 7.1 Route Definition

```php
// routes/web.php

Route::middleware(['auth'])->prefix('activity-logs')->name('activity-logs.')->group(function () {
    
    // Module-specific activity log routes
    Route::get('/users', [ActivityLogController::class, 'index'])
        ->defaults('module', 'users')
        ->name('users.index')
        ->middleware('permission:view user activity logs');
    
    Route::get('/departments', [ActivityLogController::class, 'index'])
        ->defaults('module', 'departments')
        ->name('departments.index')
        ->middleware('permission:view department activity logs');
    
    Route::get('/companies', [ActivityLogController::class, 'index'])
        ->defaults('module', 'companies')
        ->name('companies.index')
        ->middleware('permission:view company activity logs');
    
    Route::get('/tags', [ActivityLogController::class, 'index'])
        ->defaults('module', 'tags')
        ->name('tags.index')
        ->middleware('permission:view tag activity logs');
    
    Route::get('/labels', [ActivityLogController::class, 'index'])
        ->defaults('module', 'labels')
        ->name('labels.index')
        ->middleware('permission:view label activity logs');
    
    Route::get('/roles', [ActivityLogController::class, 'index'])
        ->defaults('module', 'roles')
        ->name('roles.index')
        ->middleware('permission:view role activity logs');
    
    Route::get('/clients', [ActivityLogController::class, 'index'])
        ->defaults('module', 'clients')
        ->name('clients.index')
        ->middleware('permission:view client activity logs');
    
    Route::get('/meetings', [ActivityLogController::class, 'index'])
        ->defaults('module', 'meetings')
        ->name('meetings.index')
        ->middleware('permission:view meeting activity logs');
    
    Route::get('/channels', [ActivityLogController::class, 'index'])
        ->defaults('module', 'channels')
        ->name('channels.index')
        ->middleware('permission:view channel activity logs');
    
    Route::get('/conversations', [ActivityLogController::class, 'index'])
        ->defaults('module', 'conversations')
        ->name('conversations.index')
        ->middleware('permission:view conversation activity logs');
    
    // Detail view
    Route::get('/{activityLog}', [ActivityLogController::class, 'show'])
        ->name('show');
    
    // Export routes
    Route::get('/{module}/export/{format}', [ActivityLogController::class, 'export'])
        ->name('export')
        ->middleware('permission:export activity logs');
    
    // Cleanup route
    Route::post('/cleanup', [ActivityLogController::class, 'cleanup'])
        ->name('cleanup')
        ->middleware('permission:cleanup activity logs');
});
```

---

## 8. Sidebar Menu Structure

### 8.1 Menu Configuration

```php
// Sidebar dropdown structure
Activity Logs (dropdown)
├── User Management Activity     -> /activity-logs/users
├── Department Activity          -> /activity-logs/departments
├── Company Activity             -> /activity-logs/companies
├── Tags Activity                -> /activity-logs/tags
├── Labels Activity              -> /activity-logs/labels
├── Roles Activity               -> /activity-logs/roles
├── Client Activity              -> /activity-logs/clients
├── Meeting Activity             -> /activity-logs/meetings
├── Channels Activity            -> /activity-logs/channels
└── Conversation Activity        -> /activity-logs/conversations
```

### 8.2 Sidebar Blade Template

```blade
{{-- Activity Logs Dropdown --}}
@canany([
    'view user activity logs',
    'view department activity logs',
    'view company activity logs',
    'view tag activity logs',
    'view label activity logs',
    'view role activity logs',
    'view client activity logs',
    'view meeting activity logs',
    'view channel activity logs',
    'view conversation activity logs'
])
<li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="collapse" 
       data-bs-target="#activityLogsMenu">
        <i class="fas fa-history"></i>
        <span>Activity Logs</span>
    </a>
    <ul class="collapse {{ request()->is('activity-logs/*') ? 'show' : '' }}" 
        id="activityLogsMenu">
        
        @can('view user activity logs')
        <li><a href="{{ route('activity-logs.users.index') }}">User Management</a></li>
        @endcan
        
        @can('view department activity logs')
        <li><a href="{{ route('activity-logs.departments.index') }}">Department</a></li>
        @endcan
        
        @can('view company activity logs')
        <li><a href="{{ route('activity-logs.companies.index') }}">Company</a></li>
        @endcan
        
        @can('view tag activity logs')
        <li><a href="{{ route('activity-logs.tags.index') }}">Tags</a></li>
        @endcan
        
        @can('view label activity logs')
        <li><a href="{{ route('activity-logs.labels.index') }}">Labels</a></li>
        @endcan
        
        @can('view role activity logs')
        <li><a href="{{ route('activity-logs.roles.index') }}">Roles Management</a></li>
        @endcan
        
        @can('view client activity logs')
        <li><a href="{{ route('activity-logs.clients.index') }}">Client</a></li>
        @endcan
        
        @can('view meeting activity logs')
        <li><a href="{{ route('activity-logs.meetings.index') }}">Meeting</a></li>
        @endcan
        
        @can('view channel activity logs')
        <li><a href="{{ route('activity-logs.channels.index') }}">Channels</a></li>
        @endcan
        
        @can('view conversation activity logs')
        <li><a href="{{ route('activity-logs.conversations.index') }}">Conversation/Chat</a></li>
        @endcan
        
    </ul>
</li>
@endcanany
```

---

## 9. View Templates

### 9.1 Activity Log Index Page

```
resources/views/activity-logs/
├── index.blade.php          # List view with filters
├── show.blade.php           # Detailed single log view
├── partials/
│   ├── filters.blade.php    # Date range filter component
│   ├── log-entry.blade.php  # Single log entry row
│   └── changes.blade.php    # Before/after comparison
```

### 9.2 Index Page Features

- **Header**: Module name, Export buttons (CSV/PDF), Cleanup button
- **Filters**: Date range picker (From - To)
- **Table Columns**:
  - Date/Time
  - User (who performed action)
  - Action (Created/Updated/Deleted)
  - Entity (record name/ID)
  - Changes Summary
  - View Details button
- **Pagination**: 25 records per page

### 9.3 Detail Page Features

- Full activity log details
- Before/After comparison table for all changed fields
- Highlighted changes with color coding:
  - Green: Added values
  - Red: Removed values
  - Yellow: Modified values

---

## 10. Activity Log Entry Examples

### 10.1 User Created

```json
{
    "module": "users",
    "action": "created",
    "entity_name": "John Doe",
    "description": "User 'John Doe' was created",
    "new_values": {
        "name": "John Doe",
        "email": "john@example.com",
        "status": "active",
        "role": "agent"
    },
    "changed_fields": ["name", "email", "status", "role"]
}
```

### 10.2 Client Updated

```json
{
    "module": "clients",
    "action": "updated",
    "entity_name": "Acme Corporation",
    "description": "Client 'Acme Corporation' was updated: Status changed from 'Active' to 'Inactive', Contact Person changed from 'Jane Smith' to 'Bob Wilson'",
    "old_values": {
        "status": "active",
        "contact_person": "Jane Smith"
    },
    "new_values": {
        "status": "inactive",
        "contact_person": "Bob Wilson"
    },
    "changed_fields": ["status", "contact_person"]
}
```

### 10.3 Conversation Assigned

```json
{
    "module": "conversations",
    "action": "assigned",
    "entity_name": "CR0048 | Dhanush Gowda",
    "description": "Conversation 'CR0048' assigned to 'Agent Smith' by 'Admin User'",
    "old_values": {
        "assigned_to": null
    },
    "new_values": {
        "assigned_to": "Agent Smith"
    },
    "changed_fields": ["assigned_to"]
}
```

---

## 11. Data Retention & Cleanup

### 11.1 Cleanup Feature

- **Button Location**: Top of each activity log index page
- **Button Label**: "Clean Up Logs Older Than 2 Months"
- **Permission Required**: `cleanup activity logs`
- **Behavior**: Deletes all activity logs older than 60 days
- **Confirmation**: Modal confirmation before deletion
- **Feedback**: Success message with count of deleted records

### 11.2 Cleanup Implementation

```php
public function cleanupOldLogs(int $days = 60): int
{
    $cutoffDate = now()->subDays($days);
    
    $count = ActivityLog::where('created_at', '<', $cutoffDate)->count();
    
    ActivityLog::where('created_at', '<', $cutoffDate)->delete();
    
    // Log the cleanup action itself
    $this->log(
        module: 'system',
        action: 'cleanup',
        description: "Deleted {$count} activity logs older than {$days} days"
    );
    
    return $count;
}
```

---

## 12. Export Feature

### 12.1 CSV Export

**Columns:**
- Date/Time
- User Name
- User Role
- Module
- Action
- Entity Name
- Description
- IP Address

### 12.2 PDF Export

- Same columns as CSV
- Company logo header
- Generated date/time footer
- Page numbers

---

## 13. Implementation Plan

### Phase 1: Foundation (Day 1)
1. Create migration for `activity_logs` table
2. Create `ActivityLog` model
3. Create `ActivityLogService`
4. Create `LogsActivity` trait
5. Add activity log permissions to seeder

### Phase 2: Model Integration (Day 2)
1. Add `LogsActivity` trait to all target models:
   - User, Department, Company, Tag, Label
   - Role, Client, Meeting, Channel, Conversation
2. Configure excluded fields for each model
3. Test automatic logging on CRUD operations

### Phase 3: UI & Routes (Day 3)
1. Create `ActivityLogController`
2. Define routes with permission middleware
3. Create index view with date filter
4. Create detail view with before/after comparison
5. Update sidebar with Activity Logs dropdown

### Phase 4: Export & Cleanup (Day 4)
1. Implement CSV export
2. Implement PDF export
3. Implement cleanup functionality
4. Add confirmation modals
5. Test all features

### Phase 5: Testing & Refinement (Day 5)
1. Test all module activity logging
2. Test permission restrictions
3. Test export functionality
4. Test cleanup functionality
5. Performance optimization (indexes, queries)

---

## 14. File Structure

```
app/
├── Http/
│   └── Controllers/
│       └── ActivityLogController.php
├── Models/
│   └── ActivityLog.php
├── Services/
│   └── ActivityLogService.php
├── Traits/
│   └── LogsActivity.php

config/
└── activity-log.php

database/
└── migrations/
    └── 2026_01_28_create_activity_logs_table.php

resources/
└── views/
    └── activity-logs/
        ├── index.blade.php
        ├── show.blade.php
        └── partials/
            ├── filters.blade.php
            ├── log-entry.blade.php
            └── changes.blade.php
```

---

## 15. Security Considerations

1. **Permission Checks**: All activity log views are protected by per-module permissions
2. **Data Sanitization**: All logged values are sanitized before storage
3. **Sensitive Data**: Passwords and tokens are never logged
4. **Audit Trail**: Even cleanup actions are logged (in a separate system log)
5. **Export Security**: Export permissions are separate from view permissions

---

## 16. Performance Considerations

1. **Indexes**: Proper indexes on `module`, `entity_id`, `user_id`, `created_at`
2. **JSON Columns**: Efficient storage for variable change data
3. **Pagination**: 25 records per page to limit query size
4. **Cleanup**: Regular cleanup prevents table bloat
5. **Async Logging**: Consider queue-based logging for high-traffic modules

---

## Appendix A: Permission List

| Permission | Description |
|------------|-------------|
| `view user activity logs` | View activity logs for User Management |
| `view department activity logs` | View activity logs for Departments |
| `view company activity logs` | View activity logs for Companies |
| `view tag activity logs` | View activity logs for Tags |
| `view label activity logs` | View activity logs for Labels |
| `view role activity logs` | View activity logs for Roles Management |
| `view client activity logs` | View activity logs for Clients |
| `view meeting activity logs` | View activity logs for Meetings |
| `view channel activity logs` | View activity logs for Channels |
| `view conversation activity logs` | View activity logs for Conversations |
| `cleanup activity logs` | Permission to delete old logs |
| `export activity logs` | Permission to export logs to CSV/PDF |

---

**Document End**

