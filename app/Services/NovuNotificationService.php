<?php

namespace App\Services;

use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use novu\Novu;
use novu\Models\Components\TriggerEventRequestDto;

class NovuNotificationService
{
    protected ?Novu $novu = null;
    protected string $apiKey;
    protected string $workflowId;
    protected string $assignmentWorkflowId;

    public function __construct()
    {
        $this->apiKey = config('services.novu.api_key') ?? '';
        $this->workflowId = config('services.novu.workflow_id') ?? 'new-message';
        $this->assignmentWorkflowId = config('services.novu.assignment_workflow_id') ?? $this->workflowId;
        
        if (!empty($this->apiKey)) {
            try {
                $this->novu = Novu::builder()->setSecurity($this->apiKey)->build();
            } catch (\Exception $e) {
                Log::error('NovuNotificationService: Failed to initialize Novu SDK', [
                    'error' => $e->getMessage()
                ]);
            }
        } else {
            Log::warning('NovuNotificationService: NOVU_API_KEY is not set');
        }
    }

    /**
     * Send a notification for a new message via Novu.
     *
     * @param Message $message
     * @return void
     */
    public function sendNewMessageNotification(Message $message): void
    {
        Log::info('🔔 NovuNotificationService::sendNewMessageNotification called', [
            'at' => __FILE__ . ':' . __LINE__,
            'message_id' => $message->id,
            'message_integration_id' => $message->integration_id,
            'conversation_id' => $message->conversation_id,
        ]);

        if (!$this->novu) {
            Log::warning('NovuNotificationService: Novu SDK not initialized, skipping notification');
            return;
        }

        $conversation = $message->conversation;
        if (!$conversation) {
            Log::warning('NovuNotificationService: Message has no conversation, skipping notification');
            return;
        }

        // Determine recipients (assigned users)
        $recipientIds = $conversation->getAssignedUserIds();
        if (empty($recipientIds)) {
            Log::info('NovuNotificationService: No assigned users for conversation, skipping notification');
            return;
        }

        $recipients = User::whereIn('id', $recipientIds)
            ->where('status', 'active')
            ->where('is_logged_in', true)
            ->get();

        foreach ($recipients as $user) {
            Log::info('🔔 NovuNotificationService triggering for recipient', [
                'at' => __FILE__ . ':' . __LINE__,
                'user_id' => $user->id,
                'message_id' => $message->id,
                'message_integration_id' => $message->integration_id,
                'conversation_id' => $message->conversation_id,
            ]);
            $this->triggerNovuNotification($user, $message);
        }
    }

