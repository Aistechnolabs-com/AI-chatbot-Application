# Technical Design Document (TDD)
## AIS CRM Agent - Role-Based Access Control & Department Separation

**Version:** 1.0  
**Date:** January 2026  
**Status:** Production

---

## 1. Overview

AIS CRM Agent implements a multi-tenant, department-based access control system built on Laravel with Spatie Permission package. The system enables:

- **Custom Role Creation** with granular permissions
- **Multi-level Data Separation** (Company → Department → Channel)
- **Flexible User Access Configuration** across multiple entities

---

## 2. Architecture Overview

```
┌─────────────────────────────────────────────────────────────────┐
│                        APPLICATION LAYER                        │
├─────────────────────────────────────────────────────────────────┤
│  Controllers    │  Middleware    │  Services    │  Requests     │
├─────────────────────────────────────────────────────────────────┤
│                         PERMISSION LAYER                        │
├─────────────────────────────────────────────────────────────────┤
│  Spatie Permission  │  Custom Middleware  │  Permission Groups  │
├─────────────────────────────────────────────────────────────────┤
│                          DATA LAYER                             │
├─────────────────────────────────────────────────────────────────┤
│  Users  │  Roles  │  Companies  │  Departments  │  Channels     │
└─────────────────────────────────────────────────────────────────┘
```

---

## 3. Entity Relationship Model

### 3.1 Core Entities

```
┌──────────┐     ┌───────────────┐     ┌─────────────┐
│  Company │────<│  Department   │────<│   Channel   │
└──────────┘     └───────────────┘     └─────────────┘
     │                  │                     │
     │                  │                     │
     ▼                  ▼                     ▼
┌─────────────────────────────────────────────────┐
│                     USER                         │
│  (can have multiple companies, depts, channels) │
└─────────────────────────────────────────────────┘
```

### 3.2 Database Schema - Pivot Tables

| Pivot Table | Purpose |
|-------------|---------|
| `user_companies` | User ↔ Company (M:N) |
| `user_departments` | User ↔ Department (M:N) |
| `user_channels` | User ↔ Channel (M:N) |
| `department_channels` | Department ↔ Channel (M:N) |
| `department_label` | Label ↔ Department (M:N) |
| `role_has_permissions` | Role ↔ Permission (M:N) |
| `model_has_roles` | User ↔ Role (M:N) |
| `model_has_permissions` | User ↔ Permission (M:N) |

### 3.3 Key Relationships

```php
// User Model
User::companies()      → belongsToMany(Company, 'user_companies')
User::departments()    → belongsToMany(Department, 'user_departments')
User::channels()       → belongsToMany(Channel, 'user_channels')

// Department Model
Department::company()  → belongsTo(Company)
Department::channels() → belongsToMany(Channel, 'department_channels')
Department::users()    → belongsToMany(User, 'user_departments')

// Channel Model
Channel::departments() → belongsToMany(Department, 'department_channels')
Channel::users()       → belongsToMany(User, 'user_channels')
```

---

## 4. Role & Permission System

### 4.1 System Roles

| Role | Description | Scope |
|------|-------------|-------|
| `super_admin` | Full system access | All entities, all data |
| `admin` | Department-level admin | Assigned companies/departments |
| `agent` | Operational user | Assigned channels only |
| `custom` | User-defined | Selected permissions |

### 4.2 Permission Categories

```
├── Chat & Conversations (Cumulative)
│   ├── chat view all      → Read-only access
│   ├── chat discuss       → + Send messages, self-assign
│   └── chat assignment    → + Assign to others
│
├── User Management
│   ├── view users
│   ├── create users
│   ├── edit users
│   └── delete users
│
├── Client Management
│   ├── view clients
│   ├── create clients
│   ├── edit clients
│   └── delete clients
│
├── Meeting Management
│   ├── view meetings
│   ├── create meetings
│   ├── edit meetings
│   └── delete meetings
│
├── Tags & Labels
│   ├── view/create/edit/delete tags
│   └── view/create/edit/delete labels
│
├── Channel Management
│   ├── view/create/edit/delete channels
│   └── assign channels
│
├── Company & Department
│   ├── view/create/edit/delete companies
│   └── view/create/edit/delete departments
│
├── Role Management
│   ├── view/create/edit/delete roles
│   └── assign roles
│
└── System
    ├── manage chatwoot config
    ├── view reports
    └── view dashboard
```

