<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\ChatwootConfiguration;
use App\Models\Channel;
use App\Services\ClientSyncOptimizedService;
use App\Services\AttachmentService;
use App\Services\PhoneParser;
use App\Traits\SanitizesUtf8;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use  App\Models\General;

class ConversationSyncService
{
    use SanitizesUtf8;

    private $authHeaders;
    private $config;
    private $updateExisting; // Control whether to update existing messages
    private $stats = [
        'conversations_imported' => 0,
        'conversations_updated' => 0,
        'messages_imported' => 0,
        'messages_updated' => 0,
        'messages_skipped' => 0,
        'errors' => 0
    ];

    /**
     * Initialize the service with authentication headers
     *
     * @param array $authHeaders Authentication headers for Chatwoot API
     * @param bool $updateExisting Whether to update existing messages (slower) or skip them (faster)
     */
    public function __construct(array $authHeaders, bool $updateExisting = false)
    {
        $this->authHeaders = $authHeaders;
        $this->updateExisting = $updateExisting;
        $this->config = ChatwootConfiguration::getActiveConfig();

        if (!$this->config) {
            throw new \Exception('No active Chatwoot configuration found');
        }
    }

    /**
     * Sync all conversations from Chatwoot
     */
    public function syncConversations(int $maxPages = 50, int $perPage = 25, bool $syncClients = true): array
    {
        try {
            // Increase execution time limit for large syncs
            set_time_limit(600); // 10 minutes

            Log::info('Starting optimized conversation sync', [
                'max_pages' => $maxPages,
                'per_page' => $perPage,
                'update_mode' => $this->updateExisting ? 'complete' : 'fast',
                'sync_clients' => $syncClients
            ]);

            $startTime = microtime(true);
            $clientStats = [];

            // Step 1: Sync clients first (if enabled)
            if ($syncClients) {
                Log::info('Syncing clients before conversations...');
                $clientService = new ClientSyncOptimizedService($this->authHeaders, $this->updateExisting);
                $clientResult = $clientService->syncClients(50, 100);
                $clientStats = $clientResult['stats'] ?? [];
                Log::info('Client sync completed', $clientStats);
            }

            // Step 2: Sync conversations
            $page = 1;
            $hasMore = true;

            while ($hasMore && $page <= $maxPages) {
                $conversations = $this->fetchConversationsPage($page, $perPage);

                if (empty($conversations)) {
                    $hasMore = false;
                    break;
                }

                // Process conversations in bulk
                $this->processConversationsBatch($conversations);

                // Log progress every 5 pages
                if ($page % 5 === 0) {
                    $elapsed = round(microtime(true) - $startTime, 2);
                    Log::info('Sync progress', [
                        'page' => $page,
                        'conversations_synced' => $this->stats['conversations_imported'] + $this->stats['conversations_updated'],
                        'messages_synced' => $this->stats['messages_imported'] + $this->stats['messages_updated'],
                        'elapsed_seconds' => $elapsed
                    ]);
                }

                $page++;

                // Reduce delay for faster sync
                if ($hasMore && $page <= $maxPages) {
                    usleep(50000); // 50ms delay (was 100ms)
                }
            }

            $totalTime = round(microtime(true) - $startTime, 2);

            $finalStats = array_merge($this->stats, [
                'total_time_seconds' => $totalTime
            ]);

            if (!empty($clientStats)) {
                $finalStats['clients_imported'] = $clientStats['clients_imported'] ?? 0;
                $finalStats['clients_updated'] = $clientStats['clients_updated'] ?? 0;
            }

            Log::info('Conversation sync completed', $finalStats);

            return [
                'success' => true,
                'stats' => $finalStats,
                'message' => 'Conversations and clients synced successfully',
                'time_taken' => $totalTime
            ];

        } catch (\Exception $e) {
            Log::error('Error in conversation sync', [
                'error' => $e->getMessage(),
                'stats' => $this->stats
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'stats' => $this->stats
            ];
        }
    }

    /**
     * Fetch a single page of conversations from Chatwoot
     */
    private function fetchConversationsPage(int $page, int $perPage): array
    {
        try {
            $url = $this->config->getApiBaseUrl() . '/conversations';

            $headers = array_merge($this->authHeaders, ['Content-Type' => 'application/json']);

            $response = Http::withHeaders($headers)
                ->timeout(60)
                ->get($url, [
                    'page' => $page,
                    'per_page' => $perPage
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $conversations = $data['data']['payload'] ?? [];

                Log::info('Fetched conversations page', [
                    'page' => $page,
                    'count' => count($conversations)
                ]);

                return $conversations;
            }

            Log::warning('Failed to fetch conversations page', [
                'page' => $page,
                'status' => $response->status()
            ]);

            return [];

        } catch (\Exception $e) {
            Log::error('Exception fetching conversations page', [
                'page' => $page,
                'error' => $e->getMessage()
            ]);

            return [];
        }
    }

    /**
     * Process a batch of conversations
     */
    private function processConversationsBatch(array $conversations): void
    {
        foreach ($conversations as $conversationData) {
            try {
                // Create or update conversation
                $conversation = $this->syncConversation($conversationData);

                if (!$conversation) {
                    continue;
                }

                // Sync messages for this conversation using bulk insert
                $this->syncConversationMessagesBulk($conversationData['id'], $conversation->id);

            } catch (\Exception $e) {
                Log::error('Error processing conversation', [
                    'chatwoot_id' => $conversationData['id'] ?? 'unknown',
                    'error' => $e->getMessage()
                ]);
                $this->stats['errors']++;
            }
        }
    }

    /**
     * Sync a single conversation (optimized)
     */
    private function syncConversation(array $conversationData): ?Conversation
    {
        try {
            // Check if conversation exists
            $existingConversation = Conversation::where('chatwoot_id', $conversationData['id'])->first();

            // Find channel
            $channelId = null;
            if (isset($conversationData['inbox_id'])) {
                $channel = Channel::where('chatwoot_inbox_id', $conversationData['inbox_id'])->first();
                if ($channel) {
                    $channelId = $channel->id;
                }
            }

            // IMPORTANT: Create client from conversation if doesn't exist
            $clientId = $this->ensureClientExists($conversationData);

            // Log if client couldn't be extracted
            if (!$clientId && !$existingConversation) {
                Log::warning('No client ID found for conversation', [
                    'conversation_id' => $conversationData['id'],
                    'has_meta_sender' => isset($conversationData['meta']['sender']),
                    'has_contact_inbox' => isset($conversationData['contact_inbox']),
                    'has_contact_id' => isset($conversationData['contact_id']),
                    'available_keys' => array_keys($conversationData)
                ]);
            }

            $data = [
                'channel_id' => $channelId,
                'inbox_id' => $conversationData['inbox_id'] ?? 0,
                'display_id' => $conversationData['display_id'] ?? $conversationData['id'],
                'status' => $conversationData['status'] ?? 'open',
                'priority' => $conversationData['priority'] ?? null,
                'channel_name' => $this->extractChannelName($conversationData),
                'channel_type' => $this->extractChannelType($conversationData),
                'clients_id' => $clientId,
                'chatwoot_created_at' => isset($conversationData['created_at'])
                    ? Carbon::parse($conversationData['created_at'])->utc()
                    : null,
                'chatwoot_updated_at' => isset($conversationData['updated_at'])
                    ? Carbon::parse($conversationData['updated_at'])->utc()
                    : null,
                'last_activity_at' => isset($conversationData['last_activity_at'])
                    ? Carbon::parse($conversationData['last_activity_at'])->utc()
                    : now(),
            ];

            // Only set user_id for new conversations (as unassigned)
            if (!$existingConversation) {
                $data['user_id'] = null;
                $this->stats['conversations_imported']++;
            } else {
                $this->stats['conversations_updated']++;
            }

            $conversation = Conversation::updateOrCreate(
                ['chatwoot_id' => $conversationData['id']],
                $data
            );

            // Refresh to ensure we have the latest data including clients_id
            $conversation->refresh();

            return $conversation;

        } catch (\Exception $e) {
            Log::error('Error syncing conversation', [
                'chatwoot_id' => $conversationData['id'] ?? 'unknown',
                'error' => $e->getMessage()
            ]);

            return null;
        }
    }

    /**
     * Sync messages for a conversation using BULK INSERT or UPDATE
     */
    private function syncConversationMessagesBulk(int $chatwootConversationId, int $localConversationId): void
    {
        try {
            $url = $this->config->getApiBaseUrl() . '/conversations/' . $chatwootConversationId . '/messages';

            $headers = array_merge($this->authHeaders, ['Content-Type' => 'application/json']);

            $response = Http::withHeaders($headers)
                ->timeout(60)
                ->get($url);

            if (!$response->successful()) {
                Log::warning('Failed to fetch messages', [
                    'conversation_id' => $chatwootConversationId,
                    'status' => $response->status()
                ]);
                return;
            }

            $data = $response->json();
            $messages = $data['payload'] ?? [];

            if (empty($messages)) {
                return;
            }

            // Get conversation for reference
            $conversation = Conversation::find($localConversationId);
            if (!$conversation) {
                Log::warning('Conversation not found for message sync', [
                    'conversation_id' => $localConversationId
                ]);
                return;
            }

            if ($this->updateExisting) {
                // MODE 1: Update all messages (slower but complete)
                $this->syncMessagesWithUpdates($messages, $conversation, $chatwootConversationId);
            } else {
                // MODE 2: Only insert new messages (faster)
                $this->syncMessagesNewOnly($messages, $conversation, $chatwootConversationId, $localConversationId);
            }

        } catch (\Exception $e) {
            Log::error('Error syncing messages bulk', [
                'conversation_id' => $chatwootConversationId,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Sync messages with updates (optimized with bulk operations)
     */
    private function syncMessagesWithUpdates(array $messages, Conversation $conversation, int $chatwootConversationId): void
    {
        // Get all existing message IDs for this conversation
        $existingMessages = Message::where('conversation_id', $conversation->id)
            ->whereNotNull('chatwoot_id')
            ->pluck('id', 'chatwoot_id')
            ->toArray();

        $messagesToInsert = [];
        $messagesToUpdate = [];
        $now = now();

        foreach ($messages as $messageData) {
            $chatwootMessageId = $messageData['id'] ?? null;

            if (!$chatwootMessageId) {
                continue;
            }

            // Prepare message data
            $messageRow = $this->prepareMessageData($messageData, $conversation, $now);

            if (!$messageRow) {
                continue;
            }

            // Check if message exists
            if (isset($existingMessages[$chatwootMessageId])) {
                // Message exists - add to update batch
                $messageRow['id'] = $existingMessages[$chatwootMessageId];
                $messagesToUpdate[] = $messageRow;
                $this->stats['messages_updated']++;
            } else {
                // New message - add to insert batch
                $messagesToInsert[] = $messageRow;
                $this->stats['messages_imported']++;
            }
        }

        // Bulk insert new messages
        if (!empty($messagesToInsert)) {
            $chunks = array_chunk($messagesToInsert, 100);
            foreach ($chunks as $chunk) {
                Message::insert($chunk);
            }
        }

        // Bulk update existing messages (process in smaller chunks to avoid timeout)
        if (!empty($messagesToUpdate)) {
            foreach ($messagesToUpdate as $messageData) {
                try {
                    Message::where('id', $messageData['id'])->update([
                        'content' => $messageData['content'],
                        'content_type' => $messageData['content_type'],
                        'message_type' => $messageData['message_type'],
                        'sender_type' => $messageData['sender_type'],
                        'sender_id' => $messageData['sender_id'],
                        'sender_user_id' => $messageData['sender_user_id'],
                        'sender_client_id' => $messageData['sender_client_id'],
                        'receiver_type' => $messageData['receiver_type'],
                        'receiver_user_id' => $messageData['receiver_user_id'],
                        'receiver_client_id' => $messageData['receiver_client_id'],
                        'status' => $messageData['status'],
                        'attachments' => $messageData['attachments'],
                        'metadata' => $messageData['metadata'],
                        'updated_at' => $now,
                    ]);
                } catch (\Exception $e) {
                    Log::error('Error updating message', [
                        'message_id' => $messageData['id'],
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }

        Log::info('Bulk synced messages with updates', [
            'conversation_id' => $chatwootConversationId,
            'imported' => $this->stats['messages_imported'],
            'updated' => $this->stats['messages_updated']
        ]);

        // Process attachments for all messages (both new and updated)
        $this->processAttachmentsForMessages($messages, $conversation->id);
    }

    /**
     * Sync only new messages (fast sync, skip existing)
     */
    private function syncMessagesNewOnly(array $messages, Conversation $conversation, int $chatwootConversationId, int $localConversationId): void
    {
        // Get existing message IDs to avoid duplicates
        $existingChatwootIds = Message::where('conversation_id', $localConversationId)
            ->whereNotNull('chatwoot_id')
            ->pluck('chatwoot_id')
            ->toArray();

        // Prepare bulk insert array (only NEW messages)
        $messagesToInsert = [];
        $now = now();

        foreach ($messages as $messageData) {
            $chatwootMessageId = $messageData['id'] ?? null;

            // Skip if message already exists
            if ($chatwootMessageId && in_array($chatwootMessageId, $existingChatwootIds)) {
                $this->stats['messages_skipped']++;
                continue;
            }

            // Prepare message data
            $messageRow = $this->prepareMessageData($messageData, $conversation, $now);

            if ($messageRow) {
                $messagesToInsert[] = $messageRow;
            }
        }

        // Bulk insert NEW messages only
        if (!empty($messagesToInsert)) {
            // Insert in chunks to avoid memory issues
            $chunks = array_chunk($messagesToInsert, 100);

            foreach ($chunks as $chunk) {
                Message::insert($chunk);
                $this->stats['messages_imported'] += count($chunk);
            }

            Log::info('Bulk inserted new messages', [
                'conversation_id' => $chatwootConversationId,
                'inserted' => count($messagesToInsert),
                'skipped' => $this->stats['messages_skipped']
            ]);
        }

        // Process attachments for newly inserted messages
        $this->processAttachmentsForMessages($messages, $localConversationId);
    }

    /**
     * Prepare message data for bulk insert
     */
    private function prepareMessageData(array $messageData, Conversation $conversation, $timestamp): ?array
    {
        try {
            $senderType = $this->extractSenderType($messageData);
            $messageType = $this->normalizeMessageType($messageData['message_type'] ?? 'incoming');

            // Check if this is an AI Assistant message
            if ($this->isAiAssistantMessage($messageData)) {
                $senderType = 'AI Assistant';
            }

            // Prepare metadata
            $metadata = $messageData['metadata'] ?? [];
            $chatwootFields = [
                'content_attributes', 'private', 'source_id', 'inbox_id', 'account_id',
                'updated_at', 'external_source_ids', 'additional_attributes',
                'processed_message_content', 'sentiment'
            ];

            foreach ($chatwootFields as $field) {
                if (isset($messageData[$field])) {
                    $metadata[$field] = $messageData[$field];
                }
            }

            if (isset($messageData['sender']['phone_number'])) {
                $metadata['sender_phone_number'] = $messageData['sender']['phone_number'];
            }

            return [
                'chatwoot_id' => $messageData['id'] ?? null,
                'conversation_id' => $conversation->id,
                'chatwoot_conversation_id' => $conversation->chatwoot_id,
                'content' => $this->sanitizeUtf8($messageData['content'] ?? null),
                'content_type' => $messageData['content_type'] ?? 'text',
                'message_type' => $messageType,
                'sender_type' => $senderType,
                'sender_id' => $messageData['sender_id'] ?? $messageData['sender']['id'] ?? null,
                'sender_user_id' => $this->extractSenderUserId($messageData, $conversation),
                'sender_client_id' => $this->extractSenderClientId($messageData, $conversation),
                'receiver_type' => $this->extractReceiverType($messageData, $conversation),
                'receiver_user_id' => $this->extractReceiverUserId($messageData, $conversation),
                'receiver_client_id' => $this->extractReceiverClientId($messageData, $conversation),
                'attachments' => !empty($messageData['attachments']) ? json_encode($messageData['attachments']) : null,
                'metadata' => !empty($metadata) ? json_encode($metadata) : null,
                'status' => $messageData['status'] ?? 'sent',
                'chatwoot_created_at' => isset($messageData['created_at'])
                    ? Carbon::parse($messageData['created_at'])->utc()
                    : null,
                'chatwoot_updated_at' => null,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];

        } catch (\Exception $e) {
            Log::error('Error preparing message data', [
                'message_id' => $messageData['id'] ?? 'unknown',
                'error' => $e->getMessage()
            ]);

            return null;
        }
    }

    /**
     * Get sync statistics
     */
    public function getStats(): array
    {
        return $this->stats;
    }

    // Helper methods (extracted from Message model for DRY principle)

    private function extractSenderType(array $messageData): string
    {
        if (isset($messageData['sender_type'])) {
            $senderType = $messageData['sender_type'];
            if (is_string($senderType)) {
                return strtolower($senderType);
            }
        }

        if (isset($messageData['sender']['type'])) {
            $type = $messageData['sender']['type'];
            return $type === 'user' ? 'agent' : strtolower($type);
        }

        $messageType = $this->normalizeMessageType($messageData['message_type'] ?? 'incoming');
        return $messageType === 'incoming' ? 'contact' : 'agent';
    }

    private function normalizeMessageType($messageType): string
    {
        if (is_numeric($messageType)) {
            return $messageType == 0 ? 'incoming' : 'outgoing';
        }

        return is_string($messageType) ? $messageType : 'incoming';
    }

    private function isAiAssistantMessage(array $messageData): bool
    {
        $senderType = $messageData['sender']['type'] ?? null;
        $messageType = $this->normalizeMessageType($messageData['message_type'] ?? 'incoming');

        return $messageType === 'outgoing' && $senderType === 'AI Assistant';
    }

    private function extractSenderUserId(array $messageData, Conversation $conversation): ?int
    {
        // For outgoing messages from agents, DO NOT set sender_user_id
        // Because Chatwoot user IDs don't match CRM user IDs
        // The foreign key constraint will fail if we use non-existent IDs
        return null;
    }

    private function extractSenderClientId(array $messageData, Conversation $conversation): ?int
    {
        $messageType = $this->normalizeMessageType($messageData['message_type'] ?? 'incoming');
        $senderType = $messageData['sender']['type'] ?? null;

        // For incoming messages or when sender is a contact, return the conversation's client
        if ($messageType === 'incoming' || $senderType === 'contact') {
            if ($conversation->clients_id) {
                return $conversation->clients_id;
            }

            // Try to find client from sender ID
            $senderId = $messageData['sender_id'] ?? $messageData['sender']['id'] ?? null;
            if ($senderId) {
                $client = \App\Models\Client::where('chatwoot_id', $senderId)->first();
                if ($client) {
                    return $client->id;
                }
            }
        }

        return null;
    }

    private function extractReceiverType(array $messageData, Conversation $conversation): ?string
    {
        $messageType = $this->normalizeMessageType($messageData['message_type'] ?? 'incoming');

        if ($messageType === 'incoming') {
            return 'agent';
        } elseif ($messageType === 'outgoing') {
            return 'contact';
        }

        return null;
    }

    private function extractReceiverUserId(array $messageData, Conversation $conversation): ?int
    {
        $messageType = $this->normalizeMessageType($messageData['message_type'] ?? 'incoming');

        // Only set receiver_user_id if conversation is assigned AND user exists in CRM
        if ($messageType === 'incoming' && $conversation->user_id) {
            return $conversation->user_id;
        }

        return null;
    }

    private function extractReceiverClientId(array $messageData, Conversation $conversation): ?int
    {
        $messageType = $this->normalizeMessageType($messageData['message_type'] ?? 'incoming');

        // For outgoing messages, the receiver is the contact/client
        if ($messageType === 'outgoing' && $conversation->clients_id) {
            return $conversation->clients_id;
        }

        return null;
    }

    private function extractChannelName(array $conversationData): string
    {
        if (isset($conversationData['meta']['channel'])) {
            return $conversationData['meta']['channel'];
        }

        if (isset($conversationData['inbox'])) {
            return $conversationData['inbox']['name'] ?? 'Unknown';
        }

        return 'Unknown Channel';
    }

    private function extractChannelType(array $conversationData): string
    {
        if (isset($conversationData['meta']['inbox']['channel_type'])) {
            return $conversationData['meta']['inbox']['channel_type'];
        }

        if (isset($conversationData['inbox']['channel_type'])) {
            return $conversationData['inbox']['channel_type'];
        }

        return 'unknown';
    }

    /**
     * Ensure client exists - create from conversation data if needed
     */
    private function ensureClientExists(array $conversationData): ?int
    {
        // Try multiple sources for contact data
        $contactData = null;
        $chatwootContactId = null;

        // Source 1: meta.sender (detailed info)
        if (isset($conversationData['meta']['sender']['id'])) {
            $contactData = $conversationData['meta']['sender'];
            $chatwootContactId = $contactData['id'];
        }
        // Source 2: contact_inbox.contact_id (just ID)
        elseif (isset($conversationData['contact_inbox']['contact_id'])) {
            $chatwootContactId = $conversationData['contact_inbox']['contact_id'];
        }
        // Source 3: Direct contact_id field
        elseif (isset($conversationData['contact_id'])) {
            $chatwootContactId = $conversationData['contact_id'];
        }

        if (!$chatwootContactId) {
            return null;
        }

        // Check if client already exists
        $client = \App\Models\Client::where('chatwoot_id', $chatwootContactId)->first();

        if ($client) {
            // Update if in complete sync mode and we have full contact data
            if ($this->updateExisting && $contactData && isset($contactData['name'])) {
                // Parse phone number to extract country code and phone
                $rawPhone = $contactData['phone_number'] ?? null;
                $phoneResult = PhoneParser::parse($rawPhone);

                $updateData = [
                    'name' => $this->sanitizeUtf8($contactData['name']),
                    'email' => $this->sanitizeUtf8($contactData['email'] ?? $client->email),
                    'avatar_url' => $this->sanitizeUtf8($contactData['thumbnail'] ?? $contactData['avatar_url'] ?? $client->avatar_url),
                ];

                // Only update phone and country_code_id if we have a valid phone number
                if ($rawPhone) {
                    $updateData['phone'] = $this->sanitizeUtf8($phoneResult['national_number'] ?? $phoneResult['phone']);
                    $updateData['country_code_id'] = $phoneResult['country_code_id'];
                }

                $client->update($updateData);

                if (!isset($this->stats['clients_updated_from_conversations'])) {
                    $this->stats['clients_updated_from_conversations'] = 0;
                }
                $this->stats['clients_updated_from_conversations']++;
            }

            return $client->id;
        }

        // Client doesn't exist - we need to create it
        // If we only have ID (no contact data), we'll create a minimal client
        // The client sync service will fill in details later
        try {
            $name = 'Unknown Contact';
            $email = null;
            $phone = null;
            $avatarUrl = null;

            // If we have full contact data, use it
            if ($contactData) {
                $name = $contactData['name'] ?? $name;
                $email = $contactData['email'] ?? null;
                $phone = $contactData['phone_number'] ?? null;
                $avatarUrl = $contactData['thumbnail'] ?? $contactData['avatar_url'] ?? null;
            }

            // Extract first and last name
            $nameParts = explode(' ', $name, 2);
            $firstName = $nameParts[0] ?? 'Unknown';
            $lastName = $nameParts[1] ?? null;

            // Parse phone number to extract country code and phone
            $phoneResult = PhoneParser::parse($phone);

            // Get company_id and generate lead_id from inbox_id
            $companyId = null;
            $leadId = null;
            
            if (isset($conversationData['inbox_id'])) {
                $channel = \App\Models\Channel::where('chatwoot_inbox_id', $conversationData['inbox_id'])->first();
                if ($channel && $channel->company_id) {
                    $companyId = $channel->company_id;
                    $leadId = $this->generateLeadId($companyId);
                }
            }

            $clientData = [
                'chatwoot_id' => $chatwootContactId,
                'account_id' => $conversationData['account_id'] ?? null,
                'first_name' => $this->sanitizeUtf8($firstName),
                'last_name' => $this->sanitizeUtf8($lastName),
                'name' => $this->sanitizeUtf8($name),
                'email' => $this->sanitizeUtf8($email),
                'phone' => $this->sanitizeUtf8($phoneResult['national_number'] ?? $phoneResult['phone']),
                'country_code_id' => $phoneResult['country_code_id'],
                'avatar_url' => $this->sanitizeUtf8($avatarUrl),
                'contact_type' => 'general',
                'client_type' => 'chatwoot',
                'status' => 'active',
                'is_ai_active' => General::getGlobalAIStatus(), // Respect Global AI setting
                'chatwoot_created_at' => now(),
                'chatwoot_updated_at' => now(),
                'company_id' => $companyId,
                'lead_id' => $leadId,
            ];

            $newClient = \App\Models\Client::create($clientData);

            // Track in stats
            if (!isset($this->stats['clients_created_from_conversations'])) {
                $this->stats['clients_created_from_conversations'] = 0;
            }
            $this->stats['clients_created_from_conversations']++;

            Log::info('Created client from conversation', [
                'client_id' => $newClient->id,
                'chatwoot_id' => $chatwootContactId,
                'name' => $name,
                'conversation_id' => $conversationData['id'],
                'had_full_data' => $contactData !== null
            ]);

            return $newClient->id;

        } catch (\Exception $e) {
            Log::error('Error creating client from conversation', [
                'chatwoot_contact_id' => $chatwootContactId,
                'conversation_id' => $conversationData['id'] ?? 'unknown',
                'error' => $e->getMessage()
            ]);

            return null;
        }
    }

    private function extractClientId(array $conversationData): ?int
    {
        if (isset($conversationData['meta']['sender']['id'])) {
            $chatwootContactId = $conversationData['meta']['sender']['id'];

            // The column is 'chatwoot_id' not 'chatwoot_contact_id'
            $client = \App\Models\Client::where('chatwoot_id', $chatwootContactId)->first();

            if ($client) {
                return $client->id;
            }
        }

        return null;
    }

    /**
     * Process attachments for synced messages
     */
    private function processAttachmentsForMessages(array $messages, int $localConversationId): void
    {
        $attachmentService = app(AttachmentService::class);
        $processedCount = 0;

        foreach ($messages as $messageData) {
            // Skip if no attachments
            if (empty($messageData['attachments'])) {
                continue;
            }

            try {
                // Find the message by chatwoot_id
                $message = Message::where('conversation_id', $localConversationId)
                    ->where('chatwoot_id', $messageData['id'])
                    ->first();

                if (!$message) {
                    Log::warning('Message not found for attachment processing', [
                        'chatwoot_id' => $messageData['id'],
                        'conversation_id' => $localConversationId
                    ]);
                    continue;
                }

                // Process attachments
                $attachmentService->processMessageAttachments($message, $messageData['attachments']);
                $processedCount++;

            } catch (\Exception $e) {
                Log::error('Error processing attachments during sync', [
                    'message_chatwoot_id' => $messageData['id'] ?? 'unknown',
                    'error' => $e->getMessage()
                ]);
            }
        }

        if ($processedCount > 0) {
            Log::info('Processed attachments during sync', [
                'conversation_id' => $localConversationId,
                'messages_with_attachments' => $processedCount
            ]);
        }
    }

    /**
     * Generate lead_id based on company_id
     * Uses the same logic as ClientController and Conversation model
     */
    private function generateLeadId(int $companyId): ?string
    {
        $prefix = '';
        if ($companyId == 1) {
            $prefix = 'CR';
        } elseif ($companyId == 2) {
            $prefix = 'ST';
        } elseif ($companyId == 3) {
            $prefix = 'IN';
        } else {
            return null;
        }

        $existingLeadIds = \App\Models\Client::where('company_id', $companyId)
            ->where('lead_id', 'like', $prefix . '%')
            ->pluck('lead_id')
            ->toArray();

        $leadNumbers = array_map(function ($leadId) use ($prefix) {
            return (int) substr($leadId, strlen($prefix));
        }, $existingLeadIds);

        $nextLeadNumber = 1;
        while (in_array($nextLeadNumber, $leadNumbers)) {
            $nextLeadNumber++;
        }

        return $prefix . str_pad($nextLeadNumber, 4, '0', STR_PAD_LEFT);
    }
}

