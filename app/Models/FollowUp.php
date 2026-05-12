<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class FollowUp extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'client_id',
        'conversation_id',
        'inbox_id',
        'account_id',
        'follow_up_time',
        'follow_up_order',
        'follow_up_time_key',
        'client_last_message_time',
        'channel_id',
        'status',
        'is_meeting_scheduled',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'follow_up_time' => 'datetime',
        'client_last_message_time' => 'datetime',
        'is_meeting_scheduled' => 'boolean',
    ];

        /**
     * Boot the model to add automatic cleanup.
     */
    protected static function boot()
    {
        parent::boot();

        // Note: Automatic history creation is now handled by markCompleted(), markFailed(), and resetForClient() methods
        // The follow_ups table now only contains pending follow-ups
        // All completed/cancelled/failed follow-ups are stored in follow_up_histories table only
    }

    /**
     * Get follow-up time in IST for display
     */
    public function getFollowUpTimeIstAttribute()
    {
        return $this->follow_up_time ? $this->follow_up_time->setTimezone('Asia/Kolkata') : null;
    }

    /**
     * Get client last message time in IST for display
     */
    public function getClientLastMessageTimeIstAttribute()
    {
        return $this->client_last_message_time ? $this->client_last_message_time->setTimezone('Asia/Kolkata') : null;
    }

    /**
     * Get created at time in IST for display
     */
    public function getCreatedAtIstAttribute()
    {
        return $this->created_at ? $this->created_at->setTimezone('Asia/Kolkata') : null;
    }

    /**
     * Get updated at time in IST for display
     */
    public function getUpdatedAtIstAttribute()
    {
        return $this->updated_at ? $this->updated_at->setTimezone('Asia/Kolkata') : null;
    }

    /**
     * Follow-up intervals in minutes
     */
    const FOLLOW_UP_INTERVALS = [
        'followup1' => 10,      // 10 minutes
        'followup2' => 30,      // 30 minutes
        'followup3' => 60,      // 1 hour
        'followup4' => 360,     // 6 hours
        'followup5' => 720,     // 12 hours
        'followup6' => 1380,    // 23 hours
        'followup7' => 2880,    // 48 hours
        'followup8' => 10080,   // 7 days
    ];

    /**
     * Get the client that owns the follow-up.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Get the conversation that owns the follow-up.
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Get the follow-up time configuration.
     */
    public function followUpTime(): BelongsTo
    {
        return $this->belongsTo(FollowUpTime::class, 'follow_up_time_key', 'key');
    }

    /**
     * Get the follow-up histories for this follow-up.
     */
    public function histories(): HasMany
    {
        return $this->hasMany(FollowUpHistory::class, 'original_follow_up_id');
    }

    /**
     * Scope a query to only include pending follow-ups.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope a query to only include follow-ups that are due.
     */
    public function scopeDue($query)
    {
        return $query->where('follow_up_time', '<=', now())
                    ->where('status', 'pending');
    }

    /**
     * Scope a query to only include follow-ups for a specific client.
     */
    public function scopeForClient($query, $clientId)
    {
        return $query->where('client_id', $clientId);
    }

    /**
     * Scope a query to only include follow-ups for a specific inbox.
     */
    public function scopeForInbox($query, $inboxId)
    {
        return $query->where('inbox_id', $inboxId);
    }

    /**
     * Scope a query to only include follow-ups that are not paused due to meetings.
     */
    public function scopeNotPaused($query)
    {
        return $query->where('is_meeting_scheduled', false);
    }

    /**
     * Get the next follow-up order.
     */
    public function getNextFollowUpOrder(): ?string
    {
        $orders = array_keys(self::FOLLOW_UP_INTERVALS);
        $currentIndex = array_search($this->follow_up_order, $orders);

        if ($currentIndex !== false && $currentIndex < count($orders) - 1) {
            return $orders[$currentIndex + 1];
        }

        return null; // No more follow-ups
    }

    /**
     * Mark follow-up as completed.
     */
    public function markAsCompleted(): void
    {
        $this->update(['status' => 'completed']);
    }

    /**
     * Pause follow-up due to meeting scheduling.
     */
    public function pauseForMeeting(): void
    {
        $this->update([
            'status' => 'paused',
            'is_meeting_scheduled' => true,
        ]);
    }

    /**
     * Resume follow-up after meeting completion.
     */
    public function resumeAfterMeeting(): void
    {
        $this->update([
            'status' => 'pending',
            'is_meeting_scheduled' => false,
            'client_last_message_time' => now(), // Reset the timer
        ]);
    }

    /**
     * Cancel follow-up.
     */
    public function cancel(): void
    {
        $this->update(['status' => 'cancelled']);
    }

    /**
     * Check if follow-up is overdue.
     */
    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'pending' && $this->follow_up_time->isPast();
    }

    /**
     * Get human-readable time until follow-up.
     */
    public function getTimeUntilFollowUpAttribute(): string
    {
        if ($this->follow_up_time->isPast()) {
            return 'Overdue by ' . $this->follow_up_time->diffForHumans();
        }

        return 'Due ' . $this->follow_up_time->diffForHumans();
    }

    /**
     * Get the follow-up interval in minutes for current order.
     */
    public function getIntervalMinutesAttribute(): int
    {
        return self::FOLLOW_UP_INTERVALS[$this->follow_up_order] ?? 0;
    }

    /**
     * Get the follow-up interval in minutes (dynamic from database or fallback to constant).
     */
    public function getFollowUpIntervalMinutes(): int
    {
        // Try to get from dynamic follow-up time
        if ($this->follow_up_time_key && $this->followUpTime) {
            return $this->followUpTime->total_minutes;
        }

        // Fallback to static intervals
        return static::FOLLOW_UP_INTERVALS[$this->follow_up_time_key] ?? 10;
    }

    /**
     * Get the next follow-up time configuration.
     */
    public function getNextFollowUpTimeConfig(): ?FollowUpTime
    {
        if (!$this->followUpTime) {
            return null;
        }

        return $this->followUpTime->getNextFollowUpTime();
    }

    /**
     * Get dynamic follow-up intervals from database.
     */
    public static function getDynamicFollowUpIntervals(): array
    {
        $intervals = [];
        $followUpTimes = FollowUpTime::getActiveSequence();

        foreach ($followUpTimes as $time) {
            $intervals[$time->key] = $time->total_minutes;
        }

        return $intervals ?: static::FOLLOW_UP_INTERVALS;
    }

    /**
     * Mark this follow-up as completed and create history record.
     * Then delete from follow_ups table since it's stored in history.
     */
    public function markCompleted(string $messageSent, array $metadata = []): FollowUpHistory
    {
        // Create history record
        $history = FollowUpHistory::create([
            'client_id' => $this->client_id,
            'conversation_id' => $this->conversation_id,
            'follow_up_time_id' => $this->follow_up_time_id ?? null,
            'original_follow_up_id' => $this->id,
            'follow_up_order' => $this->follow_up_order,
            'order_sequence' => $this->getOrderSequence(),
            'message_sent' => $messageSent,
            'scheduled_time' => $this->follow_up_time,
            'sent_time' => now(),
            'status' => 'completed',
            'channel_type' => $this->channel_type,
            'channel_id' => is_numeric($this->channel_id) ? $this->channel_id : null,
            'inbox_id' => $this->inbox_id,
            'metadata' => $metadata
        ]);

        // Delete the follow-up from main table since it's now stored in history
        $this->delete();

        return $history;
    }

    /**
     * Mark this follow-up as failed and create history record.
     * Then delete from follow_ups table since it's stored in history.
     */
    public function markFailed(string $errorMessage, array $metadata = []): FollowUpHistory
    {
        // Create history record
        $history = FollowUpHistory::create([
            'client_id' => $this->client_id,
            'conversation_id' => $this->conversation_id,
            'follow_up_time_id' => $this->follow_up_time_id ?? null,
            'original_follow_up_id' => $this->id,
            'follow_up_order' => $this->follow_up_order,
            'order_sequence' => $this->getOrderSequence(),
            'message_sent' => null,
            'scheduled_time' => $this->follow_up_time,
            'sent_time' => now(),
            'status' => 'failed',
            'error_message' => $errorMessage,
            'channel_type' => $this->channel_type,
            'channel_id' => is_numeric($this->channel_id) ? $this->channel_id : null,
            'inbox_id' => $this->inbox_id,
            'metadata' => $metadata
        ]);

        // Delete the follow-up from main table since it's now stored in history
        $this->delete();

        return $history;
    }

    /**
     * Get the order sequence number (1 for followup1, 2 for followup2, etc.)
     */
    public function getOrderSequence(): int
    {
        $orderNumber = preg_replace('/[^0-9]/', '', $this->follow_up_order);
        return (int) $orderNumber ?: 1;
    }

        /**
     * Reset follow-up for a client (when they send a message)
     */
    public static function resetForClient(int $clientId, ?int $conversationId = null): void
    {
        $query = static::where('client_id', $clientId)
                       ->whereIn('status', ['pending', 'processing']);

        if ($conversationId) {
            $query->where('conversation_id', $conversationId);
        }

        $followUps = $query->get();

        foreach ($followUps as $followUp) {
            // Create history record for the cancelled follow-up
            // This ensures we track what was cancelled and why
            FollowUpHistory::create([
                'client_id' => $followUp->client_id,
                'conversation_id' => $followUp->conversation_id,
                'follow_up_time_id' => $followUp->follow_up_time_id ?? null,
                'original_follow_up_id' => $followUp->id,
                'follow_up_order' => $followUp->follow_up_order,
                'order_sequence' => $followUp->getOrderSequence(),
                'message_sent' => null,
                'scheduled_time' => $followUp->follow_up_time,
                'sent_time' => now(),
                'status' => 'cancelled',
                'error_message' => 'Follow-up ' . $followUp->follow_up_order . ' cancelled because client sent a message - resetting follow-up cycle',
                'channel_type' => $followUp->channel_type,
                'channel_id' => is_numeric($followUp->channel_id) ? $followUp->channel_id : null,
                'inbox_id' => $followUp->inbox_id,
                'metadata' => [
                    'reason' => 'Follow-up ' . $followUp->follow_up_order . ' was cancelled due to client interaction',
                    'cancellation_reason' => 'Client sent message - resetting follow-up cycle to start fresh',
                    'cancelled_by' => 'automated_system',
                    'reset_type' => 'client_message_received',
                    'follow_up_sequence' => $followUp->getOrderSequence(),
                    'was_due_at' => $followUp->follow_up_time->toDateTimeString(),
                    'time_until_due' => now()->diffInMinutes($followUp->follow_up_time, false) . ' minutes',
                    'processing_timestamp' => now()->toDateTimeString(),
                    'next_action' => 'Starting fresh with followup1'
                ]
            ]);

            // Delete the follow-up from main table since it's now stored in history
            $followUp->delete();
        }
    }

    /**
     * Check if this is the last follow-up in the sequence
     */
    public function isLastFollowUp(): bool
    {
        $nextOrder = $this->getNextFollowUpOrder();
        return $nextOrder === null;
    }
}
