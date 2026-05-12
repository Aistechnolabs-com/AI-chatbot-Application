<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupMembershipAudit extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'conversation_id',
        'participant_phone',
        'participant_name',
        'event_type',
        'performed_by_phone',
        'performed_by_name',
        'notification_sent',
        'notification_sent_at',
        'notification_status',
        'notification_error',
        'notification_message_id',
        'raw_payload',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'notification_sent' => 'boolean',
        'notification_sent_at' => 'datetime',
        'raw_payload' => 'array',
    ];

    /**
     * Get the conversation this audit belongs to.
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Scope to filter by event type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('event_type', $type);
    }

    /**
     * Scope for removal events.
     */
    public function scopeRemovals($query)
    {
        return $query->where('event_type', 'removed');
    }

    /**
     * Scope for recent events.
     */
    public function scopeRecent($query, int $hours = 24)
    {
        return $query->where('created_at', '>=', now()->subHours($hours));
    }

    /**
     * Check if a duplicate audit already exists (to prevent duplicate notifications).
     */
    public static function isDuplicate(int $conversationId, string $participantPhone, string $eventType, int $withinMinutes = 5): bool
    {
        return self::where('conversation_id', $conversationId)
            ->where('participant_phone', $participantPhone)
            ->where('event_type', $eventType)
            ->where('created_at', '>=', now()->subMinutes($withinMinutes))
            ->exists();
    }
}
