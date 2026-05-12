<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class General extends Model
{
    protected $table = 'general';

    protected $fillable = [
        'global_ai_enabled',
        'updated_by',
    ];

    protected $casts = [
        'global_ai_enabled' => 'boolean',
    ];

    /**
     * Get the user who last updated this setting
     */
    public function updatedByUser()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get the global AI status (singleton pattern)
     */
    public static function getGlobalAIStatus(): bool
    {
        $general = self::first();
        return $general ? $general->global_ai_enabled : false;
    }

    /**
     * Set the global AI status
     */
    public static function setGlobalAIStatus(bool $status, ?int $userId = null): void
    {
        $general = self::first();
        if ($general) {
            $general->update([
                'global_ai_enabled' => $status,
                'updated_by' => $userId,
            ]);
        } else {
            // Create if doesn't exist
            self::create([
                'global_ai_enabled' => $status,
                'updated_by' => $userId,
            ]);
        }
    }
}
