<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\WebhookPayload;
use Illuminate\Support\Facades\Log;

class ProcessWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $payload;
    public $webhookPayload;

    /**
     * Create a new job instance.
     *
     * @param array $payload
     * @param WebhookPayload $webhookPayload
     * @return void
     */
    public function __construct(array $payload, WebhookPayload $webhookPayload)
    {
        $this->payload = $payload;
        $this->webhookPayload = $webhookPayload;
        $this->onQueue('webhooks');
    }

    /**
     * Execute the job. Heavy webhook processing logic (refactor controller logic here).
     */
    public function handle()
    {
        try {
            // Get controller instance (simulate or use DI as needed)
            $controller = app(\App\Http\Controllers\Api\WebhookController::class);
            $controller->processWebhookEvent($this->payload, $this->webhookPayload);
        } catch (\Exception $e) {
            Log::error('ProcessWebhookJob failed', [
                'error' => $e->getMessage(),
                'payload' => $this->payload,
            ]);
            throw $e;
        }
    }
}

