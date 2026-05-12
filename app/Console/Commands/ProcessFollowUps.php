<?php

namespace App\Console\Commands;

use App\Services\AutomatedFollowUpService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessFollowUps extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'followups:process
                            {--continuous : Run continuously (without cron)}
                            {--once : Run once and exit}
                            {--stats : Show follow-up statistics}';

    /**
     * The console command description.
     */
    protected $description = 'Process due follow-ups and send messages to clients';

    protected AutomatedFollowUpService $followUpService;

    public function __construct(AutomatedFollowUpService $followUpService)
    {
        parent::__construct();
        $this->followUpService = $followUpService;
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Follow-up Processing Command Started');

        try {
            // Show statistics if requested
            if ($this->option('stats')) {
                $this->showStats();
                return 0;
            }

            // Run once if requested
            if ($this->option('once')) {
                $this->runOnce();
                return 0;
            }

            // Run continuously if requested
            if ($this->option('continuous')) {
                $this->runContinuously();
                return 0;
            }

            // Default behavior: run once
            $this->runOnce();
            return 0;

        } catch (\Exception $e) {
            $this->error('Error in follow-up processing: ' . $e->getMessage());
            Log::error('Follow-up command error: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * Run follow-up processing once
     */
    protected function runOnce(): void
    {
        $this->info('Running follow-up processing (single execution)...');

        $result = $this->followUpService->runOnce();

        $this->info("Processing completed:");
        $this->line("- Processed: {$result['processed']} follow-ups");
        $this->line("- Errors: {$result['errors']}");
        $this->line("- Message: {$result['message']}");

        if (!empty($result['error_details'])) {
            $this->warn('Error details:');
            foreach ($result['error_details'] as $error) {
                $this->line("  • {$error}");
            }
        }
    }

    /**
     * Run follow-up processing continuously
     */
    protected function runContinuously(): void
    {
        $this->info('Starting continuous follow-up processing...');
        $this->info('This will run every minute. Press Ctrl+C to stop.');

        $iteration = 0;

        while (true) {
            try {
                $iteration++;
                $this->line("Iteration #{$iteration} - " . now()->format('Y-m-d H:i:s'));

                $result = $this->followUpService->runOnce();

                if ($result['processed'] > 0 || $result['errors'] > 0) {
                    $this->info("Processed: {$result['processed']}, Errors: {$result['errors']}");

                    if (!empty($result['error_details'])) {
                        foreach ($result['error_details'] as $error) {
                            $this->warn("Error: {$error}");
                        }
                    }
                } else {
                    $this->comment('No due follow-ups to process');
                }

                // Wait 60 seconds before next iteration
                $this->line('Waiting 60 seconds for next check...');
                sleep(60);

            } catch (\Exception $e) {
                $this->error('Error in continuous processing: ' . $e->getMessage());
                Log::error('Continuous follow-up processing error: ' . $e->getMessage());

                // Wait 30 seconds before retrying to prevent rapid error loops
                $this->line('Waiting 30 seconds before retry...');
                sleep(30);
            }
        }
    }

    /**
     * Show follow-up statistics
     */
    protected function showStats(): void
    {
        $this->info('Follow-up Statistics');
        $this->line(str_repeat('=', 50));

        $stats = $this->followUpService->getFollowUpStats();

        if (isset($stats['error'])) {
            $this->error('Error getting stats: ' . $stats['error']);
            return;
        }

        $this->table([
            'Metric', 'Value'
        ], [
            ['Total Pending', $stats['total_pending']],
            ['Due Now', $stats['due_now']],
            ['Due Today', $stats['due_today']],
        ]);

        if (!empty($stats['by_order'])) {
            $this->line('');
            $this->info('Follow-ups by Order:');

            $orderData = [];
            foreach ($stats['by_order'] as $order => $count) {
                $orderData[] = [ucfirst($order), $count];
            }

            $this->table(['Order', 'Count'], $orderData);
        }

        if ($stats['next_business_hours_end']) {
            $this->line('');
            $this->info('Next business hours end: ' . $stats['next_business_hours_end'] . ' IST');
        }

        $this->line('');
        $this->info('Current time: ' . now()->setTimezone('Asia/Kolkata')->format('Y-m-d H:i:s T'));
    }
}
