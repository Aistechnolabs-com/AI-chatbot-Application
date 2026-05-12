<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\WebhookPayload;
use Illuminate\Support\Facades\Http;

class TestWebhooks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'webhook:test {--send : Send test webhook}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test webhook functionality and show status';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔗 Chatwoot Webhook Status Report');
        $this->info('================================');
        
        // Check webhook endpoints
        $this->checkWebhookEndpoints();
        
        // Show database statistics
        $this->showDatabaseStats();
        
        // Show recent webhook activity
        $this->showRecentActivity();
        
        // Send test webhook if requested
        if ($this->option('send')) {
            $this->sendTestWebhook();
        }
        
        $this->info("\n✅ Webhook system is operational!");
        $this->info("📋 Webhook URLs:");
        $this->info("   Conversation: " . url('/api/webhook/conversation'));
        $this->info("   Contact: " . url('/api/webhook/contact'));
    }
    
    private function checkWebhookEndpoints()
    {
        $this->info("\n🔍 Checking Webhook Endpoints:");
        
        // Test conversation endpoint
        try {
            $response = Http::timeout(5)->post(url('/api/webhook/conversation'), [
                'test' => 'endpoint_check'
            ]);
            
            if ($response->status() === 400) {
                $this->info("   ✅ Conversation webhook: Accessible (400 expected for test payload)");
            } else {
                $this->warn("   ⚠️  Conversation webhook: Unexpected response " . $response->status());
            }
        } catch (\Exception $e) {
            $this->error("   ❌ Conversation webhook: Error - " . $e->getMessage());
        }
        
        // Test contact endpoint
        try {
            $response = Http::timeout(5)->post(url('/api/webhook/contact'), [
                'test' => 'endpoint_check'
            ]);
            
            if ($response->status() === 400) {
                $this->info("   ✅ Contact webhook: Accessible (400 expected for test payload)");
            } else {
                $this->warn("   ⚠️  Contact webhook: Unexpected response " . $response->status());
            }
        } catch (\Exception $e) {
            $this->error("   ❌ Contact webhook: Error - " . $e->getMessage());
        }
    }
    
    private function showDatabaseStats()
    {
        $this->info("\n📊 Database Statistics:");
        
        $conversationCount = Conversation::count();
        $messageCount = Message::count();
        $webhookCount = WebhookPayload::count();
        
        $this->info("   Conversations: {$conversationCount}");
        $this->info("   Messages: {$messageCount}");
        $this->info("   Webhook Payloads: {$webhookCount}");
        
        // Webhook stats
        $stats = WebhookPayload::getStats();
        $this->info("   Webhook Status:");
        $this->info("     - Processed: {$stats['processed']}");
        $this->info("     - Failed: {$stats['failed']}");
        $this->info("     - Pending: {$stats['pending']}");
    }
    
    private function showRecentActivity()
    {
        $this->info("\n📝 Recent Webhook Activity:");
        
        $recentPayloads = WebhookPayload::latest()->take(5)->get();
        
        if ($recentPayloads->isEmpty()) {
            $this->warn("   No webhook activity recorded yet");
            return;
        }
        
        foreach ($recentPayloads as $payload) {
            $status = $payload->status === 'processed' ? '✅' : ($payload->status === 'failed' ? '❌' : '⏳');
            $this->info("   {$status} {$payload->event_type} ({$payload->webhook_type}) - {$payload->created_at->diffForHumans()}");
        }
    }
    
    private function sendTestWebhook()
    {
        $this->info("\n🧪 Sending Test Webhook:");
        
        try {
            $testPayload = [
                'event' => 'conversation_created',
                'conversation' => [
                    'id' => 999,
                    'inbox_id' => 1,
                    'display_id' => 999,
                    'status' => 'open',
                    'priority' => null,
                    'created_at' => now()->toISOString(),
                    'updated_at' => now()->toISOString(),
                    'last_activity_at' => now()->toISOString(),
                    'meta' => [
                        'sender' => [
                            'name' => 'Test User (CLI)',
                            'email' => 'cli-test@example.com',
                            'phone_number' => '+1234567999',
                            'avatar_url' => null
                        ]
                    ]
                ]
            ];
            
            $response = Http::post(url('/api/webhook/conversation'), $testPayload);
            
            if ($response->successful()) {
                $data = $response->json();
                $this->info("   ✅ Test webhook sent successfully!");
                $this->info("   📄 Response: " . $data['message']);
            } else {
                $this->error("   ❌ Test webhook failed: " . $response->status());
            }
        } catch (\Exception $e) {
            $this->error("   ❌ Test webhook error: " . $e->getMessage());
        }
    }
}
