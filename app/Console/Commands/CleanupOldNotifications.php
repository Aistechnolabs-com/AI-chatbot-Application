<?php

namespace App\Console\Commands;

use App\Models\Notification;
use Illuminate\Console\Command;

class CleanupOldNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'notifications:cleanup 
                            {--dry-run : Show what would be deleted without actually deleting}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up old notifications (older than 90 days and keep only last 2000 per user)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting notification cleanup...');
        $this->newLine();

        $isDryRun = $this->option('dry-run');

        if ($isDryRun) {
            $this->warn('🔍 DRY RUN MODE - No notifications will be deleted');
            $this->newLine();
        }

        // Get counts before cleanup
        $totalBefore = Notification::count();
        $this->info("📊 Total notifications before cleanup: {$totalBefore}");

        if ($isDryRun) {
            // Simulate cleanup
            $oldCount = Notification::where('created_at', '<', now()->subDays(90))->count();
            $this->info("📅 Notifications older than 90 days: {$oldCount}");

            // Check per-user limits
            $users = \App\Models\User::all();
            $excessCount = 0;
            foreach ($users as $user) {
                $userNotifCount = Notification::where('user_id', $user->id)->count();
                if ($userNotifCount > 2000) {
                    $excess = $userNotifCount - 2000;
                    $excessCount += $excess;
                    $this->line("  - User {$user->name} ({$user->email}): {$userNotifCount} notifications ({$excess} excess)");
                }
            }

            if ($excessCount > 0) {
                $this->info("📦 Total excess notifications (over 2000 per user): {$excessCount}");
            } else {
                $this->info("✅ No users have more than 2000 notifications");
            }

            $totalToDelete = $oldCount + $excessCount;
            $this->newLine();
            $this->info("🗑️  Total notifications that would be deleted: {$totalToDelete}");
            $this->info("💾 Notifications that would remain: " . ($totalBefore - $totalToDelete));
        } else {
            // Actual cleanup
            $this->info('🧹 Performing cleanup...');
            $this->newLine();

            $deletedCount = Notification::cleanup();

            $totalAfter = Notification::count();

            $this->newLine();
            $this->info("✅ Cleanup completed successfully!");
            $this->info("🗑️  Deleted: {$deletedCount} notifications");
            $this->info("💾 Remaining: {$totalAfter} notifications");
        }

        $this->newLine();

        if ($isDryRun) {
            $this->warn('💡 Run without --dry-run to actually delete notifications');
        } else {
            $this->info('✨ Notification cleanup completed!');
        }

        return Command::SUCCESS;
    }
}
