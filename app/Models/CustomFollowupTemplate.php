<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomFollowupTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'short_code',
        'title',
        'content',
        'is_active',
        'order',
        'description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    /**
     * Scope for active templates.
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
     * Get template by short code.
     */
    public static function getByShortCode(string $shortCode): ?self
    {
        return static::where('short_code', $shortCode)->active()->first();
    }

    /**
     * Get all active templates as key-value pairs.
     */
    public static function getActiveTemplates(): array
    {
        return static::active()
            ->ordered()
            ->get()
            ->pluck('content', 'short_code')
            ->toArray();
    }

    /**
     * Get templates for dropdown options.
     */
    public static function getOptionsArray(): array
    {
        return static::active()
            ->ordered()
            ->get()
                    ->pluck('title', 'short_code')
            ->toArray();
    }

    /**
     * Validate short code format.
     */
    public static function isValidShortCode(string $shortCode): bool
    {
        return preg_match('/^followup_\d+$/', $shortCode);
    }

    /**
     * Get the follow-up number from short code.
     */
    public function getFollowUpNumberAttribute(): int
    {
        return (int) str_replace('followup_', '', $this->short_code);
    }

    /**
     * Check if this is the first follow-up template.
     */
    public function getIsFirstAttribute(): bool
    {
        return $this->order === 1;
    }

    /**
     * Check if this is the last follow-up template.
     */
    public function getIsLastAttribute(): bool
    {
        $maxOrder = static::active()->max('order');
        return $this->order === $maxOrder;
    }
}  