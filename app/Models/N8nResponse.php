<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class N8nResponse extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'message_id',
        'conversation_id',
        'request_payload',
        'request_url',
        'request_sent_at',
        'success',
        'status_code',
        'response_data',
        'raw_response',
        'error_message',
        'processed',
        'processed_at',
        'extracted_content',
        'sent_to_client',
        'sent_to_client_at',
        'response_time_ms',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'request_payload' => 'array',
        'response_data' => 'array',
        'request_sent_at' => 'datetime',
        'processed_at' => 'datetime',
        'sent_to_client_at' => 'datetime',
        'success' => 'boolean',
        'processed' => 'boolean',
        'sent_to_client' => 'boolean',
    ];

    /**
     * Get the message that this n8n response belongs to.
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /**
     * Get the conversation that this n8n response belongs to.
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Scope a query to only include successful responses.
     */
    public function scopeSuccessful($query)
    {
        return $query->where('success', true);
    }

    /**
     * Scope a query to only include failed responses.
     */
    public function scopeFailed($query)
    {
        return $query->where('success', false);
    }

    /**
     * Scope a query to only include processed responses.
     */
    public function scopeProcessed($query)
    {
        return $query->where('processed', true);
    }

    /**
     * Scope a query to only include unprocessed responses.
     */
    public function scopeUnprocessed($query)
    {
        return $query->where('processed', false);
    }

    /**
     * Scope a query to only include responses sent to client.
     */
    public function scopeSentToClient($query)
    {
        return $query->where('sent_to_client', true);
    }

    /**
     * Scope a query to only include responses not sent to client.
     */
    public function scopeNotSentToClient($query)
    {
        return $query->where('sent_to_client', false);
    }

    /**
     * Mark response as processed.
     */
    public function markAsProcessed(string $extractedContent = null): void
    {
        $this->update([
            'processed' => true,
            'processed_at' => now(),
            'extracted_content' => $extractedContent,
        ]);
    }

    /**
     * Mark response as sent to client.
     */
    public function markAsSentToClient(): void
    {
        $this->update([
            'sent_to_client' => true,
            'sent_to_client_at' => now(),
        ]);
    }

    /**
     * Get response time in human readable format.
     */
    public function getResponseTimeAttribute(): string
    {
        if (!$this->response_time_ms) {
            return 'N/A';
        }

        if ($this->response_time_ms < 1000) {
            return $this->response_time_ms . 'ms';
        }

        return round($this->response_time_ms / 1000, 2) . 's';
    }

    /**
     * Check if response has extractable content.
     */
    public function hasExtractableContent(): bool
    {
        if (!$this->success || !$this->response_data) {
            return false;
        }

        $data = $this->response_data;

        return isset($data['response']) ||
               isset($data['message']) ||
               isset($data['content']) ||
               isset($data['reply']) ||
               is_string($data);
    }
}
