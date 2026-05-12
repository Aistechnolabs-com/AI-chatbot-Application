<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserChannelPreference extends Model
{
    protected $fillable = [
        'user_id',
        'visible_channel_ids',
    ];

    protected $casts = [
        'visible_channel_ids' => 'array',
    ];

    /**
     * Get the user that owns the preference.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