    /**
     * Send a notification for a conversation assignment.
     *
     * @param User $agent User receiving the assignment
     * @param Conversation $conversation
     * @param string $role 'owner' or 'assistant'
     * @param User $assignedBy User who made the assignment
     * @return void
     */
    public function sendAssignmentNotification(User $agent, Conversation $conversation, string $role, User $assignedBy): void
    {
        if (!$this->novu) {
            Log::warning('NovuNotificationService: Novu SDK not initialized, skipping assignment notification');
            return;
        }

        // Don't notify if the user assigned themselves (standard practice to avoid self-spam)
        if ($agent->id === $assignedBy->id) {
            Log::info('NovuNotificationService: Skipping assignment notification (self-assignment)', [
                'user_id' => $agent->id,
                'conversation_id' => $conversation->id
            ]);
            return;
        }

        $chatUrl = url('/conversations/chat?conversation_id=' . $conversation->id);
        $contactName = $conversation->contact_display_name ?? 'Unknown Contact';
        
        $payload = [
            'conversationId' => (string) $conversation->id,
            'url' => $chatUrl,
            'actionUrl' => $chatUrl,
            'redirectUrl' => $chatUrl,
            'click_action' => $chatUrl,
            'assignedBy' => $assignedBy->name,
            'role' => $role,
            'contactName' => $contactName,
            'content' => "You have been assigned as {$role} to conversation with {$contactName} by {$assignedBy->name}",
            '__source' => 'Periskope',
        ];

        try {
            $transactionId = "assign_{$conversation->id}_{$agent->id}_" . time();
            
            Log::info('NovuNotificationService: Triggering assignment notification', [
                'user_id' => $agent->id,
                'conversation_id' => $conversation->id,
                'role' => $role,
                'assigned_by' => $assignedBy->name
            ]);

            $triggerDto = new TriggerEventRequestDto(
                workflowId: $this->assignmentWorkflowId,
                to: new \novu\Models\Components\SubscriberPayloadDto(
                    subscriberId: (string) $agent->id,
                    firstName: $agent->name,
                    email: $agent->email
                ),
                payload: $payload,
                transactionId: $transactionId
            );

            $this->novu->trigger($triggerDto);
            
            Log::info('NovuNotificationService: Assignment notification triggered successfully', [
                'user_id' => $agent->id,
                'conversation_id' => $conversation->id
            ]);
        } catch (\Exception $e) {
            Log::error('NovuNotificationService: Failed to trigger assignment notification', [
                'user_id' => $agent->id,
                'conversation_id' => $conversation->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Trigger the Novu notification for a specific user.
     *
     * @param User $user
     * @param Message $message
     * @return void
     */
    protected function triggerNovuNotification(User $user, Message $message): void
    {
        $conversation = $message->conversation;
        $senderName = $message->sender_name;
        
        if ($conversation && $conversation->isGroupChat()) {
            $senderName = $conversation->group_name ?: 'Group Chat';
        } elseif (!$senderName || $senderName === 'Unknown') {
            $senderName = $conversation->contact_display_name ?? 'Unknown Contact';
        }

        // Used by Novu Inbox + push notifications to deep-link into the CRM.
        // Keep both `url` and `actionUrl` since different providers/clients look for different keys.
        $chatUrl = url('/conversations/chat?conversation_id=' . $message->conversation_id);
        $actionUrl = $chatUrl;

        // Payload matching TDD requirements and Novu workflow schema
        $payload = [
            'messageId' => (string) $message->id,
            'conversationId' => (string) $message->conversation_id,
            'url' => $chatUrl,
            'actionUrl' => $actionUrl,
            'redirectUrl' => $actionUrl,
            'click_action' => $actionUrl,
            'senderName' => $senderName,
            'content' => $message->content ?: 'New message',
            'payload' => [
                'messageId' => (string) $message->id,
                'conversationId' => (string) $message->conversation_id,
                'url' => $chatUrl,
                'actionUrl' => $actionUrl,
                'redirectUrl' => $actionUrl,
                'click_action' => $actionUrl,
                'senderName' => $senderName,
                'content' => $message->content ?: 'New message',
            ],
            '__source' => 'Periskope',
        ];

        try {
            // Guard against duplicate webhook deliveries / duplicate Message rows.
            // This is especially important for group chats where the upstream provider can emit one
            // "logical" WhatsApp message multiple times (e.g., once per participant).
            $dedupeBase = $this->buildNotificationDedupeBase($message);
            $cacheKey = "novu:new_message:{$dedupeBase}:user:{$user->id}";
            if (!Cache::add($cacheKey, true, now()->addMinutes(10))) {
                Log::info('NovuNotificationService: Skipping duplicate notification (deduped)', [
                    'at' => __FILE__ . ':' . __LINE__,
                    'user_id' => $user->id,
                    'message_id' => $message->id,
                    'dedupe_base' => $dedupeBase,
                ]);
                return;
            }

            // Use a stable transactionId so Novu can also treat repeated triggers as idempotent.
            $transactionId = "msg_{$dedupeBase}_user_{$user->id}";
            Log::info('NovuNotificationService: Triggering Novu notification', [
                'at' => __FILE__ . ':' . __LINE__,
                'user_id' => $user->id,
                'message_id' => $message->id,
                'message_integration_id' => $message->integration_id,
                'conversation_id' => $message->conversation_id,
                'dedupe_base' => $dedupeBase,
                'transaction_id' => $transactionId,
            ]);
            
            $triggerDto = new TriggerEventRequestDto(
                workflowId: $this->workflowId,
                to: new \novu\Models\Components\SubscriberPayloadDto(
                    subscriberId: (string) $user->id,
                    firstName: $user->name,
                    email: $user->email
                ),
                payload: $payload,
                transactionId: $transactionId
            );

            $response = $this->novu->trigger($triggerDto);

            Log::info('NovuNotificationService: Notification triggered', [
                'user_id' => $user->id,
                'message_id' => $message->id,
                'status' => $response->statusCode
            ]);
        } catch (\Exception $e) {
            Log::error('NovuNotificationService: Failed to trigger Novu notification', [
                'at' => __FILE__ . ':' . __LINE__,
                'user_id' => $user->id,
                'message_id' => $message->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Build a stable, provider-agnostic dedupe base string for a "logical" incoming message.
     * This is used to prevent duplicate Novu notifications (e.g. group message fan-out events).
     */
    protected function buildNotificationDedupeBase(Message $message): string
    {
        // 1) Prefer provider IDs: Message.integration_id is typically the upstream message ID.
        $candidates = [];

        if (!empty($message->integration_id)) {
            $candidates[] = (string) $message->integration_id;
        }

        // 2) Try to extract stable IDs from raw_payload (Periskope/Chatwoot variations).
        $raw = is_array($message->raw_payload) ? $message->raw_payload : [];
        $rawPaths = [
            // Periskope-style
            'data.message.unique_id',
            'data.message.uniqueId',
            'data.unique_id',
            'data.uniqueId',
            'data.message_id',
            'data.message.id',
            'data.messageId',
            // Chatwoot-ish / generic
            'message_id',
            'message.id',
            'messageId',
            'id',
            'data.id',
        ];

        foreach ($rawPaths as $path) {
            $value = data_get($raw, $path);
            if (is_string($value) && trim($value) !== '') {
                $candidates[] = trim($value);
                break;
            }
            if (is_int($value) || is_float($value)) {
                $candidates[] = (string) $value;
                break;
            }
        }

        // 3) If we found a provider id, use it (sanitized for use in cache keys / transactionId).
        foreach ($candidates as $candidate) {
            $candidate = preg_replace('/[^A-Za-z0-9_-]+/', '_', $candidate);
            $candidate = trim((string) $candidate, '_');
            if ($candidate !== '') {
                return $candidate;
            }
        }

        // 4) Fallback: hash a short signature that should match duplicates arriving in a burst.
        $timestamp = null;
        if ($message->chatwoot_created_at) {
            $timestamp = $message->chatwoot_created_at->timestamp;
        } elseif ($message->created_at) {
            $timestamp = $message->created_at->timestamp;
        }

        $signature = implode('|', [
            (string) ($message->conversation_id ?? ''),
            (string) ($message->sender_type ?? ''),
            (string) ($message->from_number ?? ''),
            (string) ($message->content_type ?? ''),
            (string) ($message->content ?? ''),
            (string) ($timestamp ?? ''),
        ]);

        return 'sig_' . sha1($signature);
    }

    /**
     * Get unread notification count for a subscriber from Novu.
     *
     * @param User $user
     * @return int
     */
    public function getUnreadCount(User $user): int
    {
        if (!$this->novu) {
            Log::warning('NovuNotificationService: Novu SDK not initialized, cannot fetch unread count');
            return 0;
        }

        try {
            // Build the filters JSON string for unread notifications
            // Novu v2 API: GET /v2/subscribers/{subscriberId}/notifications/count?filters=...
            $filters = json_encode([['read' => false]]);

            // Correct accessor for Novu SDK v2
            $response = $this->novu->subscribers->notifications->count(
                subscriberId: (string) $user->id,
                filters: $filters
            );

            // The response is SubscribersControllerGetSubscriberNotificationsCountResponse
            if ($response->statusCode === 200 && !empty($response->getSubscriberNotificationsCountResponseDtos)) {
                $countDto = $response->getSubscriberNotificationsCountResponseDtos[0];
                $count = (int) $countDto->count;

                Log::debug('NovuNotificationService: Unread count fetched', [
                    'user_id' => $user->id,
                    'count' => $count,
                ]);

                return $count;
            }

            return 0;
        } catch (\Exception $e) {
            Log::error('NovuNotificationService: Failed to fetch unread count', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
            return 0;
        }
    }

    /**
     * Register a push token for a user with Novu.
     *
     * @param User $user
     * @param string $token JSON stringified PushSubscription
     * @return bool
     */
    public function registerPushToken(User $user, string $token): bool
    {
        if (!$this->novu) {
            Log::warning('NovuNotificationService: Novu SDK not initialized, cannot register push token');
            return false;
        }

        try {
            $providerStr = config('services.novu.push_provider', 'fcm');
            $integrationId = config('services.novu.push_integration_id');

            // Map string provider to Enum
            $provider = \novu\Models\Components\ChatOrPushProviderEnum::Fcm;
            try {
                $provider = \novu\Models\Components\ChatOrPushProviderEnum::from($providerStr);
            } catch (\ValueError $e) {
                Log::warning("NovuNotificationService: Invalid push provider '{$providerStr}', defaulting to Fcm. Error: " . $e->getMessage());
            }

            Log::info('NovuNotificationService: Registering push token', [
                'user_id' => $user->id,
                'provider' => $provider->value,
                'integration_id' => $integrationId,
                'token_length' => strlen($token)
            ]);

            $updateDto = new \novu\Models\Components\UpdateSubscriberChannelRequestDto(
                providerId: $provider,
                credentials: new \novu\Models\Components\ChannelCredentials(
                    deviceTokens: [$token]
                ),
                integrationIdentifier: $integrationId
            );

            $this->novu->subscribersCredentials->append($updateDto, (string) $user->id);

            Log::info('NovuNotificationService: Push token registered successfully', [
                'user_id' => $user->id
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('NovuNotificationService: Failed to register push token', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }
}
