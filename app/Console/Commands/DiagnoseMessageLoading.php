<?php

namespace App\Console\Commands;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Console\Command;

class DiagnoseMessageLoading extends Command
{
    protected $signature = 'diagnose:messages {conversation_id?}';
    protected $description = 'Diagnose message loading issues for a conversation';

    public function handle()
    {
        $conversationId = $this->argument('conversation_id');

        if (!$conversationId) {
            // Show recent conversations
            $conversations = Conversation::orderBy('updated_at', 'desc')->take(10)->get();

            $this->info('Recent Conversations:');
            $this->table(
                ['ID', 'Chatwoot ID', 'Client', 'Status', 'Messages'],
                $conversations->map(function ($conv) {
                    return [
                        $conv->id,
                        $conv->chatwoot_id,
                        $conv->client?->display_name ?? 'N/A',
                        $conv->status,
                        $conv->messages()->count()
                    ];
                })
            );

            $conversationId = $this->ask('Enter conversation ID to diagnose');
        }

        $conversation = Conversation::find($conversationId);

        if (!$conversation) {
            $this->error("Conversation not found: {$conversationId}");
            return 1;
        }

        $this->info("Diagnosing Conversation #{$conversationId}");
        $this->line('');

        // Check conversation data
        $this->info('=== Conversation Details ===');
        $this->line("Chatwoot ID: {$conversation->chatwoot_id}");
        $this->line("Status: {$conversation->status}");
        $this->line("Client: " . ($conversation->client?->display_name ?? 'N/A'));
        $this->line("Assigned User: " . ($conversation->user?->name ?? 'Unassigned'));
        $this->line('');

        // Check messages
        $messageCount = $conversation->messages()->count();
        $this->info("=== Messages ===");
        $this->line("Total Messages: {$messageCount}");

        if ($messageCount === 0) {
            $this->warn('No messages found for this conversation!');
            return 0;
        }

        // Check recent messages
        $recentMessages = $conversation->messages()
            ->with(['messageAttachments', 'senderClient', 'senderUser'])
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        $this->line('');
        $this->info('=== Recent Messages (last 5) ===');

        foreach ($recentMessages as $msg) {
            $this->line('');
            $this->line("Message ID: {$msg->id}");
            $this->line("  Type: {$msg->message_type}");
            $this->line("  Sender Type: {$msg->sender_type}");

            // Test accessor attributes
            try {
                $senderName = $msg->sender_name;
                $this->line("  Sender Name: {$senderName}");
            } catch (\Exception $e) {
                $this->error("  ❌ Error getting sender_name: " . $e->getMessage());
            }

            try {
                $senderEmail = $msg->sender_email;
                $this->line("  Sender Email: " . ($senderEmail ?? 'N/A'));
            } catch (\Exception $e) {
                $this->error("  ❌ Error getting sender_email: " . $e->getMessage());
            }

            // Check relationships
            if ($msg->sender_type === 'contact') {
                $this->line("  Sender Client ID: " . ($msg->sender_client_id ?? 'NULL'));
                $this->line("  Sender Client Loaded: " . ($msg->relationLoaded('senderClient') ? 'Yes' : 'No'));
                if ($msg->senderClient) {
                    $this->line("  Sender Client Name: " . $msg->senderClient->display_name);
                } else {
                    $this->warn("  ⚠ Sender client not found!");
                }
            } elseif ($msg->sender_type === 'agent') {
                $this->line("  Sender User ID: " . ($msg->sender_user_id ?? 'NULL'));
                $this->line("  Sender User Loaded: " . ($msg->relationLoaded('senderUser') ? 'Yes' : 'No'));
                if ($msg->senderUser) {
                    $this->line("  Sender User Name: " . $msg->senderUser->name);
                } else {
                    $this->warn("  ⚠ Sender user not found!");
                }
            }

            $this->line("  Content Length: " . strlen($msg->content ?? ''));
            $this->line("  Has Attachments (DB): " . ($msg->messageAttachments->count() > 0 ? 'Yes' : 'No'));
            $this->line("  Has Attachments (JSON): " . (!empty($msg->attachments) ? 'Yes' : 'No'));

            if ($msg->messageAttachments->count() > 0) {
                $this->line("  DB Attachments:");
                foreach ($msg->messageAttachments as $att) {
                    $this->line("    - {$att->original_filename} ({$att->file_type})");
                }
            }
        }

        $this->line('');
        $this->info('=== Test API Endpoint ===');
        $this->line("You can test the API endpoint:");
        $this->line("GET /conversations/{$conversationId}/messages");
        $this->line('');

        $this->info('=== Check Logs ===');
        $this->line("tail -f storage/logs/laravel.log | grep 'conversation_id.*{$conversationId}'");

        return 0;
    }
}

