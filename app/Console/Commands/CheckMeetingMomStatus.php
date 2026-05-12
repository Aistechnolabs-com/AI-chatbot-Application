<?php

namespace App\Console\Commands;

use App\Models\Meeting;
use App\Models\TopManagement;
use App\Mail\MomReminderToAgent;
use App\Mail\MomNotificationToAdmin;
use App\Mail\MomEscalationEmail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CheckMeetingMomStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'meetings:check-mom-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check meetings for MOM completion and send reminders/escalations';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking meetings for MOM status...');

        // Use UTC time for comparison (database stores in UTC)
        $now = Carbon::now('UTC');

        // Get all completed meetings that need MOM with optimized eager loading
        // Exclude meetings where escalation has already been sent (final email)
        // Note: end_time is stored in UTC in database, so comparison works correctly
        $meetings = Meeting::with(['users:id,name,email'])
            ->where('end_time', '<=', $now)
            ->where('mom_completed', false)
            ->whereNull('mom_escalation_sent_at') // Stop processing after escalation
            ->get();

        $this->info("Found {$meetings->count()} meetings to check.");

        $firstReminderCount = 0;
        $adminNotificationCount = 0;
        $escalationCount = 0;

        foreach ($meetings as $meeting) {
            // Get end_time in UTC for accurate comparison
            // Note: The accessor returns IST, so we convert back to UTC for calculation
            $endTime = Carbon::parse($meeting->getAttributes()['end_time'], 'UTC');
            $hoursSinceEnd = $endTime->diffInHours($now);
            $minutesSinceEnd = $endTime->diffInMinutes($now);

            // Check if MOM is filled
            $momFilled = !empty($meeting->minutes_of_meeting);

            if ($momFilled && !$meeting->mom_completed) {
                // MOM has been filled, mark as completed
                $meeting->update(['mom_completed' => true]);
                $this->info("Meeting #{$meeting->id}: MOM completed");
                continue;
            }

            // Case 1: Send reminder to agents at end time (if not sent already)
            if ($minutesSinceEnd >= 0 && is_null($meeting->mom_first_reminder_sent_at)) {
                $this->sendAgentReminder($meeting);
                $firstReminderCount++;
                $this->info("Meeting #{$meeting->id}: Sent first reminder to agents");
            }

            // Case 2: Send notification to admin and top management after 2 hours
            if ($minutesSinceEnd >= 120 && is_null($meeting->mom_admin_notification_sent_at)) {
                $this->sendAdminNotification($meeting);
                $adminNotificationCount++;
                $this->info("Meeting #{$meeting->id}: Sent notification to admin and top management");
            }

            // Case 3: Send escalation email after 3 hours
            if ($minutesSinceEnd >= 180 && is_null($meeting->mom_escalation_sent_at)) {
                $this->sendEscalationEmail($meeting);
                $escalationCount++;
                $this->info("Meeting #{$meeting->id}: Sent escalation email");
            }
        }

        $this->info("Summary:");
        $this->info("- First reminders sent: {$firstReminderCount}");
        $this->info("- Admin notifications sent: {$adminNotificationCount}");
        $this->info("- Escalations sent: {$escalationCount}");

        Log::info('MOM status check completed', [
            'total_meetings' => $meetings->count(),
            'first_reminders' => $firstReminderCount,
            'admin_notifications' => $adminNotificationCount,
            'escalations' => $escalationCount
        ]);

        return Command::SUCCESS;
    }

    /**
     * Send reminder to agents
     */
    private function sendAgentReminder(Meeting $meeting)
    {
        try {
            // Get all agents assigned to the meeting
            $agents = $meeting->users;

            foreach ($agents as $agent) {
                Mail::to($agent->email)->send(new MomReminderToAgent($meeting, $agent));
            }

            $meeting->update(['mom_first_reminder_sent_at' => now()]);

            Log::info('MOM reminder sent to agents', [
                'meeting_id' => $meeting->id,
                'meeting_title' => $meeting->title,
                'agents_count' => $agents->count()
            ]);
        } catch (\Exception $e) {
            Log::error('Error sending MOM reminder to agents', [
                'meeting_id' => $meeting->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send notification to admin and top management
     */
    private function sendAdminNotification(Meeting $meeting)
    {
        try {
            $recipients = [];

            // Get admin emails from agents assigned to the meeting
            $agents = $meeting->users;
            $adminEmails = [];

            foreach ($agents as $agent) {
                // Get the admin for this agent
                if ($agent->hasRole('agent') && $agent->admin) {
                    $adminEmails[] = $agent->admin->email;
                }
            }

            $adminEmails = array_unique($adminEmails);

            // Get top management emails
            $topManagementEmails = TopManagement::active()
                ->pluck('email')
                ->toArray();

            // Combine all recipients
            $recipients = array_merge($adminEmails, $topManagementEmails);
            $recipients = array_unique($recipients);

            // Send emails
            foreach ($recipients as $email) {
                Mail::to($email)->send(new MomNotificationToAdmin($meeting));
            }

            $meeting->update(['mom_admin_notification_sent_at' => now()]);

            Log::info('MOM notification sent to admin and top management', [
                'meeting_id' => $meeting->id,
                'meeting_title' => $meeting->title,
                'recipients_count' => count($recipients)
            ]);
        } catch (\Exception $e) {
            Log::error('Error sending MOM notification to admin', [
                'meeting_id' => $meeting->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send escalation email to agents and admin
     */
    private function sendEscalationEmail(Meeting $meeting)
    {
        try {
            $recipients = [];

            // Get all agents
            $agents = $meeting->users;
            $agentEmails = $agents->pluck('email')->toArray();

            // Get admin emails
            $adminEmails = [];
            foreach ($agents as $agent) {
                if ($agent->hasRole('agent') && $agent->admin) {
                    $adminEmails[] = $agent->admin->email;
                }
            }

            // Combine recipients
            $recipients = array_merge($agentEmails, $adminEmails);
            $recipients = array_unique($recipients);

            // Send escalation emails
            foreach ($recipients as $email) {
                Mail::to($email)->send(new MomEscalationEmail($meeting));
            }

            $meeting->update(['mom_escalation_sent_at' => now()]);

            Log::info('MOM escalation email sent', [
                'meeting_id' => $meeting->id,
                'meeting_title' => $meeting->title,
                'recipients_count' => count($recipients)
            ]);
        } catch (\Exception $e) {
            Log::error('Error sending MOM escalation email', [
                'meeting_id' => $meeting->id,
                'error' => $e->getMessage()
            ]);
        }
    }
}
