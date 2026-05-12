<?php

namespace App\Console\Commands;

use App\Traits\UsesChatwootConfiguration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Models\Conversation;
use App\Models\Message;
use Carbon\Carbon;

class SyncConversationMessages extends Command
{
    use UsesChatwootConfiguration;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chatwoot:sync-messages {--conversation-id= : Sync messages for specific conversation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync messages for all conversations from Chatwoot API';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting message sync from Chatwoot API...');

        // Get Bearer token
        $token = $this->authenticateWithChatwoot();
        if (!$token) {
            $this->error('Failed to authenticate with Chatwoot');
            return 1;
        }

        $this->info('Authentication successful');

        // Get conversations to sync
        $conversationId = $this->option('conversation-id');
        if ($conversationId) {
            $conversations = Conversation::where('chatwoot_id', $conversationId)->get();
            $this->info("Syncing messages for conversation: {$conversationId}");
        } else {
            $conversations = Conversation::all();
            $this->info("Syncing messages for " . $conversations->count() . " conversations");
        }

        $totalSynced = 0;
        $bar = $this->output->createProgressBar($conversations->count());

        foreach ($conversations as $conversation) {
            $messageCount = $this->syncMessagesForConversation($token, $conversation);
            $totalSynced += $messageCount;
            
            $this->line("\nConversation {$conversation->chatwoot_id} ({$conversation->contact_name}): {$messageCount} messages");
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Sync completed! Total messages synced: {$totalSynced}");

        return 0;
    }

    /**
     * Authenticate with Chatwoot
     */
    private function authenticateWithChatwoot()
    {
        try {
            $cacheKey = 'chatwoot_bearer_token';
            $cachedToken = Cache::get($cacheKey);
            
            if ($cachedToken) {
                return $cachedToken;
            }

            if (!$this->hasChatwootConfig()) {
                $this->error('No valid Chatwoot configuration found');
                return null;
            }

            $response = Http::post($this->getChatwootHost() . '/auth/sign_in', [
                'email' => $this->getChatwootEmail(),
                'password' => $this->getChatwootPassword(),
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $token = $data['data']['access_token'];
                Cache::put($cacheKey, $token, now()->addMinutes(30));
                return $token;
            }

            return null;
        } catch (\Exception $e) {
            $this->error('Authentication error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Sync messages for a specific conversation
     */
    private function syncMessagesForConversation($token, $conversation)
    {
        try {
            $url = $this->buildChatwootApiUrl('conversations/' . $conversation->chatwoot_id . '/messages');
            if (!$url) {
                $this->error('Failed to build API URL - no valid Chatwoot configuration');
                return;
            }

            $headers = $this->getChatwootAuthHeaders($token);
            if (!$headers) {
                $this->error('Failed to get auth headers - no valid Chatwoot configuration');
                return;
            }

            $response = Http::withHeaders($headers)->get($url);

            if ($response->successful()) {
                $data = $response->json();
                $messages = $data['payload'] ?? [];

                $syncedCount = 0;
                foreach ($messages as $messageData) {
                    Message::updateOrCreate(
                        ['chatwoot_id' => $messageData['id']],
                        [
                            'conversation_id' => $conversation->id,
                            'chatwoot_conversation_id' => $conversation->chatwoot_id,
                            'content' => $messageData['content'] ?? '',
                            'content_type' => $messageData['content_type'] ?? 'text',
                            'message_type' => $messageData['message_type'] ?? 'incoming',
                            'sender_type' => $messageData['sender_type'] ?? 'contact',
                            'sender_name' => $messageData['sender']['name'] ?? 'Unknown',
                            'sender_email' => $messageData['sender']['email'] ?? null,
                            'sender_avatar_url' => $messageData['sender']['avatar_url'] ?? null,
                            'sender_id' => $messageData['sender']['id'] ?? null,
                            'channel_name' => $messageData['source_id'] ?? null,
                            'channel_type' => $messageData['content_attributes']['channel'] ?? 'unknown',
                            'attachments' => $messageData['attachments'] ?? [],
                            'metadata' => $messageData['content_attributes'] ?? [],
                            'status' => $messageData['status'] ?? 'sent',
                            'chatwoot_created_at' => isset($messageData['created_at']) ? 
                                Carbon::createFromTimestamp($messageData['created_at']) : now(),
                            'chatwoot_updated_at' => isset($messageData['updated_at']) ? 
                                Carbon::createFromTimestamp($messageData['updated_at']) : now(),
                        ]
                    );
                    $syncedCount++;
                }

                return $syncedCount;
            } else {
                $this->warn("Failed to fetch messages for conversation {$conversation->chatwoot_id}: " . $response->status());
                return 0;
            }
        } catch (\Exception $e) {
            $this->error("Error syncing messages for conversation {$conversation->chatwoot_id}: " . $e->getMessage());
            return 0;
        }
    }
}
