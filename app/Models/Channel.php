<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Channel extends Model
{
    use HasFactory, LogsActivity;

    /**
     * Activity Log Configuration
     */
    public static function getActivityLogModule(): string
    {
        return 'channels';
    }

    public static function getExcludedLogFields(): array
    {
        return [
            'updated_at',
            'created_at',
            'configuration',
        ];
    }

    protected $fillable = [
        'name',
        'type',
        'description',
        'configuration',
        'is_active',
        'created_by',
        'chatwoot_inbox_id',
        'company_id',
        'department_id',
        'primary_department_id',
        'short_code',
        'periskope_account_id',
    ];

    protected $casts = [
        'configuration' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Get the company that owns this channel.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the department that directly owns this channel (old single-department ownership).
     * @deprecated Use departments() for the new many-to-many relationship
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get the primary department for this channel (used for lead ID generation).
     */
    public function primaryDepartment(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'primary_department_id');
    }

    /**
     * Get all departments this channel is assigned to (NEW many-to-many).
     * Channels can belong to multiple departments.
     * NEW: Department-based channel access system
     */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'department_channels', 'channel_id', 'department_id')
                    ->withPivot('assigned_by', 'assigned_at')
                    ->withTimestamps();
    }

    /**
     * Get the user who created this channel.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get all users who have explicit access to this channel (NEW system).
     * NEW: Department-based channel access system
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_channels', 'channel_id', 'user_id')
            ->withPivot('granted_by', 'granted_at')
            ->withTimestamps();
    }

    /**
     * Get all admins who have access to this channel (NEW system).
     * NEW: Department-based channel access system
     */
    public function admins(): BelongsToMany
    {
        return $this->users()->whereHas('roles', function ($query) {
            $query->where('name', 'admin');
        });
    }

    /**
     * Get all agents who have access to this channel (NEW system).
     * NEW: Department-based channel access system
     */
    public function agents(): BelongsToMany
    {
        return $this->users()->whereHas('roles', function ($query) {
            $query->where('name', 'agent');
        });
    }

    /**
     * Get all conversations for this channel.
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * Get the Periskope account associated with this channel.
     */
    public function periskopeAccount(): BelongsTo
    {
        return $this->belongsTo(PeriskopeAccount::class);
    }

    /**
     * Get all WhatsApp templates for this channel.
     */
    public function whatsappTemplates(): HasMany
    {
        return $this->hasMany(WhatsappTemplate::class, 'inbox_id', 'chatwoot_inbox_id');
    }

    /**
     * Check if a specific user has access to this channel (NEW system).
     * NEW: Department-based channel access system
     */
    public function hasUserAccess(int $userId): bool
    {
        return $this->users()->where('user_channels.user_id', $userId)->exists();
    }

    /**
     * Check if a specific admin has access to this channel.
     * Updated to use new user_channels table
     */
    public function hasAdminAccess(int $adminId): bool
    {
        return $this->hasUserAccess($adminId);
    }

    /**
     * Grant access to a user for this channel (NEW system).
     * NEW: Department-based channel access system
     */
    public function grantAccessToUser(int $userId, int $grantedBy): void
    {
        $this->users()->syncWithoutDetaching([
            $userId => [
                'granted_by' => $grantedBy,
                'granted_at' => now(),
            ]
        ]);
    }

    /**
     * Grant access to an admin for this channel.
     * Updated to use new system
     */
    public function grantAccessToAdmin(int $adminId, int $grantedBy): void
    {
        $this->grantAccessToUser($adminId, $grantedBy);
    }

    /**
     * Revoke access from a user for this channel (NEW system).
     * NEW: Department-based channel access system
     */
    public function revokeAccessFromUser(int $userId): void
    {
        $this->users()->detach($userId);
    }

    /**
     * Revoke access from an admin for this channel.
     * Updated to use new system
     */
    public function revokeAccessFromAdmin(int $adminId): void
    {
        $this->revokeAccessFromUser($adminId);
    }

    /**
     * Get all users who have access to this channel.
     * NEW: Department-based channel access system
     */
    public function getAccessibleUsers()
    {
        return $this->users()->where('status', 'active')->get();
    }

    /**
     * Get all agents who have access to this channel.
     * NEW: Uses user_channels table directly
     */
    public function getAccessibleAgents()
    {
        return $this->agents()->where('status', 'active')->get();
    }

    /**
     * Sync departments for this channel.
     * NEW: Department-based channel access system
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
     * Grant access to a department for this channel.
     * NEW: Department-based channel access system
     */
    public function grantAccessToDepartment(int $departmentId, ?int $assignedBy = null): void
    {
        $this->departments()->syncWithoutDetaching([
            $departmentId => [
                'assigned_by' => $assignedBy,
                'assigned_at' => now(),
            ]
        ]);
    }

    /**
     * Revoke access from a department for this channel.
     * NEW: Department-based channel access system
     */
    public function revokeAccessFromDepartment(int $departmentId): void
    {
        $this->departments()->detach($departmentId);
    }

    /**
     * Scope to get active channels only.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get channels by type.
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope to get channels by department.
     */
    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }
}
