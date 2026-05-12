<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppMessage extends Model
{
    protected $table = 'whatsapp_messages';
    
    protected $fillable = [
        'conversation_id',
        'message_id',
        'instance_name',
        'from_number',
        'to_number',
        'message_content',
        'message_type',
        'media_url',
        'media_mime_type',
        'media_filename',
        'media_path',
        'from_me',
        'status',
        'raw_data',
    ];

    protected $casts = [
        'from_me' => 'boolean',
        'raw_data' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Get the conversation this message belongs to
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(WhatsAppConversation::class, 'conversation_id');
    }

    /**
     * Scope for messages from me
     */
    public function scopeFromMe($query)
    {
        return $query->where('from_me', true);
    }

    /**
     * Scope for messages from them
     */
    public function scopeFromThem($query)
    {
        return $query->where('from_me', false);
    }

    /**
     * Scope for unread messages
     */
    public function scopeUnread($query)
    {
        return $query->where('from_me', false)->where('status', '!=', 'read');
    }

    /**
     * Check if message has media
     */
    public function hasMedia(): bool
    {
        return !empty($this->media_url);
    }

    /**
     * Get media icon based on type
     */
    public function getMediaIconAttribute(): string
    {
        return match($this->message_type) {
            'image' => 'mdi-image',
            'video' => 'mdi-video',
            'audio' => 'mdi-microphone',
            'document' => 'mdi-file-document',
            default => 'mdi-message-text',
        };
    }

    /**
     * Get formatted time
     */
    public function getFormattedTimeAttribute(): string
    {
        return $this->created_at->format('h:i A');
    }

    /**
     * Get formatted date
     */
    public function getFormattedDateAttribute(): string
    {
        if ($this->created_at->isToday()) {
            return 'Today';
        } elseif ($this->created_at->isYesterday()) {
            return 'Yesterday';
        } else {
            return $this->created_at->format('M d, Y');
        }
    }
}

