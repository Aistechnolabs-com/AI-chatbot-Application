<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /**
     * When Agent is deleted: Prevent deletion if they own conversations
     * This is now handled in the controllers to show proper error messages
     */
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles, LogsActivity;

    /**
     * Activity Log Configuration
     */
    public static function getActivityLogModule(): string
    {
        return 'users';
    }

    public static function getExcludedLogFields(): array
    {
        return [
            'password',
            'remember_token',
            'google_access_token',
            'google_refresh_token',
            'google_token_expires_at',
            'updated_at',
            'created_at',
            'email_verified_at',
            'last_login_at',
        ];
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'phone',
        'status',
        'last_login_at',
        'admin_id',
        'google_access_token',
        'google_refresh_token',
        'google_token_expires_at',
        'is_logged_in',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'google_token_expires_at' => 'datetime',
        ];
    }

    /**
     * TIMEZONE HANDLING FOR LAST LOGIN
     * Database stores in UTC, display in IST
     */

    /**
     * Get last_login_at attribute - Convert from UTC to IST
     */
    public function getLastLoginAtAttribute($value)
    {
        if ($value) {
            return \Carbon\Carbon::parse($value, 'UTC')->setTimezone('Asia/Kolkata');
        }
        return null;
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Check if user is agent
     */
    public function isAgent(): bool
    {
        return $this->hasRole('agent');
    }

    /**
     * Check if user is super admin
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    /**
     * Check if user has admin-level privileges for conversations
     * 
     * Admin privileges mean:
     * - Can see all conversations in channels they have access to
     * - Can interact with any conversation without being assigned
     * - Can assign conversations to others
     * 
     * This returns true for:
     * - Super Admins
     * - Users with 'admin' role
     * - Custom roles with 'chat assignment' permission (can manage/assign conversations)
     */
    public function hasAdminPrivileges(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        
        if ($this->hasRole('admin')) {
            return true;
        }
        
        // Custom roles with 'chat assignment' or 'chat transfer ownership' permission get admin-level access
        return $this->can('chat assignment') || $this->can('chat transfer ownership');
    }

    /**
     * Check if user has agent-level privileges for conversations
     * 
     * Agent privileges mean:
     * - Can see conversations they're assigned to
     * - Can see unassigned conversations in their channels
     * - Must be assigned to interact with conversations
     * 
     * This returns true for users who have chat permissions but NOT admin privileges
     */
    public function hasAgentPrivileges(): bool
    {
        if ($this->hasAdminPrivileges()) {
            return false; // Admin privileges take precedence
        }
        
        // Has any chat permission but not admin privileges
        return $this->can('chat view all') ||
               $this->can('chat view unassigned') ||
               $this->can('chat discuss') || 
               $this->can('chat assignment');
    }

    /**
     * Check if user is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Check if user is inactive
     */
    public function isInactive(): bool
    {
        return $this->status === 'inactive';
    }

    /**
     * Get user status badge class
     */
    public function getStatusBadgeClass(): string
    {
        return $this->isActive() ? 'bg-success' : 'bg-danger';
    }

    /**
     * Get user status text
     */
    public function getStatusText(): string
    {
        return $this->isActive() ? 'Active' : 'Inactive';
    }

    /**
     * Get the Chatwoot authentication for this user
     */
    public function chatwootAuth()
    {
        return $this->hasOne(\App\Models\ChatwootAuth::class);
    }

    // ============ HIERARCHY RELATIONSHIPS ============

    /**
     * Get the admin this user belongs to (for agents)
     */
    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Get all agents under this admin
     */
    public function agents()
    {
        return $this->hasMany(User::class, 'admin_id')->whereHas('roles', function($q) {
            $q->where('name', 'agent');
        });
    }

    /**
     * Get all admins (for super admin)
     */
    public function admins()
    {
        return User::role('admin');
    }

    /**
     * Get all agents (for super admin - all agents across all admins)
     */
    public function allAgents()
    {
        return User::role('agent');
    }

    // ============ COMPANY & DEPARTMENT RELATIONSHIPS (NEW SYSTEM) ============

    /**
     * Get companies this user is assigned to
     * NEW: Department-based access system
     */
    public function companies()
    {
        return $this->belongsToMany(Company::class, 'user_companies', 'user_id', 'company_id')
                    ->withPivot('assigned_by', 'assigned_at')
                    ->withTimestamps();
    }

    /**
     * Get departments this user is assigned to
     * NEW: Department-based access system
     */
    public function departments()
    {
        return $this->belongsToMany(Department::class, 'user_departments', 'user_id', 'department_id')
                    ->withPivot('assigned_by', 'assigned_at')
                    ->withTimestamps();
    }

    // ============ CHANNEL RELATIONSHIPS ============

    /**
     * Get channels this user has explicit access to (NEW SYSTEM)
     * This replaces the old admin_channel_access relationship
     */
    public function channels()
    {
        return $this->belongsToMany(Channel::class, 'user_channels', 'user_id', 'channel_id')
                    ->withPivot('granted_by', 'granted_at')
                    ->withTimestamps();
    }

    /**
     * Get channels this admin has access to (DEPRECATED - for backward compatibility)
     * @deprecated Use channels() instead
     */
    public function accessibleChannels()
    {
        // Use new system - return channels from user_channels table
        return $this->belongsToMany(Channel::class, 'user_channels', 'user_id', 'channel_id')
                    ->withPivot('granted_by', 'granted_at')
                    ->withTimestamps();
    }

    /**
     * Get channels created by this user
     */
    public function createdChannels()
    {
        return $this->hasMany(Channel::class, 'created_by');
    }

    /**
     * Get all channels available to this user through their departments
     * This returns channels that the user's departments have access to
     * NEW: Department-based access system
     */
    public function departmentChannels()
    {
        $departmentIds = $this->departments()->pluck('departments.id');
        
        return Channel::whereHas('departments', function ($query) use ($departmentIds) {
            $query->whereIn('departments.id', $departmentIds);
        });
    }

    // ============ MULTIPLE AGENT ASSIGNMENT RELATIONSHIPS ============

    /**
     * Get all conversations where user is assigned (any role - owner or assistant)
     * NEW: Multiple agent assignment system
     */
    public function assignedConversations()
    {
        return $this->belongsToMany(Conversation::class, 'conversation_assignments', 'user_id', 'conversation_id')
            ->withPivot('role', 'assigned_by', 'assigned_at')
            ->withTimestamps();
    }

    /**
     * Get conversations where user is the owner
     * NEW: Multiple agent assignment system
     */
    public function ownedConversations()
    {
        return $this->belongsToMany(Conversation::class, 'conversation_assignments', 'user_id', 'conversation_id')
            ->wherePivot('role', 'owner')
            ->withPivot('assigned_by', 'assigned_at')
            ->withTimestamps();
    }

    /**
     * Get conversations where user is an assistant
     * NEW: Multiple agent assignment system
     */
    public function assistingConversations()
    {
        return $this->belongsToMany(Conversation::class, 'conversation_assignments', 'user_id', 'conversation_id')
            ->wherePivot('role', 'assistant')
            ->withPivot('assigned_by', 'assigned_at')
            ->withTimestamps();
    }

    /**
     * Get role in a specific conversation
     * NEW: Multiple agent assignment system
     *
     * @param int $conversationId
     * @return string|null 'owner', 'assistant', or null
     */
    public function getRoleInConversation(int $conversationId): ?string
    {
        $assignment = $this->assignedConversations()
            ->where('conversation_id', $conversationId)
            ->first();

        return $assignment?->pivot->role;
    }

    /**
     * Check if user is assigned to a conversation (any role)
     * NEW: Multiple agent assignment system
     *
     * @param int $conversationId
     * @return bool
     */
    public function isAssignedToConversation(int $conversationId): bool
    {
        return $this->assignedConversations()
            ->where('conversation_id', $conversationId)
            ->exists();
    }

    /**
     * Check if user owns a specific conversation
     * NEW: Multiple agent assignment system
     *
     * @param int $conversationId
     * @return bool
     */
    public function ownsConversation(int $conversationId): bool
    {
        return $this->ownedConversations()
            ->where('conversation_id', $conversationId)
            ->exists();
    }

    // ============ HELPER METHODS ============

    /**
     * Check if user has access to a specific channel
     * NEW: Uses the department-based channel access system
     */
    public function hasChannelAccess(int $channelId): bool
    {
        if ($this->isSuperAdmin()) {
            return true; // Super admin has access to all channels
        }

        // Check user_channels table for explicit access
        return $this->channels()->where('channels.id', $channelId)->exists();
    }

    /**
     * Get all channels this user has access to
     * NEW: Uses the department-based channel access system
     */
    public function getAccessibleChannels()
    {
        if ($this->isSuperAdmin()) {
            // Super admin has access to all channels
            return Channel::all();
        }

        // Return channels from user_channels table
        return $this->channels()->get();
    }

    /**
     * Get all channels available to assign (from user's departments)
     * Used when admin is creating/editing agents
     * NEW: Department-based access system
     */
    public function getAssignableChannels()
    {
        if ($this->isSuperAdmin()) {
            return Channel::all();
        }

        // Get channels from departments this user is assigned to
        return $this->departmentChannels()->get();
    }

    /**
     * Check if user has access to a specific company
     * NEW: Department-based access system
     */
    public function hasCompanyAccess(int $companyId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->companies()->where('companies.id', $companyId)->exists();
    }

    /**
     * Check if user has access to a specific department
     * NEW: Department-based access system
     */
    public function hasDepartmentAccess(int $departmentId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->departments()->where('departments.id', $departmentId)->exists();
    }

    /**
     * Get companies this user has access to
     * NEW: Department-based access system
     */
    public function getAccessibleCompanies()
    {
        if ($this->isSuperAdmin()) {
            return Company::all();
        }

        return $this->companies()->get();
    }

    /**
     * Get departments this user has access to
     * NEW: Department-based access system
     */
    public function getAccessibleDepartments()
    {
        if ($this->isSuperAdmin()) {
            return Department::active()->get();
        }

        return $this->departments()->where('is_active', true)->get();
    }

    /**
     * Sync user's company assignments
     * NEW: Department-based access system
     */
    public function syncCompanies(array $companyIds, ?int $assignedBy = null): void
    {
        $pivotData = [];
        foreach ($companyIds as $companyId) {
            $pivotData[$companyId] = [
                'assigned_by' => $assignedBy,
                'assigned_at' => now(),
            ];
        }
        $this->companies()->sync($pivotData);
    }

    /**
     * Sync user's department assignments
     * NEW: Department-based access system
     */
    public function syncDepartments(array $departmentIds, ?int $assignedBy = null): void
    {
        $pivotData = [];
        foreach ($departmentIds as $departmentId) {
            $pivotData[$departmentId] = [
                'assigned_by' => $assignedBy,
                'assigned_at' => now(),
            ];
        }
        $this->departments()->sync($pivotData);
    }

    /**
     * Sync user's channel assignments
     * NEW: Department-based access system
     */
    public function syncChannels(array $channelIds, ?int $grantedBy = null): void
    {
        $pivotData = [];
        foreach ($channelIds as $channelId) {
            $pivotData[$channelId] = [
                'granted_by' => $grantedBy,
                'granted_at' => now(),
            ];
        }
        $this->channels()->sync($pivotData);
    }

    /**
     * Grant channel access to user
     * NEW: Department-based access system
     */
    public function grantChannelAccess(int $channelId, ?int $grantedBy = null): void
    {
        $this->channels()->syncWithoutDetaching([
            $channelId => [
                'granted_by' => $grantedBy,
                'granted_at' => now(),
            ]
        ]);
    }

    /**
     * Revoke channel access from user
     * NEW: Department-based access system
     */
    public function revokeChannelAccess(int $channelId): void
    {
        $this->channels()->detach($channelId);
    }

    public static function getUserCounts()
{
    $totals = User::selectRaw('
        count(*) as total,
        sum(status = "active") as active,
        sum(status = "inactive") as inactive,
        sum(status = "deleted") as deleted,
        sum(roles.name = "admin") as admins
    ')
    ->leftJoin('model_has_roles', 'users.id', '=', 'model_has_roles.model_id')
    ->leftJoin('roles', 'model_has_roles.role_id', '=', 'roles.id')
    ->when(!auth()->user()->hasRole('super_admin'), function ($query) {
        // Exclude 'super_admin' role if not logged in as super_admin
        $query->whereDoesntHave('roles', function($q) {
            $q->where('name', 'super_admin');
        });
    })
    ->first();

    return [
        'total' => $totals->total,
        'active' => $totals->active,
        'inactive' => $totals->inactive,
        'deleted' => $totals->deleted,
        'admins' => $totals->admins,
    ];
}
}
