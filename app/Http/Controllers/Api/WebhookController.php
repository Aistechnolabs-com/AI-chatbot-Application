<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\WebhookPayload;
use App\Services\FollowUpService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    protected FollowUpService $followUpService;

    public function __construct(FollowUpService $followUpService)
    {
        $this->followUpService = $followUpService;
    }

    /**
     * Handle Chatwoot webhook for message events.
     */
    public function handleChatwootWebhook(Request $request): JsonResponse
    {
        try {
            // Use the JSON payload only (faster for large payloads)
            $payload = $request->json()->all();

            // Log only essential info; log full payload only in debug mode
            if (config('app.debug')) {
                Log::info('Chatwoot webhook received', [
                    'payload' => $payload
                ]);
            } else if (isset($payload['event'], $payload['conversation']['id'])) {
                Log::info('Chatwoot webhook received', [
                    'event' => $payload['event'],
                    'conversation_id' => $payload['conversation']['id'] ?? null
                ]);
            }

            // Store webhook payload (mark processed=true immediately to merge operations)
            $webhookPayload = WebhookPayload::create([
                'source' => 'chatwoot',
                'event_type' => $payload['event'] ?? 'unknown',
                'payload' => $payload,
                'processed' => true,
            ]);

            // Use a background job to process heavy webhook tasks quickly
            \App\Jobs\ProcessWebhookJob::dispatch($payload, $webhookPayload)->onQueue('webhooks');

            return response()->json([
                'success' => true,
                'message' => 'Webhook received and processing asynchronously',
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to process Chatwoot webhook', [
                'error' => $e->getMessage(),
                'payload' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to process webhook',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Process webhook event based on type.
     */
    public function processWebhookEvent(array $payload, WebhookPayload $webhookPayload): array
    {
        $eventType = $payload['event'] ?? null;
        $result = ['processed' => false, 'action' => 'none'];

        switch ($eventType) {
            case 'message_created':
                $result = $this->handleMessageCreated($payload);
                break;

            case 'conversation_status_changed':
                $result = $this->handleConversationStatusChanged($payload);
                break;

            case 'conversation_updated':
                $result = $this->handleConversationUpdated($payload);
                break;

            default:
                Log::info('Unhandled webhook event type', ['event_type' => $eventType]);
                $result = ['processed' => false, 'action' => 'unhandled_event'];
        }

        return $result;
    }

    /**
     * Handle message created event.
     */
    protected function handleMessageCreated(array $payload): array
    {
        $messageData = $payload['message'] ?? null;
        $conversationData = $payload['conversation'] ?? null;

        if (!$messageData || !$conversationData) {
            return ['processed' => false, 'action' => 'missing_data'];
        }

        // Only process messages from clients (not agents)
        if ($messageData['message_type'] !== 'incoming') {
            return ['processed' => false, 'action' => 'agent_message_ignored'];
        }

        try {
            // Store or update conversation
            $conversation = $this->storeOrUpdateConversation($conversationData);

            // Store message (pass Conversation model directly)
            $message = $this->storeMessage($messageData, $conversation);

            // Create or reset follow-up (skip if conversation is archived)
            $followUp = null;
            if ($conversation->status !== 'archived') {
                // Offload to a queued job for follow up creation
                \App\Jobs\CreateFollowUpJob::dispatch($conversation, $message)->onQueue('followup');
            } else {
                Log::info('Skipping follow-up creation - conversation is archived', [
                    'conversation_id' => $conversation->id,
                    'conversation_status' => $conversation->status
                ]);
            }

            // Load attachments relationship before firing events
            $message->load('messageAttachments');

            // Fire events for real-time updates (skip if conversation is archived)
            if ($conversation->status !== 'archived') {
                // Move events to the queue for async handling
                event(new \App\Events\ConversationMessageSent($message));
                event(new \App\Events\ConversationUpdated($conversation));

                // Send notification for incoming messages
                event(new \App\Events\NewMessageNotification($message, $conversation->user_id));
            } else {
                Log::info('Skipping event firing - conversation is archived', [
                    'message_id' => $message->id,
                    'conversation_id' => $conversation->id,
                    'conversation_status' => $conversation->status
                ]);
            }

            return [
                'processed' => true,
                'action' => $conversation->status === 'archived' ? 'archived_conversation_message_stored' : 'follow_up_created',
                'conversation_id' => $conversation->id,
                'message_id' => $message->id,
                'follow_up_id' => null, // Now always processed asynchronously; follow-up ID not available here
            ];

        } catch (\Exception $e) {
            Log::error('Failed to process message created event', [
                'error' => $e->getMessage(),
                'payload' => $payload,
            ]);

            return ['processed' => false, 'action' => 'processing_error', 'error' => $e->getMessage()];
        }
    }

    /**
     * Store or update conversation from webhook data.
     */
    protected function storeOrUpdateConversation(array $conversationData): Conversation
    {
        $chatwootId = $conversationData['id'];

        // Get assigned agent ID, creating user if needed
        $assignedAgentId = $this->getOrCreateAssignedAgentId($conversationData);

        // Optimize: Avoid double DB hit (updateOrCreate), try to find first, create/fill
        $conversation = Conversation::where('chatwoot_id', $chatwootId)->first();
        if (!$conversation) {
            $conversation = new Conversation([
                'chatwoot_id' => $chatwootId
            ]);
        }
        $conversation->fill([
            'inbox_id' => $conversationData['inbox_id'] ?? null,
            'display_id' => $conversationData['display_id'] ?? null,
            'status' => $conversationData['status'] ?? 'open',
            'priority' => $conversationData['priority'] ?? null,
            'channel_name' => $conversationData['channel'] ?? null,
            'channel_type' => $conversationData['channel_type'] ?? null,
            'contact_name' => $conversationData['contact']['name'] ?? null,
            'contact_email' => $conversationData['contact']['email'] ?? null,
            'contact_phone' => $conversationData['contact']['phone_number'] ?? null,
            'contact_avatar_url' => $conversationData['contact']['avatar_url'] ?? null,
            'assigned_agent_id' => $assignedAgentId,
            'assigned_agent_name' => $conversationData['assignee']['name'] ?? null,
            'assigned_agent_email' => $conversationData['assignee']['email'] ?? null,
            'chatwoot_created_at' => $conversationData['created_at'] ?? null,
            'chatwoot_updated_at' => $conversationData['updated_at'] ?? null,
            'last_activity_at' => $conversationData['last_activity_at'] ?? now(),
        ]);
        $conversation->save();
        return $conversation;
    }

    /**
     * Handle conversation status changed event.
     */
    protected function handleConversationStatusChanged(array $payload): array
    {
        // For now, just log the event
        Log::info('Conversation status changed', ['payload' => $payload]);
        return ['processed' => true, 'action' => 'status_changed_logged'];
    }

    /**
     * Handle conversation updated event.
     */
    protected function handleConversationUpdated(array $payload): array
    {
        // For now, just log the event
        Log::info('Conversation updated', ['payload' => $payload]);
        return ['processed' => true, 'action' => 'conversation_updated_logged'];
    }

    /**
     * Store message from webhook data.
     */
    // Accepts Conversation model directly to avoid redundant queries
    protected function storeMessage(array $messageData, Conversation $conversation): Message
    {
        if (!$conversation) {
            throw new \Exception("Conversation not found");
        }

        // Create or update message from webhook
        return Message::createOrUpdateFromWebhook($messageData, $conversation);
    }

    /**
     * Get or create assigned agent ID from conversation data
     */
    protected function getOrCreateAssignedAgentId(array $conversationData): ?int
    {
        $agentId = $conversationData['assignee']['id'] ?? null;

        if (!$agentId) {
            return null;
        }

        // Check if the agent exists in our users table
        $existingUser = \App\Models\User::find($agentId);
        if ($existingUser) {
            return $agentId;
        }

        // If agent doesn't exist, create a new user
        $agentName = $conversationData['assignee']['name'] ?? null;
        $agentEmail = $conversationData['assignee']['email'] ?? null;

        if (!$agentName && !$agentEmail) {
            return null;
        }

        // Try to find existing user by email first
        if ($agentEmail) {
            $existingUser = \App\Models\User::select(['id', 'email'])->where('email', $agentEmail)->first();
            if ($existingUser) {
                return $existingUser->id;
            }
        }

        // Create new user
        $userData = [
            'name' => $agentName ?: 'Agent ' . $agentId,
            'email' => $agentEmail ?: 'agent' . $agentId . '@example.com',
            'username' => 'agent_' . $agentId,
            'status' => 'active',
            'password' => Hash::make('password123'), // Default password
        ];

        try {
            $user = \App\Models\User::create($userData);

            // Assign agent role if it exists
            if (\Spatie\Permission\Models\Role::where('name', 'agent')->exists()) {
                $user->assignRole('agent');
            }

            Log::info('Created new agent user from webhook', [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'original_agent_id' => $agentId
            ]);

            return $user->id;
        } catch (\Exception $e) {
            Log::error('Failed to create agent user from webhook', [
                'error' => $e->getMessage(),
                'agent_name' => $agentName,
                'agent_email' => $agentEmail,
                'original_agent_id' => $agentId
            ]);
            return null;
        }
    }

    /**
     * Handle meeting scheduling webhook.
     */
    public function handleMeetingScheduled(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'client_id' => 'required|integer',
                'meeting_id' => 'required|integer',
                'meeting_date' => 'required|date',
                'salesperson_id' => 'nullable|integer',
                'meeting_type' => 'nullable|string',
            ]);

            // Pause follow-ups for this client
            $this->followUpService->pauseFollowUpsForMeeting(
                $validated['client_id'],
                $validated['meeting_id']
            );

            return response()->json([
                'success' => true,
                'message' => 'Follow-ups paused for scheduled meeting',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process meeting scheduled webhook',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
