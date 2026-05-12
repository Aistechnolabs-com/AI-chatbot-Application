<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    /**
     * Activity Log Configuration
     */
    public static function getActivityLogModule(): string
    {
        return 'companies';
    }

    public function getActivityLogName(): string
    {
        return $this->company_name ?? 'Company #' . $this->id;
    }

    protected $fillable = [
        'company_name',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * RELATIONSHIPS
     */

    /**
     * Get all departments for this company.
     */
    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    /**
     * Get only active departments for this company.
     */
    public function activeDepartments(): HasMany
    {
        return $this->hasMany(Department::class)->where('is_active', true);
    }

    /**
     * Get all users assigned to this company.
     * NEW: Department-based access system
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_companies', 'company_id', 'user_id')
                    ->withPivot('assigned_by', 'assigned_at')
                    ->withTimestamps();
    }

    /**
     * Get all admins assigned to this company.
     * NEW: Department-based access system
     */
    public function admins(): BelongsToMany
    {
        return $this->users()->whereHas('roles', function ($query) {
            $query->where('name', 'admin');
        });
    }

    /**
     * Get all agents assigned to this company.
     * NEW: Department-based access system
     */
    public function agents(): BelongsToMany
    {
        return $this->users()->whereHas('roles', function ($query) {
            $query->where('name', 'agent');
        });
    }

    /**
     * Get all channels in this company (through departments).
     * NEW: Department-based access system
     */
    public function channels()
    {
        $departmentIds = $this->departments()->pluck('id');
        
        return Channel::whereHas('departments', function ($query) use ($departmentIds) {
            $query->whereIn('departments.id', $departmentIds);
        });
    }

    /**
     * Get count of users assigned to this company.
     * NEW: Department-based access system
     */
    public function getUsersCount(): int
    {
        return $this->users()->count();
    }
}