### 4.3 Permission Hierarchy (Cumulative)

Chat permissions follow a cumulative model:

```
chat transfer ownership  →  Level 3: Full control (includes all below)
       ↓
chat assignment          →  Level 2: Assign to others (includes below)
       ↓
chat discuss             →  Level 1: Chat + Self-assign (includes below)
       ↓
chat view all            →  Level 0: Read-only access
```

| Permission | Level | Capabilities |
|------------|-------|--------------|
| `chat view all` | 0 | View conversations only |
| `chat discuss` | 1 | + Send messages, self-assign |
| `chat assignment` | 2 | + Assign others, add/remove assistants |
| `chat transfer ownership` | 3 | + Transfer conversation ownership |

---

## 5. Custom Role Creation

### 5.1 Role Creation Flow

```
┌─────────────┐    ┌─────────────────┐    ┌──────────────┐
│ Admin/Super │───>│ Create Role UI  │───>│ Select Name  │
│   Admin     │    │ /admin/roles    │    │ & Guard      │
└─────────────┘    └─────────────────┘    └──────────────┘
                                                 │
                                                 ▼
┌─────────────┐    ┌─────────────────┐    ┌──────────────┐
│   Assign    │<───│  Save to DB     │<───│   Select     │
│  to Users   │    │ (Spatie Tables) │    │ Permissions  │
└─────────────┘    └─────────────────┘    └──────────────┘
```

### 5.2 Permission Group Service

Permissions are grouped for UI display:

```php
// PermissionGroupService.php
'chat' => [
    'name' => 'Chat & Conversations',
    'icon' => 'mdi-message-text',
    'keywords' => ['chat ', 'conversation'],
    'exclude_keywords' => ['chatwoot'],
    'cumulative' => true,
    'cumulative_order' => ['chat view all', 'chat discuss', 'chat assignment'],
],
```

---

## 6. User Access Configuration

### 6.1 Access Hierarchy

```
User
 ├── Companies (multiple)
 │    └── Determines available departments
 │
 ├── Departments (multiple)
 │    └── Determines available channels (department-based)
 │
 └── Channels (multiple - direct assignment)
      └── Overrides department-based channel access
```

### 6.2 Channel Access Logic

**Priority Rule:** Direct channel assignment overrides department-based access.

```php
// Access Resolution Algorithm
if (user.hasDirectChannelAssignments()) {
    return user.channels;  // Direct assignments only
} else {
    return user.departmentChannels();  // Department-based
}
```

### 6.3 User Creation Workflow

```
Step 1: Basic Information
├── Name, Email, Password
├── Status (Active/Inactive)
└── Role Assignment

Step 2: Access Configuration
├── Select Companies (filtered by user's access)
├── Select Departments (filtered by selected companies)
└── Select Channels (filtered by selected departments)

Step 3: Save
└── Store in pivot tables
```

---

## 7. Data Separation

### 7.1 Separation Logic

| Entity | Visibility Rule |
|--------|-----------------|
| **Clients** | User's departments + NULL department |
| **Meetings** | User's departments + NULL department |
| **Labels** | User's departments + NULL department (labels) |
| **Tags** | User's departments only |
| **Conversations** | User's accessible channels |

### 7.2 Query Pattern

```php
// Standard data separation pattern
public function index()
{
    $user = auth()->user();
    
    if ($user->isSuperAdmin()) {
        return Model::all();
    }
    
    $userDepartmentIds = $user->departments()->pluck('id');
    
    return Model::where(function($q) use ($userDepartmentIds) {
        $q->whereIn('department_id', $userDepartmentIds)
          ->orWhereNull('department_id');  // Include global records
    })->get();
}
```

### 7.3 Dropdown Filtering

Create/Edit forms filter options based on user access:

```php
// Clients, Meetings, Labels
$departments = $user->isSuperAdmin() 
    ? Department::active()->get()
    : $user->departments()->where('is_active', true)->get();

// Assigned Users (e.g., meeting attendees)
$users = User::whereHas('departments', function($q) use ($userDeptIds) {
    $q->whereIn('departments.id', $userDeptIds);
})->get();
```

