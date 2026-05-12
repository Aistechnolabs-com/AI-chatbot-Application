<?php

namespace App\Jobs;

use App\Services\N8nMessageGroupingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessGroupedN8nMessagesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $conversationId;
    public int $triggerMessageId;

    /**
     * Create a new job instance.
     */
    public function __construct(int $conversationId, int $triggerMessageId)
    {
        $this->conversationId = $conversationId;
        $this->triggerMessageId = $triggerMessageId;
    }

    /**
     * Execute the job.
     */
    public function handle(N8nMessageGroupingService $groupingService): void
    {
        try {
            $groupingService->processGroupedMessages($this->conversationId, $this->triggerMessageId);
        } catch (\Exception $e) {
            Log::error('Failed to process grouped n8n messages', [
                'conversation_id' => $this->conversationId,
                'trigger_message_id' => $this->triggerMessageId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}


