<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TelegramWebhookPayload extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_type',
        'payload',
        'status',
        'processed',
        'error_message',
        'telegram_update_id',
        'telegram_chat_id',
        'channel_id',
        'source_ip',
        'user_agent',
        'received_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'processed' => 'boolean',
        'received_at' => 'datetime',
    ];

    /**
     * The channel this webhook payload belongs to.
     */
    public function channel()
    {
        return $this->belongsTo(Channel::class);
    }
}
