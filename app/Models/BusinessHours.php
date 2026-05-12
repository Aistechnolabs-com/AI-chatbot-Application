<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class BusinessHours extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'days_of_week',
        'start_time',
        'end_time',
        'is_active',
        'effective_from',
        'effective_to',
        'label',
        'notes',
        'account_id',
        'team_id',
        'user_id',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'days_of_week' => 'array',
        'is_active' => 'boolean',
        'effective_from' => 'date',
        'effective_to' => 'date',
    ];

    /**
     * Days of the week mapping.
     */
    const DAYS_OF_WEEK = [
        0 => 'Sunday',
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
    ];

    /**
     * Get follow-ups for this business hours configuration.
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class, 'inbox_id', 'inbox_id');
    }

    /**
     * Scope a query to only include active business hours.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include business hours for a specific inbox.
     * Note: This method is kept for backward compatibility but inbox_id is no longer used.
     */
    public function scopeForInbox($query, $inboxId)
    {
        // Since we removed inbox_id, this now returns all records
        return $query;
    }

    /**
     * Scope a query to only include business hours for a specific day.
     */
    public function scopeForDay($query, $dayOfWeek)
    {
        return $query->whereJsonContains('days_of_week', $dayOfWeek);
    }

    /**
     * Scope a query to only include business hours for a specific account.
     */
    public function scopeForAccount($query, $accountId)
    {
        return $query->where('account_id', $accountId);
    }

    /**
     * Scope a query to only include business hours for a specific team.
     */
    public function scopeForTeam($query, $teamId)
    {
        return $query->where('team_id', $teamId);
    }

    /**
     * Scope a query to only include business hours for a specific user.
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope a query to only include currently effective business hours.
     */
    public function scopeCurrentlyEffective($query)
    {
        $today = now()->toDateString();

        return $query->where(function ($q) use ($today) {
            $q->where(function ($subQ) use ($today) {
                $subQ->whereNull('effective_from')
                     ->whereNull('effective_to');
            })->orWhere(function ($subQ) use ($today) {
                $subQ->where('effective_from', '<=', $today)
                     ->where(function ($innerQ) use ($today) {
                         $innerQ->whereNull('effective_to')
                                ->orWhere('effective_to', '>=', $today);
                     });
            });
        });
    }

    /**
     * Get business hours for a specific day.
     */
    public static function getForDay($dayOfWeek, $accountId = null, $teamId = null, $userId = null)
    {
        return static::active()
            ->forDay($dayOfWeek)
            ->when($accountId, fn($q) => $q->forAccount($accountId))
            ->when($teamId, fn($q) => $q->forTeam($teamId))
            ->when($userId, fn($q) => $q->forUser($userId))
            ->currentlyEffective()
            ->first();
    }

    /**
     * Get business hours for a specific inbox and day (backward compatibility).
     */
    public static function getForInboxAndDay($inboxId, $dayOfWeek, $accountId = null, $teamId = null, $userId = null)
    {
        // Since inbox_id is removed, this now just calls getForDay
        return static::getForDay($dayOfWeek, $accountId, $teamId, $userId);
    }

    /**
     * Check if current time is within business hours.
     */
    public function isCurrentlyWithinBusinessHours(Carbon $time = null): bool
    {
        $time = $time ?: now();
        $currentTime = $time->format('H:i:s');
        $currentDay = $time->dayOfWeek;

        // Check if current day is in the days_of_week array
        if (!in_array($currentDay, $this->days_of_week ?? [])) {
            return false;
        }

        return $currentTime >= $this->start_time && $currentTime <= $this->end_time;
    }

    /**
     * Get the next business hours end time after the given time.
     */
    public function getNextBusinessHoursEnd(Carbon $time = null): ?Carbon
    {
        $time = $time ?: now($this->timezone);

        // If we're currently in business hours, return today's end time
        if ($this->isCurrentlyWithinBusinessHours($time)) {
            return $time->copy()->setTimeFromTimeString($this->end_time);
        }

        // Find the next business day
        for ($i = 1; $i <= 7; $i++) {
            $nextDay = $time->copy()->addDays($i);
            $businessHours = static::getForInboxAndDay(
                $this->inbox_id,
                $nextDay->dayOfWeek,
                $this->account_id,
                $this->team_id,
                $this->user_id
            );

            if ($businessHours) {
                return $nextDay->setTimeFromTimeString($businessHours->end_time);
            }
        }

        return null; // No business hours found in the next 7 days
    }

        /**
     * Calculate when follow-ups should start after business hours.
     */
    public function calculateFollowUpStartTime(Carbon $messageTime = null): Carbon
    {
        $messageTime = $messageTime ?: now();

        // If message is sent during business hours, follow-up starts after business hours end
        if ($this->isCurrentlyWithinBusinessHours($messageTime)) {
            $endTime = $messageTime->copy()->setTimeFromTimeString($this->end_time);
            return $endTime->addMinutes(10); // 10 minutes after business hours end
        }

        // If message is sent after business hours, follow-up can start immediately
        return $messageTime;
    }

    /**
     * Get the day names for this business hours entry.
     */
    public function getDayNamesAttribute(): array
    {
        if (!$this->days_of_week) {
            return [];
        }

        return array_map(function($day) {
            return self::DAYS_OF_WEEK[$day] ?? 'Unknown';
        }, $this->days_of_week);
    }

    /**
     * Get formatted day names as string.
     */
    public function getFormattedDaysAttribute(): string
    {
        $dayNames = $this->day_names;

        if (empty($dayNames)) {
            return 'No days selected';
        }

        if (count($dayNames) === 7) {
            return 'Every day';
        }

        if (count($dayNames) === 5 &&
            array_diff([1,2,3,4,5], $this->days_of_week) === []) {
            return 'Weekdays';
        }

        if (count($dayNames) === 2 &&
            array_diff([0,6], $this->days_of_week) === []) {
            return 'Weekends';
        }

        return implode(', ', $dayNames);
    }

    /**
     * Get formatted start time.
     */
    public function getFormattedStartTimeAttribute(): string
    {
        try {
            // Handle both string and Carbon instances
            if (is_string($this->start_time)) {
                return Carbon::createFromFormat('H:i:s', $this->start_time)->format('g:i A');
            }
            return $this->start_time->format('g:i A');
        } catch (\Exception $e) {
            return $this->start_time;
        }
    }

    /**
     * Get formatted end time.
     */
    public function getFormattedEndTimeAttribute(): string
    {
        try {
            // Handle both string and Carbon instances
            if (is_string($this->end_time)) {
                return Carbon::createFromFormat('H:i:s', $this->end_time)->format('g:i A');
            }
            return $this->end_time->format('g:i A');
        } catch (\Exception $e) {
            return $this->end_time;
        }
    }

    /**
     * Get formatted time range.
     */
    public function getTimeRangeAttribute(): string
    {
        return $this->formatted_start_time . ' - ' . $this->formatted_end_time;
    }

    /**
     * Check if business hours are currently effective.
     */
    public function getIsCurrentlyEffectiveAttribute(): bool
    {
        $today = now()->toDateString();

        if ($this->effective_from && $this->effective_from > $today) {
            return false;
        }

        if ($this->effective_to && $this->effective_to < $today) {
            return false;
        }

        return true;
    }

        /**
     * Get all business hours grouped by day.
     */
    public static function getWeeklySchedule($accountId = null, $teamId = null, $userId = null): array
    {
        $schedule = [];

        for ($day = 0; $day <= 6; $day++) {
            $businessHours = static::getForDay($day, $accountId, $teamId, $userId);
            $schedule[self::DAYS_OF_WEEK[$day]] = $businessHours;
        }

        return $schedule;
    }

    /**
     * Get weekly schedule for inbox (backward compatibility).
     */
    public static function getWeeklyScheduleForInbox($inboxId, $accountId = null, $teamId = null, $userId = null): array
    {
        // Since inbox_id is removed, this now just calls getWeeklySchedule
        return static::getWeeklySchedule($accountId, $teamId, $userId);
    }
}
