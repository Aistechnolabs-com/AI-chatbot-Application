<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CalendlyEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_type',
        'event_uri',
        'invitee_uri',
        'invitee_email',
        'invitee_name',
        'event_name',
        'event_start_time',
        'event_end_time',
        'event_status',
        'location_type',
        'join_url',
        'questions_and_answers',
        'is_rescheduled',
        'old_invitee_uri',
        'canceled_by',
        'canceler_type',
        'cancellation_reason',
        'meeting_id',
        'raw_payload',
    ];

    protected $casts = [
        'event_start_time' => 'datetime',
        'event_end_time' => 'datetime',
        'questions_and_answers' => 'array',
        'is_rescheduled' => 'boolean',
        'raw_payload' => 'array',
    ];

    // Relationships
    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }

    // Scopes
    public function scopeByType($query, string $type)
    {
        return $query->where('event_type', $type);
    }

    public function scopeCreated($query)
    {
        return $query->where('event_type', 'invitee.created');
    }

    public function scopeCanceled($query)
    {
        return $query->where('event_type', 'invitee.canceled');
    }

    public function scopeByEmail($query, string $email)
    {
        return $query->where('invitee_email', $email);
    }

    public function scopeRescheduled($query)
    {
        return $query->where('is_rescheduled', true);
    }
}
