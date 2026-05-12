<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    /**
     * Activity Log Configuration
     */
    public static function getActivityLogModule(): string
    {
        return 'departments';
    }

    public function getActivityLogName(): string
    {
        return $this->department_name ?? 'Department #' . $this->id;
    }

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'department_name',
        'lead_id_prefix',
        'company_id',
        'description',
        'is_active',
        'created_by',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * RELATIONSHIPS
     */

    /**
     * Get the company that owns this department.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the user who created this department.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get all clients in this department.
     */
    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    /**
     * Get all meetings in this department.
     */
    public function meetings(): HasMany
    {
        return $this->hasMany(Meeting::class);
    }

    /**
     * Get all channels directly owned by this department (old single-department ownership).
     * @deprecated Use accessibleChannels() for the new many-to-many relationship
     */
    public function channels(): HasMany
    {
        return $this->hasMany(Channel::class);
    }

    /**
     * Get all channels this department has access to (NEW many-to-many).
     * Channels can belong to multiple departments.
     * NEW: Department-based channel access system
     */
    public function accessibleChannels(): BelongsToMany
    {
        return $this->belongsToMany(Channel::class, 'department_channels', 'department_id', 'channel_id')
                    ->withPivot('assigned_by', 'assigned_at')
                    ->withTimestamps();
    }

    /**
     * Get all users assigned to this department.
     * NEW: Department-based access system
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_departments', 'department_id', 'user_id')
                    ->withPivot('assigned_by', 'assigned_at')
                    ->withTimestamps();
    }

    /**
     * Get all admins assigned to this department.
     * NEW: Department-based access system
     */
    public function admins(): BelongsToMany
    {
        return $this->users()->whereHas('roles', function ($query) {
            $query->where('name', 'admin');
        });
    }

    /**
     * Get all agents assigned to this department.
     * NEW: Department-based access system
     */
    public function agents(): BelongsToMany
    {
        return $this->users()->whereHas('roles', function ($query) {
            $query->where('name', 'agent');
        });
    }

    /**
     * Get all tags in this department.
     */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    /**
     * Get all labels in this department.
     */
    public function labels(): HasMany
    {
        return $this->hasMany(Label::class);
    }

    /**
     * SCOPES
     */

    /**
     * Scope to get only active departments.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get only inactive departments.
     */
    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    /**
     * Scope to filter departments by company.
     */
    public function scopeByCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Scope to search departments by name or description.
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('department_name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        });
    }

    /**
     * HELPER METHODS
     */

    /**
     * Check if department is active.
     */
    public function isActive(): bool
    {
        return $this->is_active === true;
    }

    /**
     * Get the count of clients in this department.
     */
    public function getClientsCount(): int
    {
        return $this->clients()->count();
    }

    /**
     * Get the count of meetings in this department.
     */
    public function getMeetingsCount(): int
    {
        return $this->meetings()->count();
    }

    /**
     * Get the count of channels in this department.
     */
    public function getChannelsCount(): int
    {
        return $this->channels()->count();
    }

    /**
     * Get department status badge class.
     */
    public function getStatusBadgeClass(): string
    {
        return $this->isActive() ? 'bg-success' : 'bg-secondary';
    }

    /**
     * Get department status text.
     */
    public function getStatusText(): string
    {
        return $this->isActive() ? 'Active' : 'Inactive';
    }

    /**
     * Sync channels assigned to this department.
     * NEW: Department-based channel access system
     */
    public function syncChannels(array $channelIds, ?int $assignedBy = null): void
    {
        $pivotData = [];
        foreach ($channelIds as $channelId) {
            $pivotData[$channelId] = [
                'assigned_by' => $assignedBy,
                'assigned_at' => now(),
            ];
        }
        $this->accessibleChannels()->sync($pivotData);
    }

    /**
     * Grant channel access to this department.
     * NEW: Department-based channel access system
     */
    public function grantChannelAccess(int $channelId, ?int $assignedBy = null): void
    {
        $this->accessibleChannels()->syncWithoutDetaching([
            $channelId => [
                'assigned_by' => $assignedBy,
                'assigned_at' => now(),
            ]
        ]);
    }

    /**
     * Revoke channel access from this department.
     * NEW: Department-based channel access system
     */
    public function revokeChannelAccess(int $channelId): void
    {
        $this->accessibleChannels()->detach($channelId);
    }

    /**
     * Get count of accessible channels (new many-to-many).
     * NEW: Department-based channel access system
     */
    public function getAccessibleChannelsCount(): int
    {
        return $this->accessibleChannels()->count();
    }

    /**
     * Get count of users in this department.
     * NEW: Department-based access system
     */
    public function getUsersCount(): int
    {
        return $this->users()->count();
    }
}