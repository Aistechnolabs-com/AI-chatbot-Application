<?php

namespace App\Services;

use App\Jobs\ProcessGroupedN8nMessagesJob;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class N8nMessageGroupingService
{
    protected bool $groupIncomingMessages;
    protected int $messageGroupingWaitSeconds;

    public function __construct()
    {
        $this->groupIncomingMessages = (bool) config('services.n8n.group_incoming_messages', true);
        $this->messageGroupingWaitSeconds = (int) config('services.n8n.message_grouping_wait_seconds', 15);
    }

    public function shouldGroup(Message $message): bool
    {
        return $this->groupIncomingMessages
            && $message->message_type === 'incoming'
            && $message->sender_type === 'contact';
    }

    public function queueMessage(Message $message, Conversation $conversation): array
    {
        // Delay-based grouping needs async workers; if queue is sync, fallback to immediate behavior.
        if (config('queue.default') === 'sync') {
            Log::warning('Message grouping requires async queue, falling back to immediate n8n send', [
                'conversation_id' => $conversation->id,
                'message_id' => $message->id,
            ]);

            return app(N8nWebhookService::class)->sendMessageChunk($message, $conversation);
        }

        $stateKey = $this->getGroupStateKey($conversation->id);
        $state = Cache::get($stateKey, [
            'message_ids' => [],
            'latest_message_id' => null,
            'updated_at' => null,
        ]);

        $messageIds = collect($state['message_ids'] ?? [])
            ->push($message->id)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        Cache::put($stateKey, [
            'message_ids' => $messageIds,
            'latest_message_id' => $message->id,
            'updated_at' => now()->toISOString(),
        ], now()->addMinutes(10));

        ProcessGroupedN8nMessagesJob::dispatch($conversation->id, $message->id)
            ->delay(now()->addSeconds($this->messageGroupingWaitSeconds));

        return [
            'success' => true,
            'queued' => true,
            'grouping_enabled' => true,
            'conversation_id' => $conversation->id,
            'message_id' => $message->id,
            'grouped_count' => count($messageIds),
            'wait_seconds' => $this->messageGroupingWaitSeconds,
        ];
    }

    public function processGroupedMessages(int $conversationId, int $triggerMessageId): array
    {
        $stateKey = $this->getGroupStateKey($conversationId);
        $state = Cache::get($stateKey);

        if (!$state || (int) ($state['latest_message_id'] ?? 0) !== $triggerMessageId) {
            return ['success' => true, 'skipped' => true, 'reason' => 'stale_or_missing_group_state'];
        }

        $lockKey = $this->getGroupLockKey($conversationId);
        if (!Cache::add($lockKey, true, 30)) {
            return ['success' => true, 'skipped' => true, 'reason' => 'group_lock_unavailable'];
        }

        try {
            $state = Cache::get($stateKey);
            if (!$state || (int) ($state['latest_message_id'] ?? 0) !== $triggerMessageId) {
                return ['success' => true, 'skipped' => true, 'reason' => 'state_changed_while_waiting_for_lock'];
            }

            $messageIds = collect($state['message_ids'] ?? [])->map(fn ($id) => (int) $id)->unique()->values()->all();
            if (empty($messageIds)) {
                Cache::forget($stateKey);
                return ['success' => true, 'skipped' => true, 'reason' => 'no_messages_to_group'];
            }

            $conversation = Conversation::with(['client', 'user', 'channel'])->find($conversationId);
            if (!$conversation) {
                Cache::forget($stateKey);
                return ['success' => false, 'error' => 'conversation_not_found', 'conversation_id' => $conversationId];
            }

            $messages = Message::where('conversation_id', $conversationId)
                ->whereIn('id', $messageIds)
                ->where('message_type', 'incoming')
                ->where('sender_type', 'contact')
                ->orderBy('created_at')
                ->get();

            if ($messages->isEmpty()) {
                Cache::forget($stateKey);
                return ['success' => true, 'skipped' => true, 'reason' => 'grouped_messages_not_found'];
            }

            $groupedContent = $messages
                ->pluck('content')
                ->filter(fn ($content) => is_string($content) && trim($content) !== '')
                ->values()
                ->implode("\n");

            $anchorMessage = $messages->last();
            $result = app(N8nWebhookService::class)->sendMessageChunk(
                $anchorMessage,
                $conversation,
                [
                    'content_override' => $groupedContent !== '' ? $groupedContent : $anchorMessage->content,
                    'grouped_message_ids' => $messages->pluck('id')->values()->all(),
                    'grouped_message_count' => $messages->count(),
                    'grouping_window_seconds' => $this->messageGroupingWaitSeconds,
                ]
            );

            Cache::forget($stateKey);

            return $result;
        } finally {
            Cache::forget($lockKey);
        }
    }

    protected function getGroupStateKey(int $conversationId): string
    {
        return "n8n:grouped_messages:conversation:{$conversationId}";
    }

    protected function getGroupLockKey(int $conversationId): string
    {
        return "n8n:grouped_messages_lock:conversation:{$conversationId}";
    }
}


