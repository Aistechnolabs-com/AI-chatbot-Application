<?php

namespace App\Console\Commands;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Traits\UsesChatwootConfiguration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class ImportChatwootConversations extends Command
{
    use UsesChatwootConfiguration;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chatwoot:import-conversations {--inbox=* : Specific inbox IDs to import} {--status=all : Conversation status to import (open, resolved, pending, snoozed, all)} {--limit=100 : Number of conversations per page}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import existing conversations and messages from Chatwoot API into local database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 Starting Chatwoot conversations import...');

        // Get authentication
        $authData = $this->authenticateWithChatwoot();
        if (!$authData) {
            $this->error('❌ Failed to authenticate with Chatwoot');
            return 1;
        }

        $this->info('✅ Authenticated with Chatwoot successfully');

        // Get inbox filter
        $inboxIds = $this->option('inbox');
        $status = $this->option('status');
        $limit = (int) $this->option('limit');

        // Get all inboxes if none specified
        if (empty($inboxIds)) {
            $inboxes = $this->fetchInboxes($authData);
            $inboxIds = collect($inboxes)->pluck('id')->toArray();
            $this->info('📥 Found ' . count($inboxIds) . ' inboxes to process');
        }

        $totalConversations = 0;
        $totalMessages = 0;

        // Process each inbox
        foreach ($inboxIds as $inboxId) {
            $this->info("📂 Processing inbox ID: {$inboxId}");

            $page = 1;
            $hasMore = true;

            while ($hasMore) {
                $this->info("   📄 Fetching page {$page}...");

                $conversations = $this->fetchConversations($authData, $inboxId, $status, $page, $limit);

                if (empty($conversations)) {
                    $hasMore = false;
                    continue;
                }

                $this->info("   📝 Processing " . count($conversations) . " conversations...");

                foreach ($conversations as $conversationData) {
                    try {
                        $conversation = $this->saveConversation($conversationData);
                        $totalConversations++;

                        // Fetch and save messages for this conversation
                        $messages = $this->fetchMessages($authData, $conversationData['id']);
                        foreach ($messages as $messageData) {
                            $this->saveMessage($messageData, $conversation);
                            $totalMessages++;
                        }

                        $conversationId = $conversationData['display_id'] ?? $conversationData['id'];
                        $this->line("   ✅ Saved conversation #{$conversationId} with " . count($messages) . " messages");

                    } catch (\Exception $e) {
                        $conversationId = $conversationData['display_id'] ?? $conversationData['id'];
                        $this->error("   ❌ Error processing conversation #{$conversationId}: " . $e->getMessage());
                        Log::error('Error importing conversation', [
                            'conversation_id' => $conversationData['id'],
                            'error' => $e->getMessage()
                        ]);
                    }
                }

                // Check if we have more pages
                if (count($conversations) < $limit) {
                    $hasMore = false;
                } else {
                    $page++;
                }
            }
        }

        $this->info("🎉 Import completed successfully!");
        $this->info("📊 Total conversations imported: {$totalConversations}");
        $this->info("💬 Total messages imported: {$totalMessages}");

