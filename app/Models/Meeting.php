<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Meeting extends Model
{
    use HasFactory, LogsActivity;

    /**
     * Activity Log Configuration
     */
    public static function getActivityLogModule(): string
    {
        return 'meetings';
    }

    public function getActivityLogName(): string
    {
        return $this->title ?? 'Meeting #' . $this->id;
    }

    public static function getExcludedLogFields(): array
    {
        return [
            'updated_at',
            'created_at',
            'mom_first_reminder_sent_at',
            'mom_admin_notification_sent_at',
            'mom_escalation_sent_at',
        ];
    }

    protected $fillable = [
        'title',
        'description',
        'start_time',
        'end_time',
        'meeting_date',
        'location',
        'calendly_event_uri',
        'type',
        'status',
        'client_id',
        'user_id',
        'department_id',
        'agenda',
        'questions_and_answers',
        'minutes_of_meeting',
        'mom_first_reminder_sent_at',
        'mom_admin_notification_sent_at',
        'mom_escalation_sent_at',
        'mom_completed',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'meeting_date' => 'datetime',
        'questions_and_answers' => 'array',
        'mom_first_reminder_sent_at' => 'datetime',
        'mom_admin_notification_sent_at' => 'datetime',
        'mom_escalation_sent_at' => 'datetime',
        'mom_completed' => 'boolean',
    ];

    /**
     * TIMEZONE HANDLING:
     * - Frontend sends times in IST (Asia/Kolkata)
     * - Database stores times in UTC
     * - These mutators/accessors handle the conversion automatically
     */

    /**
     * MUTATORS: Convert IST to UTC when saving to database
     */

    /**
     * Set start_time attribute - Convert from IST to UTC
     */
    public function setStartTimeAttribute($value)
    {
        if ($value) {
            // Assume incoming value is in IST, convert to UTC for storage
            $this->attributes['start_time'] = \Carbon\Carbon::parse($value, 'Asia/Kolkata')
                ->setTimezone('UTC')
                ->format('Y-m-d H:i:s');
        }
    }

    /**
     * Set end_time attribute - Convert from IST to UTC
     */
    public function setEndTimeAttribute($value)
    {
        if ($value) {
            // Assume incoming value is in IST, convert to UTC for storage
            $this->attributes['end_time'] = \Carbon\Carbon::parse($value, 'Asia/Kolkata')
                ->setTimezone('UTC')
                ->format('Y-m-d H:i:s');
        }
    }

    /**
     * ACCESSORS: Convert UTC to IST when retrieving from database
     * Note: The datetime cast already handles this, but we ensure IST timezone
     */

    /**
     * Get start_time attribute - Convert from UTC to IST
     */
    public function getStartTimeAttribute($value)
    {
        if ($value) {
            return \Carbon\Carbon::parse($value, 'UTC')->setTimezone('Asia/Kolkata');
        }
        return null;
    }

    /**
     * Get end_time attribute - Convert from UTC to IST
     */
    public function getEndTimeAttribute($value)
    {
        if ($value) {
            return \Carbon\Carbon::parse($value, 'UTC')->setTimezone('Asia/Kolkata');
        }
        return null;
    }

    // Relationships
    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Get all users assigned to this meeting (many-to-many)
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'meeting_user')
            ->withPivot('role', 'status', 'notes')
            ->withTimestamps();
    }

    /**
     * Get only organizers for this meeting
     */
    public function organizers()
    {
        return $this->belongsToMany(User::class, 'meeting_user')
            ->wherePivot('role', 'organizer')
            ->withPivot('status', 'notes')
            ->withTimestamps();
    }

    /**
     * Get only attendees for this meeting
     */
    public function attendees()
    {
        return $this->belongsToMany(User::class, 'meeting_user')
            ->wherePivot('role', 'attendee')
            ->withPivot('status', 'notes')
            ->withTimestamps();
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function calendlyEvents()
    {
        return $this->hasMany(CalendlyEvent::class);
    }

    /**
     * Get the first organizer of the meeting
     */
    public function getOrganizerAttribute()
    {
        return $this->users()->wherePivot('role', 'organizer')->first();
    }

    // Scopes
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('start_time', '>', now());
    }

    public function scopePast($query)
    {
        return $query->where('start_time', '<', now());
    }

    public function scopeToday($query)
    {
        return $query->whereDate('start_time', today());
    }

    public function scopeThisWeek($query)
    {
        return $query->whereBetween('start_time', [now()->startOfWeek(), now()->endOfWeek()]);
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByClient($query, $clientId)
    {
        return $query->where('client_id', $clientId);
    }

    public function scopeByDepartment($query, $departmentId)
    {
        return $query->where('department_id', $departmentId);
    }

    public function scopeScheduled($query)
    {
        return $query->where('status', 'scheduled');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', 'cancelled');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    /**
     * Scope for meetings with pending MOM
     */
    public function scopePendingMom($query)
    {
        return $query->where('mom_completed', false)
            ->where('end_time', '<=', now());
    }

    /**
     * Scope for meetings by assigned users (many-to-many)
     */
    public function scopeByAssignedUser($query, $userId)
    {
        return $query->whereHas('users', function ($q) use ($userId) {
            $q->where('user_id', $userId);
        });
    }

    // Accessors
    public function getDurationAttribute()
    {
        return $this->start_time->diffInMinutes($this->end_time);
    }

    public function getIsUpcomingAttribute()
    {
        return $this->start_time->isFuture();
    }

    public function getIsPastAttribute()
    {
        return $this->start_time->isPast();
    }

    public function getIsTodayAttribute()
    {
        return $this->start_time->isToday();
    }

    public function getFormattedStartTimeAttribute()
    {
        return $this->start_time->format('M d, Y g:i A');
    }

    public function getFormattedEndTimeAttribute()
    {
        return $this->end_time->format('M d, Y g:i A');
    }

    public function getFormattedMeetingDateAttribute()
    {
        return $this->meeting_date ? $this->meeting_date->format('M d, Y g:i A') : null;
    }

    public function getIsScheduledAttribute()
    {
        return $this->status === 'scheduled';
    }

    public function getIsCompletedAttribute()
    {
        return $this->status === 'completed';
    }

    public function getIsCancelledAttribute()
    {
        return $this->status === 'cancelled';
    }

    public function getIsInProgressAttribute()
    {
        return $this->status === 'in_progress';
    }

    /**
     * Mark meeting as completed with minutes.
     */
    public function markAsCompleted($minutesOfMeeting = null)
    {
        $this->update([
            'status' => 'completed',
            'minutes_of_meeting' => $minutesOfMeeting,
        ]);
    }

    /**
     * Mark meeting as cancelled.
     */
    public function markAsCancelled()
    {
        $this->update([
            'status' => 'cancelled',
        ]);
    }

    /**
     * Mark meeting as in progress.
     */
    public function markAsInProgress()
    {
        $this->update([
            'status' => 'in_progress',
        ]);
    }

    /**
     * Mark meeting as rescheduled.
     */
    public function markAsRescheduled()
    {
        $this->update([
            'status' => 'rescheduled',
        ]);
    }

    // convert the UTC Date and Time to IST
    public static function convertToIst($dateTime)
    {
        return \Carbon\Carbon::parse($dateTime)->setTimezone('Asia/Kolkata')->format('M d, Y g:i A');
    }
}
