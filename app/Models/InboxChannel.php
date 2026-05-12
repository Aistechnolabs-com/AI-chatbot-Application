<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InboxChannel extends Model
{
    protected $fillable = [
        'inbox_id',
        'name',
        'channel_type',
        'channel_id',
        'avatar_url',
        'greeting_enabled',
        'greeting_message',
        'working_hours_enabled',
        'working_hours',
        'timezone',
        'phone_number',
        'provider',
        'provider_config',
    ];

    protected $casts = [
        'greeting_enabled' => 'boolean',
        'working_hours_enabled' => 'boolean',
        'working_hours' => 'array',
        'provider_config' => 'array',
    ];

    /**
     * Get the WhatsApp templates for this inbox channel
     */
    public function whatsappTemplates(): HasMany
    {
        return $this->hasMany(WhatsappTemplate::class, 'inbox_id', 'inbox_id');
    }

    /**
     * Scope to get only WhatsApp channels
     */
    public function scopeWhatsapp($query)
    {
        return $query->where('channel_type', 'Channel::Whatsapp');
    }

    /**
     * Scope to get channels by type
     */
    public function scopeByChannelType($query, $type)
    {
        return $query->where('channel_type', $type);
    }

    /**
     * Check if this is a WhatsApp channel
     */
    public function isWhatsapp(): bool
    {
        return $this->channel_type === 'Channel::Whatsapp';
    }

    /**
     * Get the channel type display name
     */
    public function getChannelTypeDisplayAttribute(): string
    {
        return match($this->channel_type) {
            'Channel::Whatsapp' => 'WhatsApp',
            'Channel::FacebookPage' => 'Facebook',
            'Channel::Telegram' => 'Telegram',
            default => str_replace('Channel::', '', $this->channel_type),
        };
    }
}
