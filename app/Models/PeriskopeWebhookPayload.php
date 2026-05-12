<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PeriskopeWebhookPayload extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_type',
        'status',
        'error_message',
        'source_ip',
        'user_agent',
        'headers',
        'payload',
        'account_identifier',
        'channel_id',
        'conversation_integration_id',
        'message_integration_id',
        'contact_name',
        'contact_phone',
        'contact_email',
        'message_direction',
        'message_content',
        'message_content_type',
        'has_attachments',
        'attachments_count',
        'processed',
        'received_at',
    ];

    protected $casts = [
        'headers' => 'array',
        'payload' => 'array',
        'has_attachments' => 'boolean',
        'processed' => 'boolean',
        'received_at' => 'datetime',
    ];
}

