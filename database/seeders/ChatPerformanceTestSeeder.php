<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Client;
use App\Models\Channel;
use Carbon\Carbon;

class ChatPerformanceTestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * This seeder creates:
     * - 1,000 conversations (configurable)
     * - 1,000 messages per conversation (configurable)
     * 
     * Uses bulk inserts for performance
     */
    public function run(): void
    {
        // ✅ Configurable parameters (easier to test)
        $conversationCount = (int) $this->command->ask('How many conversations?', 1000);
        $messagesPerConversation = (int) $this->command->ask('How many messages per conversation?', 1000);
        
        $totalMessages = $conversationCount * $messagesPerConversation;
        
        $this->command->info('🚀 Starting Chat Performance Test Seeder...');
        $this->command->info("📊 Will create:");
        $this->command->info("   - {$conversationCount} conversations");
        $this->command->info("   - {$totalMessages} messages total ({$messagesPerConversation} per conversation)");
        
        $estimatedTime = ceil(($totalMessages / 1000000) * 60); // ~1M messages per minute
        $this->command->info("⏱️  Estimated time: ~{$estimatedTime} minutes");
        
        if (!$this->command->confirm('Do you want to continue?', true)) {
            $this->command->warn('Seeding cancelled');
            return;
        }

        $startTime = now();

        // 🧹 Cleanup previous test data
        $this->command->info('🧹 Cleaning up previous test data...');
        DB::table('messages')->where('chatwoot_conversation_id', '>=', 900000)->delete();
        DB::table('conversations')->where('chatwoot_id', '>=', 900000)->delete();
        DB::table('clients')->where('first_name', 'Perf Test')->delete();
        $this->command->info('✅ Cleanup complete');
        
        // Get a channel to use
        $channel = Channel::first();
        if (!$channel) {
            $this->command->error('No channels found! Please create at least one channel first.');
            return;
        }
        
        $this->command->info("Using channel: {$channel->name} (ID: {$channel->id})");
        
        // Step 1: Get or create clients
        $this->command->info('📝 Step 1: Preparing clients...');
        $clientIds = $this->getOrCreateClients($conversationCount);
        
        // Step 2: Create conversations
        $this->command->info("💬 Step 2: Creating {$conversationCount} conversations...");
        $conversationIds = $this->createConversations($channel, $clientIds, $conversationCount);
        
        // Step 3: Create messages
        $this->command->info("📨 Step 3: Creating {$totalMessages} messages...");
        $this->createMessages($conversationIds, $messagesPerConversation);
        
        $duration = now()->diffInSeconds($startTime);
        $this->command->info('✅ Seeding complete!');
        $this->command->info("⏱️  Total time: {$duration} seconds (" . gmdate('H:i:s', $duration) . ")");
        $this->command->info('📊 Created:');
        $this->command->info("   - {$conversationCount} conversations");
        $this->command->info("   - {$totalMessages} messages");
    }
    
    /**
     * Get existing clients or create new ones
     */
    private function getOrCreateClients(int $needed): array
    {
        $existing = Client::limit($needed)->pluck('id')->toArray();
        $existingCount = count($existing);
        
        if ($existingCount >= $needed) {
            $this->command->info("✅ Using {$existingCount} existing clients");
            return $existing;
        }
        
        $toCreate = $needed - $existingCount;
        $this->command->info("Creating {$toCreate} new clients...");
        
        $batchSize = 500;
        $batches = ceil($toCreate / $batchSize);
        
        $bar = $this->command->getOutput()->createProgressBar($batches);
        $bar->start();
        
        for ($i = 0; $i < $batches; $i++) {
            $clients = [];
            $currentBatchSize = min($batchSize, $toCreate - ($i * $batchSize));
            
            for ($j = 0; $j < $currentBatchSize; $j++) {
                $num = ($i * $batchSize) + $j + $existingCount + 1;
                $clients[] = [
                    'first_name' => 'Perf Test',
                    'last_name' => "Client {$num}",
                    'name' => "Perf Test Client {$num}",
                    'phone' => '+1' . str_pad($num, 10, '0', STR_PAD_LEFT),
                    'status' => 'active',
                    'client_type' => 'general',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            
            DB::table('clients')->insert($clients);
            $bar->advance();
        }
        
        $bar->finish();
        $this->command->newLine();
        
        // Get all client IDs
        return Client::limit($needed)->pluck('id')->toArray();
    }
    
    /**
     * Create conversations
     */
    private function createConversations(Channel $channel, array $clientIds, int $count): array
    {
        $conversationIds = [];
        $batchSize = 500;
        $batches = ceil($count / $batchSize);
        
        $bar = $this->command->getOutput()->createProgressBar($batches);
        $bar->start();
        
        $baseId = 900000; // Start from high ID to avoid conflicts
        
        for ($i = 0; $i < $batches; $i++) {
            $conversations = [];
            $currentBatchSize = min($batchSize, $count - ($i * $batchSize));
            
            for ($j = 0; $j < $currentBatchSize; $j++) {
                $num = ($i * $batchSize) + $j;
                $clientId = $clientIds[$num % count($clientIds)];
                
                $conversations[] = [
                    'channel_id' => $channel->id,
                    'inbox_id' => $channel->chatwoot_inbox_id ?? 1,
                    'channel_name' => $channel->name ?? 'Test Channel',
                    'channel_type' => $channel->type ?? 'Channel::Whatsapp',
                    'clients_id' => $clientId,
                    'chatwoot_id' => $baseId + $num,
                    'display_id' => $num + 1,
                    'status' => ['open', 'pending'][array_rand(['open', 'pending'])],
                    'priority' => rand(0, 2),
                    'is_pinned' => false,
                    'last_activity_at' => Carbon::now()->subMinutes(rand(0, 1000)),
                    'created_at' => Carbon::now()->subDays(rand(0, 30)),
                    'updated_at' => now(),
                ];
            }
            
            DB::table('conversations')->insert($conversations);
            
            // Get the IDs of inserted conversations
            $startId = DB::getPdo()->lastInsertId();
            for ($k = 0; $k < $currentBatchSize; $k++) {
                $conversationIds[] = $startId + $k;
            }
            
            $bar->advance();
        }
        
        $bar->finish();
        $this->command->newLine();
        
        return $conversationIds;
    }
    
    /**
     * Create messages (bulk inserts for performance)
     */
    private function createMessages(array $conversationIds, int $messagesPerConversation): void
    {
        $batchSize = 1000; // Insert 1000 messages at a time
        $totalMessages = count($conversationIds) * $messagesPerConversation;
        $totalBatches = ceil($totalMessages / $batchSize);
        
        $bar = $this->command->getOutput()->createProgressBar($totalBatches);
        $bar->start();
        
        $messages = [];
        $messageCount = 0;
        
        foreach ($conversationIds as $conversationId) {
            for ($i = 0; $i < $messagesPerConversation; $i++) {
                $isIncoming = $i % 3 !== 0; // 2/3 incoming, 1/3 outgoing
                $minutesAgo = $messagesPerConversation - $i;
                
                $messages[] = [
                    'conversation_id' => $conversationId,
                    'chatwoot_conversation_id' => $conversationId + 900000, // Matching the logic from createConversations
                    'chatwoot_id' => ($conversationId * 100000) + $i,
                    'content' => "Test message {$i} for conversation {$conversationId}",
                    'content_type' => 'text',
                    'message_type' => $isIncoming ? 'incoming' : 'outgoing',
                    'sender_type' => $isIncoming ? 'contact' : 'agent',
                    // 'sender_name' removed as it's not in the schema
                    'status' => 'sent',
                    'mark_as_read' => rand(0, 100) < 70, // 70% read
                    'chatwoot_created_at' => Carbon::now()->subMinutes($minutesAgo),
                    'created_at' => Carbon::now()->subMinutes($minutesAgo),
                    'updated_at' => now(),
                ];
                
                $messageCount++;
                
                // Insert when batch is full
                if (count($messages) >= $batchSize) {
                    DB::table('messages')->insert($messages);
                    $messages = [];
                    $bar->advance();
                }
            }
        }
        
        // Insert remaining messages
        if (count($messages) > 0) {
            DB::table('messages')->insert($messages);
            $bar->advance();
        }
        
        $bar->finish();
        $this->command->newLine();
    }
}
