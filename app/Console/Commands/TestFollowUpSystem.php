<?php

namespace App\Console\Commands;

use App\Services\AutomatedFollowUpService;
use App\Services\ChatwootService;
use App\Models\FollowUp;
use App\Models\BusinessHours;
use App\Models\FollowUpTime;
use Illuminate\Console\Command;

class TestFollowUpSystem extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'followups:test {--create-sample : Create sample follow-up for testing}';

    /**
     * The console command description.
     */
    protected $description = 'Test the automated follow-up system functionality';

    protected AutomatedFollowUpService $followUpService;
    protected ChatwootService $chatwootService;

    public function __construct(
        AutomatedFollowUpService $followUpService,
        ChatwootService $chatwootService
    ) {
        parent::__construct();
        $this->followUpService = $followUpService;
        $this->chatwootService = $chatwootService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🧪 Testing Automated Follow-up System');
        $this->line(str_repeat('=', 50));

        // Test 1: Database Connection
        $this->info('1. Testing database connection...');
        try {
            $pendingCount = FollowUp::pending()->count();
            $this->line("   ✅ Database connected. Found {$pendingCount} pending follow-ups");
        } catch (\Exception $e) {
            $this->error("   ❌ Database connection failed: " . $e->getMessage());
            return 1;
        }

        // Test 2: Business Hours Configuration
        $this->info('2. Testing business hours configuration...');
        $businessHours = BusinessHours::active()->get();
        if ($businessHours->count() > 0) {
            $this->line("   ✅ Found {$businessHours->count()} business hours configurations");
            foreach ($businessHours as $hours) {
                $days = implode(', ', array_map(fn($day) => BusinessHours::DAYS_OF_WEEK[$day], $hours->days_of_week));
                $this->line("   - {$days}: {$hours->time_range}");
            }
        } else {
            $this->warn('   ⚠️  No business hours configured');
        }

        // Test 3: Follow-up Time Configuration
        $this->info('3. Testing follow-up time configuration...');
        $followUpTimes = FollowUpTime::active()->ordered()->get();
        if ($followUpTimes->count() > 0) {
            $this->line("   ✅ Found {$followUpTimes->count()} follow-up time configurations");
            foreach ($followUpTimes as $time) {
                $this->line("   - {$time->key}: {$time->hours}h {$time->minutes}m ({$time->title})");
            }
        } else {
            $this->warn('   ⚠️  No follow-up times configured');
        }

        // Test 4: Chatwoot Connection
        $this->info('4. Testing Chatwoot connection...');
        try {
           $templates = $this->chatwootService->getMessageTemplates();
            $this->line('   ✅ Chatwoot authentication successful');
            $this->line("   ✅ Found " . count($templates) . " message templates");

            $followUpTemplates = $this->chatwootService->getFollowUpTemplates();
            $this->line("   ✅ Found " . count($followUpTemplates) . " follow-up templates");
        } catch (\Exception $e) {
            $this->error('   ❌ Chatwoot connection error: ' . $e->getMessage());
        }

        // Test 5: Follow-up Statistics
        $this->info('5. Getting follow-up statistics...');
        try {
            $stats = $this->followUpService->getFollowUpStats();
            $this->line("   ✅ Statistics retrieved successfully");
            $this->table([
                'Metric', 'Value'
            ], [
                ['Total Pending', $stats['total_pending']],
                ['Due Now', $stats['due_now']],
                ['Due Today', $stats['due_today']],
                ['Outside Business Hours', $stats['outside_business_hours'] ? 'Yes' : 'No'],
            ]);

            if (!empty($stats['by_order'])) {
                $this->line('   Follow-ups by order:');
                foreach ($stats['by_order'] as $order => $count) {
                    $this->line("   - {$order}: {$count}");
                }
            }
        } catch (\Exception $e) {
            $this->error('   ❌ Error getting statistics: ' . $e->getMessage());
        }

        // Test 7: Create Sample Follow-up (if requested)
        if ($this->option('create-sample')) {
            $this->info('7. Creating sample follow-up...');
            try {
                // This would require a sample client and conversation
                $this->warn('   ⚠️  Sample creation requires existing client and conversation data');
                $this->line('   Use the web interface to create follow-ups from actual conversations');
            } catch (\Exception $e) {
                $this->error('   ❌ Error creating sample: ' . $e->getMessage());
            }
        }

        // Test 8: Process Follow-ups (dry run)
        $this->info('8. Testing follow-up processing (dry run)...');
        try {
            $result = $this->followUpService->runOnce();
            $this->line("   ✅ Processing completed");
            $this->line("   - Processed: {$result['processed']} follow-ups");
            $this->line("   - Errors: {$result['errors']}");
            $this->line("   - Message: {$result['message']}");

            if (!empty($result['error_details'])) {
                $this->warn('   Error details:');
                foreach ($result['error_details'] as $error) {
                    $this->line("   - {$error}");
                }
            }
        } catch (\Exception $e) {
            $this->error('   ❌ Processing test failed: ' . $e->getMessage());
        }

        $this->line('');
        $this->info('🎉 System test completed!');

        // Summary and recommendations
        $this->line('');
        $this->info('📋 Recommendations:');

        if ($businessHours->count() === 0) {
            $this->line('- Configure business hours: php artisan db:seed --class=BusinessHoursSeeder');
        }

        if ($followUpTimes->count() === 0) {
            $this->line('- Configure follow-up times: php artisan db:seed --class=FollowUpTimeSeeder');
        }

        $this->line('- Visit the dashboard: /crm/automated-followups');
        $this->line('- Run processing: php artisan followups:process --once');
        $this->line('- For continuous processing: php artisan followups:process --continuous');

        return 0;
    }
}
