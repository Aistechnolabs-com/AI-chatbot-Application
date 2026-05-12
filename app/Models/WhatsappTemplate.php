<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappTemplate extends Model
{
    protected $fillable = [
        'template_id',
        'name',
        'status',
        'category',
        'language',
        'components',
        'parameter_format',
        'sub_category',
        'previous_category',
        'inbox_id',
        'inbox_name',
        'channel_type',
        'followup1_enabled',
        'followup2_enabled',
        'followup3_enabled',
        'followup4_enabled',
        'followup5_enabled',
        'followup6_enabled',
        'followup7_enabled',
        'followup8_enabled',
        'followup_priority',
        'is_active_for_followups',
        'usage_count',
        'last_used_at',
    ];

    protected $casts = [
        'components' => 'array',
        'followup1_enabled' => 'boolean',
        'followup2_enabled' => 'boolean',
        'followup3_enabled' => 'boolean',
        'followup4_enabled' => 'boolean',
        'followup5_enabled' => 'boolean',
        'followup6_enabled' => 'boolean',
        'followup7_enabled' => 'boolean',
        'followup8_enabled' => 'boolean',
        'is_active_for_followups' => 'boolean',
        'last_used_at' => 'datetime',
    ];

    /**
     * Get the inbox channel that owns this template
     */
    public function inboxChannel(): BelongsTo
    {
        return $this->belongsTo(InboxChannel::class, 'inbox_id', 'inbox_id');
    }

    /**
     * Get the channel that owns this template (via chatwoot_inbox_id)
     */
    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class, 'inbox_id', 'chatwoot_inbox_id');
    }

    /**
     * Get the message body text from components
     */
    public function getBodyTextAttribute(): string
    {
        if (!is_array($this->components)) {
            return '';
        }

        $bodyComponent = collect($this->components)->firstWhere('type', 'BODY');
        return $bodyComponent['text'] ?? '';
    }

    /**
     * Scope to get only approved templates
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'APPROVED');
    }

    /**
     * Scope to get templates by category
     */
    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope to get templates by language
     */
    public function scopeByLanguage($query, $language)
    {
        return $query->where('language', $language);
    }


    /**
     * Get template parameters from body text
     */
    public function getParametersAttribute()
    {
        $bodyText = $this->body_text;
        preg_match_all('/\{\{(\w+)\}\}/', $bodyText, $matches);
        return $matches[1] ?? [];
    }

    /**
     * Get formatted parameters string for display
     */
    public function getParametersDisplayAttribute()
    {
        return collect($this->parameters)->map(function($p) {
            return '{{' . $p . '}}';
        })->implode(', ');
    }
}
