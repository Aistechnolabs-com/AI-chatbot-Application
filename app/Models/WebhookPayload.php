<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebhookPayload extends Model
{
    use HasFactory;

    protected $fillable = [
        'webhook_id',
        'webhook_type',
        'event_type',
        'payload',
        'status',
        'error_message',
        'source_ip',
        'user_agent',
        'headers',
        'processed',
        'processing_notes',
        'received_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'headers' => 'array',
        'processed' => 'boolean',
        'received_at' => 'datetime',
    ];

    /**
     * Get recent payloads for a webhook type
     */
    public static function getRecentForType($type, $limit = 10)
    {
        return static::where('webhook_type', $type)
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Get payload statistics
     */
    public static function getStats($type = null)
    {
        $query = static::query();
        
        if ($type) {
            $query->where('webhook_type', $type);
        }

        return [
            'total' => $query->count(),
            'processed' => $query->where('status', 'processed')->count(),
            'failed' => $query->where('status', 'failed')->count(),
            'pending' => $query->where('status', 'pending')->count(),
            'last_received' => $query->latest()->first()?->created_at,
        ];
    }
}
    