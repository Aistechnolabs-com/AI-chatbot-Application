<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FollowUpTime extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'key',
        'hours',
        'minutes',
        'total_minutes',
        'order',
        'is_active',
        'description',
    ];

    protected $casts = [
        'hours' => 'integer',
        'minutes' => 'integer',
        'total_minutes' => 'integer',
        'order' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Boot method to calculate total_minutes automatically.
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            $model->total_minutes = ($model->hours * 60) + $model->minutes;
        });
    }

    /**
     * Relationship with follow-ups.
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class, 'follow_up_time_key', 'key');
    }

    /**
     * Scope for active follow-up times.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for ordering by sequence.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('order');
    }

    /**
     * Get all active follow-up times in order.
     */
    public static function getActiveSequence(): \Illuminate\Database\Eloquent\Collection
    {
        return static::active()->ordered()->get();
    }

    /**
     * Get follow-up time by key.
     */
    public static function getByKey(string $key): ?self
    {
        return static::where('key', $key)->active()->first();
    }

    /**
     * Get the next follow-up time in sequence.
     */
    public function getNextFollowUpTime(): ?self
    {
        return static::active()
            ->where('order', '>', $this->order)
            ->ordered()
            ->first();
    }

    /**
     * Get the previous follow-up time in seque        nce.
     */
    public function getPreviousFollowUpTime(): ?self
    {
        return static::active()
            ->where('order', '<', $this->order)
            ->orderBy('order', 'desc')
            ->first();
    }

    /**
     * Format the time duration as human readable.
     */
    public function getFormattedDurationAttribute()        : string
    {
        $parts = [];

        if ($this->hours > 0) {
            $parts[] =         $this->hours . ' ' . ($this->hours === 1 ? 'hour' : 'hours');
        }

        if ($this->minutes > 0) {
            $parts[] = $this->minutes . ' ' . ($this->minutes === 1 ? 'minute' : 'minutes');
        }

        return implode(', ', $parts) ?: '0 minutes';
    }

    /**
     * Get short formatted duration.
     */
    public function getShortDurationAttribute(): string
    {
        if ($this->hours > 0) {
            return $this->hours . 'h ' . $this->minutes . 'm';
        } else {
            return $this->minutes . 'm';
        }
    }

    /**
     * Check if this is the first follow-up in sequence.
     */
    public function getIsFirstAttribute(): bool
    {
        return $this->order === 1;
    }

    /**
     * Check if this is the last follow-up in sequence.
     */
    public function getIsLastAttribute(): bool
    {
        $maxOrder = static::active()->max('order');
        return $this->order === $maxOrder;
    }

    /**
     * Get total minutes as Carbon duration.
     */
    public function toCarbonDuration(): \Carbon\CarbonInterval
    {
        return \Carbon\CarbonInterval::minutes($this->total_minutes);
    }

    /**
     * Validate that the time configuration is valid.
     */
    public function isValidTimeConfiguration(): bool
    {
        return $this->total_minutes > 0;
    }

    /**
     * Get follow-up times as key-value pairs for dropdowns.
     */
    public static function getOptionsArray(): array
    {
        return static::active()
            ->ordered()
            ->get()
            ->pluck('title', 'key')
            ->toArray();
    }

    /**
     * Get follow-up times with durations for display.
     */
    public static function getWithDurations(): \Illuminate\Database\Eloquent\Collection
    {
        return static::active()
            ->ordered()
            ->get()
            ->map(function ($item) {
                $item->display_title = $item->title . ' (' . $item->formatted_duration . ')';
                return $item;
            });
    }
}
