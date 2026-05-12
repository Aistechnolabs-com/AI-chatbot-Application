<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Label extends Model
{
    use HasFactory, LogsActivity;

    /**
     * Activity Log Configuration
     */
    public static function getActivityLogModule(): string
    {
        return 'labels';
    }

    protected $fillable = [
        'name',
        'color',
        'description',
        'is_global',
        'created_by',
        'updated_by',
        'is_active',
        'usage_count',
        'department_id',
    ];

    protected $casts = [
        'is_global' => 'boolean',
        'is_active' => 'boolean',
        'usage_count' => 'integer',
    ];

    /**
     * Relationships
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get the department this label belongs to (legacy - single department).
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
    
    /**
     * Get all departments this label belongs to (new - multiple departments).
     */
    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'department_label')
            ->withTimestamps();
    }

    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_label')
            ->withPivot('assigned_by', 'assigned_at')
            ->withTimestamps();
    }

    /**
     * Scopes
     */

    // Get only active labels
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // Get only global labels (visible to all)
    public function scopeGlobal($query)
    {
        return $query->where('is_global', true);
    }

    // Get only individual labels (visible to creator only)
    public function scopeIndividual($query)
    {
        return $query->where('is_global', false);
    }

    // Get labels accessible by a specific user
    // Returns: Global labels + Individual labels created by the user
    public function scopeAccessibleByUser($query, User $user)
    {
        return $query->where(function ($q) use ($user) {
            $q->where('is_global', true) // All global labels
                ->orWhere('created_by', $user->id); // Or individual labels created by this user
        });
    }

    // Get labels created by a specific user
    public function scopeCreatedBy($query, $userId)
    {
        return $query->where('created_by', $userId);
    }

    // Order by most used
    public function scopePopular($query)
    {
        return $query->orderBy('usage_count', 'desc');
    }

    // Order by name
    public function scopeOrdered($query)
    {
        return $query->orderBy('name', 'asc');
    }

    /**
     * Scope: Filter by department
     */
    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    /**
     * Scope: Get global labels or labels for a specific department
     */
    public function scopeGlobalOrDepartment($query, $departmentId)
    {
        return $query->where(function ($q) use ($departmentId) {
            $q->whereNull('department_id') // Global labels
                ->orWhere('department_id', $departmentId); // Department-specific labels
        });
    }

    /**
     * Helper Methods
     */

    /**
     * Check if label is visible to a specific user
     * 
     * Visibility Rules:
     * - Super Admin: Can see all labels
     * - Individual labels (is_global=false): Only visible to creator
     * - Global labels (is_global=true): Only visible if label has at least one 
     *   department that the user has access to
     */
    public function isVisibleTo(User $user): bool
    {
        // Super Admin sees all labels
        if ($user->hasRole('super_admin')) {
            return true;
        }
        
        // Individual labels are only visible to their creator
        if (!$this->is_global) {
            return $this->created_by === $user->id;
        }
        
        // Global labels: Check if label has at least one department 
        // that matches user's departments
        $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
        
        // If user has no departments, they can't see any global labels
        if (empty($userDepartmentIds)) {
            return false;
        }
        
        // Check if label's departments overlap with user's departments
        return $this->departments()->whereIn('departments.id', $userDepartmentIds)->exists();
    }

    // Increment usage count
    public function incrementUsage(): void
    {
        $this->increment('usage_count');
    }

    // Decrement usage count
    public function decrementUsage(): void
    {
        if ($this->usage_count > 0) {
            $this->decrement('usage_count');
        }
    }

    /**
     * Accessors
     */

    // Get label type as string
    public function getTypeAttribute(): string
    {
        return $this->is_global ? 'Global' : 'Individual';
    }

    // Get label badge HTML
    public function getBadgeHtmlAttribute(): string
    {
        return sprintf(
            '<span class="badge" style="background-color: %s; color: white;">%s</span>',
            $this->color,
            $this->name
        );
    }
}
