<?php

namespace App\Jobs;

use App\Services\AutomatedFollowUpService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessFollowUpsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The maximum number of seconds the job can run.
     */
    public int $timeout = 300; // 5 minutes

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        // Set queue name for follow-up processing
        $this->onQueue('followups');
    }

    /**
     * Execute the job.
     */
    public function handle(AutomatedFollowUpService $followUpService): void
    {
        try {
            Log::info('Starting queued follow-up processing job');

            $result = $followUpService->runOnce();

            Log::info('Queued follow-up processing completed', [
                'processed' => $result['processed'],
                'errors' => $result['errors'],
                'message' => $result['message']
            ]);

            if ($result['errors'] > 0) {
                Log::warning('Follow-up processing had errors', [
                    'error_details' => $result['error_details'] ?? []
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Error in queued follow-up processing: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            // Re-throw to trigger job retry mechanism
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Follow-up processing job failed permanently', [
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);
    }
}
