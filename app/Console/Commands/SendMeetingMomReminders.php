<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Meeting;
use App\Mail\MeetingMomReminderMail;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use Exception;

class SendMeetingMomReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'meetings:send-mom-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send reminder emails to agents for meetings without Minutes of Meeting after 2 hours of end time';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking for meetings that need MOM reminders...');

        // Calculate the time threshold: 2 hours ago
        $twoHoursAgo = Carbon::now()->subHours(2);

        // Find meetings that:
        // 1. Have ended (end_time is before 2 hours ago)
        // 2. Do not have minutes_of_meeting filled (NULL or empty)
        // 3. Have status completed or in_progress (not cancelled)
        $meetings = Meeting::with(['users', 'client'])
            ->whereNull('minutes_of_meeting')
            ->orWhere('minutes_of_meeting', '')
            ->where('end_time', '<=', $twoHoursAgo)
            ->whereIn('status', ['completed', 'in_progress', 'scheduled'])
            ->get();

        if ($meetings->isEmpty()) {
            $this->info('No meetings found that need MOM reminders.');
            return 0;
        }

        $this->info("Found {$meetings->count()} meeting(s) that need MOM reminders.");

        $emailsSent = 0;
        $emailsFailed = 0;

        foreach ($meetings as $meeting) {
            $this->info("Processing meeting: {$meeting->title} (ID: {$meeting->id})");

            // Get organizer (first user with role 'organizer')
            $organizer = null;
            if ($meeting->users && $meeting->users->count() > 0) {
                foreach ($meeting->users as $user) {
                    if ($user->pivot->role === 'organizer') {
                        $organizer = $user;
                        break;
                    }
                }
                
                // If no organizer found, use first user
                if (!$organizer) {
                    $organizer = $meeting->users->first();
                }
            }

            if (!$organizer || !$organizer->email) {
                $this->warn("  No organizer found or organizer has no email for meeting: {$meeting->title}");
                continue;
            }

            try {
                Mail::to($organizer->email)->send(
                    new MeetingMomReminderMail($meeting, $organizer->name)
                );
                
                $emailsSent++;
                $this->info("  ✓ Reminder sent to {$organizer->name} ({$organizer->email})");
                
            } catch (Exception $e) {
                $emailsFailed++;
                $this->error("  ✗ Failed to send email to {$organizer->name}: " . $e->getMessage());
            }
        }

        $this->info("\n" . str_repeat('=', 50));
        $this->info("Summary:");
        $this->info("  Total meetings checked: {$meetings->count()}");
        $this->info("  Emails sent successfully: {$emailsSent}");
        if ($emailsFailed > 0) {
            $this->warn("  Emails failed: {$emailsFailed}");
        }
        $this->info(str_repeat('=', 50));

        return 0;
    }
}