        return 0;
    }

    private function authenticateWithChatwoot()
    {
        try {
            if (!$this->hasChatwootConfig()) {
                $this->error('No valid Chatwoot configuration found');
                return null;
            }

            $response = Http::post($this->getChatwootHost() . '/auth/sign_in', [
                'email' => $this->getChatwootEmail(),
                'password' => $this->getChatwootPassword()
            ]);

            if ($response->successful()) {
                $headers = $response->headers();
                $body = $response->json();

                if (isset($headers['Authorization'][0]) && isset($headers['uid'][0])) {
                    $authData = [
                        'authorization' => $headers['Authorization'][0],
                        'uid' => $headers['uid'][0],
                        'api_access_token' => $body['data']['access_token'] ?? null,
                        'account_id' => $body['data']['account_id'] ?? $this->getChatwootAccountId()
                    ];

                    // Cache the auth data
                    Cache::put('chatwoot_auth', $authData, now()->addHours(2));

                    return $authData;
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Exception during Chatwoot authentication', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function fetchInboxes($authData)
    {
        try {
            $url = $this->buildApiUrl("accounts/{$authData['account_id']}/inboxes");

            $response = Http::withHeaders([
                'Authorization' => $authData['authorization'],
                'api_access_token' => $authData['api_access_token'],
                'uid' => $authData['uid']
            ])->get($url);

            if ($response->successful()) {
                return $response->json()['payload'] ?? [];
            }

            return [];
        } catch (\Exception $e) {
            Log::error('Error fetching inboxes', ['error' => $e->getMessage()]);
            return [];
        }
    }

    private function fetchConversations($authData, $inboxId, $status, $page, $limit)
    {
        try {
            $url = $this->buildApiUrl("accounts/{$authData['account_id']}/conversations");

            $params = [
                'inbox_id' => $inboxId,
                'page' => $page,
                'per_page' => $limit
            ];

            if ($status !== 'all') {
                $params['status'] = $status;
            }

            $response = Http::withHeaders([
                'Authorization' => $authData['authorization'],
                'api_access_token' => $authData['api_access_token'],
                'uid' => $authData['uid']
            ])->get($url, $params);

            if ($response->successful()) {
                return $response->json()['data']['payload'] ?? [];
            }

            return [];
        } catch (\Exception $e) {
            Log::error('Error fetching conversations', ['error' => $e->getMessage()]);
            return [];
        }
    }

    private function fetchMessages($authData, $conversationId)
    {
        try {
            $url = $this->buildApiUrl("accounts/{$authData['account_id']}/conversations/{$conversationId}/messages");

            $response = Http::withHeaders([
                'Authorization' => $authData['authorization'],
                'api_access_token' => $authData['api_access_token'],
                'uid' => $authData['uid']
            ])->get($url);

            if ($response->successful()) {
                return $response->json()['payload'] ?? [];
            }

            return [];
        } catch (\Exception $e) {
            Log::error('Error fetching messages', ['conversation_id' => $conversationId, 'error' => $e->getMessage()]);
            return [];
        }
    }

    private function saveConversation($conversationData)
    {
        // Get assigned agent ID, creating user if needed
        $assignedAgentId = $this->getOrCreateAssignedAgentId($conversationData);

        return Conversation::updateOrCreate(
            ['chatwoot_id' => $conversationData['id']],
            [
                'inbox_id' => $conversationData['inbox_id'] ?? 0,
                'display_id' => $conversationData['display_id'] ?? $conversationData['id'],
                'status' => $conversationData['status'] ?? 'open',
                'priority' => $conversationData['priority'] ?? null,
                'channel_name' => $conversationData['meta']['inbox']['name'] ?? 'Unknown',
                'channel_type' => $conversationData['meta']['inbox']['channel_type'] ?? 'Channel::Unknown',
                'contact_name' => $conversationData['meta']['sender']['name'] ?? 'Unknown Contact',
                'contact_email' => $conversationData['meta']['sender']['email'] ?? null,
                'contact_phone' => $conversationData['meta']['sender']['phone_number'] ?? null,
                'contact_avatar_url' => $conversationData['meta']['sender']['avatar_url'] ?? $conversationData['meta']['sender']['thumbnail'] ?? null,
                'assigned_agent_id' => $assignedAgentId,
                'assigned_agent_name' => $conversationData['meta']['assignee']['name'] ?? null,
                'assigned_agent_email' => $conversationData['meta']['assignee']['email'] ?? null,
                'chatwoot_created_at' => isset($conversationData['created_at']) ? Carbon::parse($conversationData['created_at']) : null,
                'chatwoot_updated_at' => isset($conversationData['updated_at']) ? Carbon::parse($conversationData['updated_at']) : null,
                'last_activity_at' => isset($conversationData['last_activity_at']) ? Carbon::createFromTimestamp($conversationData['last_activity_at']) : null,
            ]
        );
    }

    private function saveMessage($messageData, $conversation)
    {
        return Message::updateOrCreate(
            ['chatwoot_id' => $messageData['id']],
            [
                'conversation_id' => $conversation->id,
                'chatwoot_conversation_id' => $conversation->chatwoot_id,
                'content' => $messageData['content'] ?? null,
                'content_type' => $messageData['content_type'] ?? 'text',
                'message_type' => $messageData['message_type'] === 0 ? 'incoming' : 'outgoing',
                'sender_type' => $messageData['sender_type'] ?? 'contact',
                'sender_name' => $messageData['sender']['name'] ?? null,
                'sender_email' => $messageData['sender']['email'] ?? null,
                'sender_avatar_url' => $messageData['sender']['avatar_url'] ?? $messageData['sender']['thumbnail'] ?? null,
                'sender_id' => $messageData['sender']['id'] ?? null,
                'channel_name' => $conversation->channel_name,
                'channel_type' => $conversation->channel_type,
                'attachments' => !empty($messageData['attachments']) ? json_encode($messageData['attachments']) : null,
                'metadata' => !empty($messageData['additional_attributes']) ? json_encode($messageData['additional_attributes']) : null,
                'status' => $messageData['status'] ?? 'sent',
                'chatwoot_created_at' => isset($messageData['created_at']) ? Carbon::createFromTimestamp($messageData['created_at']) : null,
                'chatwoot_updated_at' => isset($messageData['updated_at']) ? Carbon::parse($messageData['updated_at']) : null,
            ]
        );
    }

    private function buildApiUrl($endpoint)
    {
        $config = $this->getChatwootConfig();
        if (!$config) {
            return null;
        }
        
        return $config->chatwoot_api_host . '/' .
               $config->chatwoot_api_version . '/' .
               $endpoint;
    }

    /**
     * Get or create assigned agent ID from conversation data
     */
    private function getOrCreateAssignedAgentId($conversationData): ?int
    {
        $agentId = $conversationData['meta']['assignee']['id'] ?? null;

        if (!$agentId) {
            return null;
        }

        // Check if the agent exists in our users table
        $existingUser = User::find($agentId);
        if ($existingUser) {
            return $agentId;
        }

        // If agent doesn't exist, create a new user
        $agentName = $conversationData['meta']['assignee']['name'] ?? null;
        $agentEmail = $conversationData['meta']['assignee']['email'] ?? null;

        if (!$agentName && !$agentEmail) {
            return null;
        }

        // Try to find existing user by email first
        if ($agentEmail) {
            $existingUser = User::where('email', $agentEmail)->first();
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
            $user = User::create($userData);

            // Assign agent role if it exists
            if (\Spatie\Permission\Models\Role::where('name', 'agent')->exists()) {
                $user->assignRole('agent');
            }

            Log::info('Created new agent user from import command', [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'original_agent_id' => $agentId
            ]);

            return $user->id;
        } catch (\Exception $e) {
            Log::error('Failed to create agent user from import command', [
                'error' => $e->getMessage(),
                'agent_name' => $agentName,
                'agent_email' => $agentEmail,
                'original_agent_id' => $agentId
            ]);
            return null;
        }
    }
}
