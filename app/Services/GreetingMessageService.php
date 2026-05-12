<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Channel;
use App\Models\Message;
use Illuminate\Support\Facades\Log;

class GreetingMessageService
{
    protected ChatwootService $chatwootService;
    protected MessageSendingService $messageSendingService;

    public function __construct(
        ChatwootService $chatwootService,
        MessageSendingService $messageSendingService
    ) {
        $this->chatwootService = $chatwootService;
        $this->messageSendingService = $messageSendingService;
    }

    /**
     * Check if greeting should be sent for this conversation
     * 
     * @param Conversation $conversation
     * @return bool
     */
    public function shouldSendGreeting(Conversation $conversation): bool
    {
        // Check if greeting was already sent
        if ($conversation->greeting_sent_at !== null) {
            Log::info('Greeting already sent for conversation', [
                'conversation_id' => $conversation->id,
                'greeting_sent_at' => $conversation->greeting_sent_at
            ]);
            return false;
        }

        // Check if channel exists
        if (!$conversation->channel_id) {
            Log::info('No channel associated with conversation', [
                'conversation_id' => $conversation->id
            ]);
            return false;
        }

        $channel = Channel::find($conversation->channel_id);
        if (!$channel) {
            Log::info('Channel not found', [
                'conversation_id' => $conversation->id,
                'channel_id' => $conversation->channel_id
            ]);
            return false;
        }

        // Check if greeting is enabled for this channel
        $configuration = $channel->configuration ?? [];
        $greetingEnabled = $configuration['greeting_enabled'] ?? false;
        $greetingMessage = $configuration['greeting_message'] ?? null;

        if (!$greetingEnabled || empty($greetingMessage)) {
            Log::info('Greeting not enabled or message empty for channel', [
                'conversation_id' => $conversation->id,
                'channel_id' => $channel->id,
                'greeting_enabled' => $greetingEnabled,
                'has_message' => !empty($greetingMessage)
            ]);
            return false;
        }

        // Check if there are any existing messages from contact (incoming messages)
        // We only want to send greeting if this is the first message from the contact
        $existingMessagesCount = Message::where('conversation_id', $conversation->id)
            ->where('message_type', 'incoming')
            ->where('sender_type', 'contact')
            ->count();

        if ($existingMessagesCount > 1) {
            Log::info('Conversation already has multiple messages from contact', [
                'conversation_id' => $conversation->id,
                'message_count' => $existingMessagesCount
            ]);
            return false;
        }

        return true;
    }

    /**
     * Send greeting message for a conversation
     * 
     * @param Conversation $conversation
     * @return array
     */
    public function sendGreeting(Conversation $conversation): array
    {
        try {
            if (!$this->shouldSendGreeting($conversation)) {
                return [
                    'success' => false,
                    'reason' => 'Greeting should not be sent'
                ];
            }

            $channel = Channel::find($conversation->channel_id);
            if (!$channel) {
                return [
                    'success' => false,
                    'error' => 'Channel not found'
                ];
            }

            $configuration = $channel->configuration ?? [];
            $greetingMessage = $configuration['greeting_message'] ?? null;

            if (empty($greetingMessage)) {
                return [
                    'success' => false,
                    'error' => 'Greeting message is empty'
                ];
            }

            Log::info('Sending greeting message', [
                'conversation_id' => $conversation->id,
                'chatwoot_id' => $conversation->chatwoot_id,
                'channel_id' => $channel->id,
                'channel_name' => $channel->name
            ]);

            // Send the greeting message via Chatwoot
            $result = $this->chatwootService->sendMessage(
                $conversation->chatwoot_id,
                $greetingMessage,
                'outgoing'
            );

            if ($result['success']) {
                // Mark greeting as sent
                $conversation->update(['greeting_sent_at' => now()]);

                // Don't store the message here - let the webhook handle it
                // This prevents duplicate messages (one from here, one from webhook)
                // The message will be stored when Chatwoot sends the message_created webhook

                Log::info('Greeting message sent successfully', [
                    'conversation_id' => $conversation->id,
                    'message_id' => $result['message_id'] ?? null,
                    'note' => 'Message will be stored when webhook is received'
                ]);

                return [
                    'success' => true,
                    'message_id' => $result['message_id'] ?? null
                ];
            }

            Log::error('Failed to send greeting message', [
                'conversation_id' => $conversation->id,
                'error' => $result['error'] ?? 'Unknown error'
            ]);

            return [
                'success' => false,
                'error' => $result['error'] ?? 'Failed to send greeting message'
            ];

        } catch (\Exception $e) {
            Log::error('Exception while sending greeting message', [
                'conversation_id' => $conversation->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}