---

## 8. Middleware Implementation

### 8.1 Custom Middleware

| Middleware | Purpose | Route Group |
|------------|---------|-------------|
| `CheckChatPermission` | Any chat permission | `/conversations/*` |
| `CheckUserManagementPermission` | Any user permission | `/crm/users/*` |
| `CheckRolesManagementPermission` | Any role permission | `/admin/roles/*` |
| `CheckUserStatus` | Active user only | All authenticated |

### 8.2 Middleware Registration

```php
// bootstrap/app.php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'chat.permission' => CheckChatPermission::class,
        'users.permission' => CheckUserManagementPermission::class,
        'roles.permission' => CheckRolesManagementPermission::class,
    ]);
})
```

### 8.3 Route Protection

```php
// routes/web.php
Route::middleware(['auth', 'chat.permission'])->group(function () {
    Route::resource('conversations', ConversationController::class);
});

Route::middleware(['auth', 'users.permission'])->group(function () {
    Route::resource('users', UserController::class);
});
```

---

## 9. UI Permission Checks

### 9.1 Blade Directives

```blade
{{-- Show button only if user has permission --}}
@can('create clients')
    <a href="{{ route('crm.clients.create') }}" class="btn btn-primary">
        Create Client
    </a>
@endcan

{{-- Role-based display --}}
@role('super_admin')
    <span class="badge bg-danger">Super Admin</span>
@endrole
```

### 9.2 Dynamic Role Display

```blade
@if($user->hasRole('super_admin'))
    Super Admin
@elseif($user->hasRole('admin'))
    Admin
@elseif($user->hasRole('agent'))
    Agent
@else
    {{ $user->roles->first()?->name ?? 'User' }}
@endif
```

---

## 10. API Endpoints

### 10.1 Access Configuration APIs

| Endpoint | Purpose |
|----------|---------|
| `GET /users/{user}/available-departments` | Departments by selected companies |
| `GET /users/{user}/available-channels` | Channels by selected departments |
| `POST /conversations/{id}/assign` | Assign agent (permission-based) |
| `GET /conversations/assignable-agents` | Get agents for assignment |

---

## 11. Security Considerations

### 11.1 Authorization Layers

```
Request
   │
   ▼
[Middleware]      → Route-level permission check
   │
   ▼
[Controller]      → Business logic authorization
   │
   ▼
[FormRequest]     → Request-level validation
   │
   ▼
[Blade View]      → UI-level visibility
```

### 11.2 Best Practices

1. **Always check permissions at multiple levels** (middleware + controller)
2. **Super Admin bypass** - Implemented consistently
3. **Filter data at query level** - Never return unfiltered data
4. **Validate pivot relationships** - Ensure user has access to related entities

---

## 12. File Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   ├── RoleController.php
│   │   │   └── UserController.php
│   │   ├── ClientController.php
│   │   ├── MeetingController.php
│   │   └── LabelController.php
│   ├── Middleware/
│   │   ├── CheckChatPermission.php
│   │   ├── CheckUserManagementPermission.php
│   │   └── CheckRolesManagementPermission.php
│   └── Requests/
│       ├── StoreUserRequest.php
│       └── UpdateUserRequest.php
├── Models/
│   ├── User.php
│   ├── Company.php
│   ├── Department.php
│   ├── Channel.php
│   └── Label.php
├── Services/
│   ├── PermissionGroupService.php
│   └── ConversationPermissionService.php
│
database/
├── migrations/
│   ├── create_user_companies_table.php
│   ├── create_user_departments_table.php
│   ├── create_user_channels_table.php
│   ├── create_department_channels_table.php
│   └── create_department_label_table.php
└── seeders/
    └── RolePermissionSeeder.php
```

---

## 13. Summary

| Feature | Implementation |
|---------|----------------|
| **Role System** | Spatie Permission + Custom Roles |
| **Permission Groups** | PermissionGroupService |
| **Data Separation** | Department-based filtering |
| **Access Hierarchy** | Company → Department → Channel |
| **UI Controls** | @can, @role Blade directives |
| **Route Protection** | Custom middleware |
| **Direct Assignment** | Overrides department-based access |

---

**Document End**

