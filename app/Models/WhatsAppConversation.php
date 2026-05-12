<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppConversation extends Model
{
    protected $table = 'whatsapp_conversations';

    protected $fillable = [
        'instance_name',
        'phone_number',
        'instance_id',
        'contact_name',
        'profile_pic_url',
        'status',
        'last_message_at',
        'assigned_to',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    /**
     * Get all messages for this conversation
     */
    public function messages(): HasMany
    {
        return $this->hasMany(WhatsAppMessage::class, 'conversation_id');
    }

    /**
     * Get the latest message
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(WhatsAppMessage::class, 'conversation_id')->latestOfMany();
    }

    /**
     * Get the assigned user
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Scope for open conversations
     */
    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    /**
     * Scope for closed conversations
     */
    public function scopeClosed($query)
    {
        return $query->where('status', 'closed');
    }

    /**
     * Scope for conversations assigned to a user
     */
    public function scopeAssignedTo($query, $userId)
    {
        return $query->where('assigned_to', $userId);
    }

    /**
     * Get unread messages count
     */
    public function getUnreadCountAttribute()
    {
        return $this->messages()->where('from_me', false)->where('status', '!=', 'read')->count();
    }

    /**
     * Format phone number for display with country dial code
     */
    public function getFormattedPhoneAttribute()
    {
        $phone = $this->phone_number;
        // Remove @s.whatsapp.net or @g.us suffix if present
        $phone = str_replace(['@s.whatsapp.net', '@g.us'], '', $phone);

        // Try to find matching country code and format with dial code
        if ($phone && strlen($phone) > 5) {
            // Try to match against country codes
            $countryCode = \App\Models\CountryCode::with('country')
                ->where('is_active', true)
                ->get()
                ->first(function ($cc) use ($phone) {
                    // Remove + from dial_code if present
                    $dialCode = ltrim($cc->dial_code, '+');
                    return str_starts_with($phone, $dialCode);
                });

            if ($countryCode) {
                $dialCode = ltrim($countryCode->dial_code, '+');
                $nationalNumber = substr($phone, strlen($dialCode));
                return $countryCode->dial_code . ' ' . $nationalNumber;
            }
        }

        // Fallback: if phone starts with + return as-is, otherwise add +
        return str_starts_with($phone, '+') ? $phone : '+' . $phone;
    }
}

