<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\FollowUpService;
use Illuminate\Support\Facades\Log;

class CreateFollowUpJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $conversation;
    protected $message;

    /**
     * Create a new job instance.
     *
     * @param Conversation $conversation
     * @param Message $message
     * @return void
     */
    public function __construct(Conversation $conversation, Message $message)
    {
        $this->conversation = $conversation;
        $this->message = $message;
        $this->onQueue('followup');
    }

    /**
     * Execute the job.
     */
    public function handle(FollowUpService $followUpService)
    {
        try {
            $followUpService->createFollowUpFromMessage([
                'conversation_id' => $this->conversation->id,
                'inbox_id' => $this->conversation->inbox_id,
                'account_id' => $this->conversation->account_id,
                'channel_id' => $this->conversation->channel_name ?? 'unknown',
                'contact_name' => $this->conversation->contact_name,
                'contact_email' => $this->conversation->contact_email,
                'contact_phone' => $this->conversation->contact_phone,
                'created_at' => $this->message->created_at,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create follow up from job', [
                'conversation_id' => $this->conversation->id,
                'message_id' => $this->message->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
}

