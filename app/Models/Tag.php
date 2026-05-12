<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Tag extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    /**
     * Activity Log Configuration
     */
    public static function getActivityLogModule(): string
    {
        return 'tags';
    }

    /**
     * Cache duration in seconds (1 hour)
     */
    const CACHE_DURATION = 3600;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'description',
        'color',
        'is_active',
        'created_by',
        'updated_by',
        'department_id',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * The accessors to append to the model's array form.
     * Removed conversations_count from appends to prevent N+1 queries
     */
    // protected $appends = ['conversations_count'];

    /**
     * Get the user who created this tag.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated this tag.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get the department this tag belongs to.
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get the conversations that have this tag.
     */
    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_tag')
            ->withPivot('assigned_by', 'notes')
            ->withTimestamps();
    }

    /**
     * Scope: Only active tags
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope: Only inactive tags
     */
    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }

    /**
     * Scope: Search by name or description
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        });
    }

    /**
     * Scope: Created by specific user
     */
    public function scopeCreatedBy($query, $userId)
    {
        return $query->where('created_by', $userId);
    }

    /**
     * Scope: Filter by department
     */
    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    /**
     * Scope: Get global tags or tags for a specific department
     */
    public function scopeGlobalOrDepartment($query, $departmentId)
    {
        return $query->where(function ($q) use ($departmentId) {
            $q->whereNull('department_id') // Global tags
                ->orWhere('department_id', $departmentId); // Department-specific tags
        });
    }

    /**
     * Get the badge HTML for this tag
     */
    public function getBadgeAttribute()
    {
        $status = $this->is_active ? 'Active' : 'Inactive';
        $color = $this->is_active ? 'success' : 'secondary';
        return "<span class='badge badge-{$color}'>{$status}</span>";
    }

    /**
     * Get the colored tag display
     */
    public function getColoredNameAttribute()
    {
        return "<span class='badge' style='background-color: {$this->color}; color: white;'>{$this->name}</span>";
    }

    /**
     * Check if tag is used in any conversation
     * Uses exists() for better performance than count()
     */
    public function isUsed(): bool
    {
        return $this->conversations()->exists();
    }

    /**
     * Get conversations count efficiently
     * This should be used with withCount() in queries
     */
    public function getConversationsCountAttribute()
    {
        // If loaded with withCount, use that value
        if (array_key_exists('conversations_count', $this->attributes)) {
            return $this->attributes['conversations_count'];
        }

        // Fallback to query (less efficient)
        return $this->conversations()->count();
    }

    /**
     * Get all active tags for AI assistant
     * Returns tags with name and description for AI processing
     * Cached for 1 hour
     */
    public static function getForAI(): array
    {
        return Cache::remember('tags.for_ai', self::CACHE_DURATION, function () {
            return self::active()
                ->select('id', 'name', 'description', 'color')
                ->orderBy('name')
                ->get()
                ->map(function ($tag) {
                    return [
                        'id' => $tag->id,
                        'name' => $tag->name,
                        'description' => $tag->description,
                        'color' => $tag->color,
                    ];
                })
                ->toArray();
        });
    }

    /**
     * Get statistics efficiently using single query
     */
    public static function getStatistics(?int $userId = null): array
    {
        $cacheKey = $userId ? "tags.statistics.user.{$userId}" : 'tags.statistics.global';

        return Cache::remember($cacheKey, self::CACHE_DURATION, function () use ($userId) {
            $baseQuery = self::query();

            $stats = [
                'total' => (clone $baseQuery)->count(),
                'active' => (clone $baseQuery)->where('is_active', true)->count(),
                'inactive' => (clone $baseQuery)->where('is_active', false)->count(),
                'my_tags' => 0, // Default value
            ];

            if ($userId) {
                $stats['my_tags'] = (clone $baseQuery)->where('created_by', $userId)->count();
            }

            return $stats;
        });
    }

    /**
     * Get tags with conversation counts efficiently
     */
    public static function withConversationCounts()
    {
        return self::withCount('conversations');
    }

    /**
     * Clear all tag-related caches
     */
    public static function clearCache(?int $userId = null): void
    {
        // Clear common caches
        Cache::forget('tags.for_ai');
        Cache::forget('tags.statistics.global');
        Cache::forget('tags.active.select');
        Cache::forget('tags.analytics');

        // Clear user-specific cache if userId provided
        if ($userId) {
            Cache::forget("tags.statistics.user.{$userId}");
        }

        // Clear popular tags caches (with different limits)
        for ($i = 5; $i <= 50; $i += 5) {
            Cache::forget("tags.popular.{$i}");
        }

        // If using Redis, clear all user statistics at once
        try {
            $cacheDriver = config('cache.default');
            if ($cacheDriver === 'redis' && !$userId) {
                $redis = Cache::getRedis();
                $keys = $redis->keys(config('cache.prefix', '') . ':tags.statistics.user.*');
                if (!empty($keys)) {
                    // Remove prefix from keys for deletion
                    $prefix = config('cache.prefix', '');
                    $keysToDelete = array_map(function ($key) use ($prefix) {
                        return $prefix ? str_replace($prefix . ':', '', $key) : $key;
                    }, $keys);
                    foreach ($keysToDelete as $key) {
                        Cache::forget($key);
                    }
                }
            }
        } catch (\Exception $e) {
            // Silently fail if Redis is not available
            Log::debug('Could not clear Redis user caches: ' . $e->getMessage());
        }
    }

    /**
     * Boot method to clear cache on model events
     */
    protected static function boot()
    {
        parent::boot();

        // Clear cache when tags are created, updated, or deleted
        static::created(function () {
            self::clearCache();
        });

        static::updated(function () {
            self::clearCache();
        });

        static::deleted(function () {
            self::clearCache();
        });

        static::restored(function () {
            self::clearCache();
        });
    }
}
