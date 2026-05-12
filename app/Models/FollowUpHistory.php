<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class FollowUpHistory extends Model
{
    protected $fillable = [
        'client_id',
        'conversation_id',
        'follow_up_time_id',
        'original_follow_up_id',
        'follow_up_order',
        'order_sequence',
        'message_sent',
        'scheduled_time',
        'sent_time',
        'status',
        'error_message',
        'channel_type',
        'channel_id',
        'inbox_id',
        'metadata'
    ];

    protected $casts = [
        'scheduled_time' => 'datetime',
        'sent_time' => 'datetime',
        'metadata' => 'array'
    ];

    // Relationships
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function followUpTime(): BelongsTo
    {
        return $this->belongsTo(FollowUpTime::class);
    }

    public function originalFollowUp(): BelongsTo
    {
        return $this->belongsTo(FollowUp::class, 'original_follow_up_id');
    }

    // Scopes
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function scopeForClient($query, $clientId)
    {
        return $query->where('client_id', $clientId);
    }

    public function scopeByOrder($query, $order)
    {
        return $query->where('follow_up_order', $order);
    }

    public function scopeRecent($query, $days = 30)
    {
        return $query->where('sent_time', '>=', now()->subDays($days));
    }

    // Accessors
    public function getSentTimeIstAttribute()
    {
        return $this->sent_time ? $this->sent_time->setTimezone('Asia/Kolkata') : null;
    }

    public function getScheduledTimeIstAttribute()
    {
        return $this->scheduled_time ? $this->scheduled_time->setTimezone('Asia/Kolkata') : null;
    }

    public function getIsSuccessfulAttribute()
    {
        return $this->status === 'completed';
    }

    public function getDurationMinutesAttribute()
    {
        if ($this->scheduled_time && $this->sent_time) {
            return $this->scheduled_time->diffInMinutes($this->sent_time);
        }
        return null;
    }

    public function getReasonAttribute()
    {
        // Get reason from metadata first, then fallback to error_message, then default
        if ($this->metadata && isset($this->metadata['reason'])) {
            return $this->metadata['reason'];
        }

        if ($this->error_message) {
            return $this->error_message;
        }

        // Default reasons based on status
        switch ($this->status) {
            case 'completed':
                return 'Follow-up ' . $this->follow_up_order . ' sent successfully';
            case 'failed':
                return 'Follow-up ' . $this->follow_up_order . ' failed to send';
            case 'cancelled':
                return 'Follow-up ' . $this->follow_up_order . ' was cancelled';
            default:
                return 'No reason provided';
        }
    }

    public function getDetailedReasonAttribute()
    {
        $reasons = [];

        // Add main reason
        $reasons[] = $this->reason;

        // Add additional context from metadata
        if ($this->metadata) {
            if (isset($this->metadata['processing_method'])) {
                $reasons[] = 'Method: ' . $this->metadata['processing_method'];
            }
            if (isset($this->metadata['business_hours_status'])) {
                $reasons[] = 'Business hours: ' . $this->metadata['business_hours_status'];
            }
            if (isset($this->metadata['sent_via'])) {
                $reasons[] = 'Sent via: ' . $this->metadata['sent_via'];
            }
        }

        return implode(' | ', $reasons);
    }

    // Static methods
    public static function getStatsForClient($clientId)
    {
        return [
            'total_sent' => static::forClient($clientId)->count(),
            'completed' => static::forClient($clientId)->completed()->count(),
            'failed' => static::forClient($clientId)->failed()->count(),
            'last_sent' => static::forClient($clientId)->latest('sent_time')->first()?->sent_time_ist,
            'orders_completed' => static::forClient($clientId)->completed()->distinct('follow_up_order')->count(),
        ];
    }

    public static function getRecentActivity($limit = 50)
    {
        return static::with(['client', 'conversation', 'followUpTime'])
            ->latest('sent_time')
            ->limit($limit)
            ->get();
    }
}
