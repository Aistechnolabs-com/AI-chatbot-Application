<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;

class ConversationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get admin user for assignment
        $adminUser = User::where('username', 'admin')->first();

        if (!$adminUser) {
            $this->command->error('Admin user not found. Please run RolePermissionSeeder first.');
            return;
        }

        // Get sample clients to link conversations to
        $clients = \App\Models\Client::limit(3)->get();

        // Create sample conversations
        $conversations = [
            [
                'chatwoot_id' => 1001,
                'inbox_id' => 2,
                'display_id' => 1001,
                'status' => 'open',
                'priority' => 'medium',
                'channel_name' => 'WhatsApp',
                'channel_type' => 'Channel::Whatsapp',
                'clients_id' => $clients->get(0)?->id,
                'user_id' => $adminUser->id,
                'chatwoot_created_at' => now()->subHours(2),
                'chatwoot_updated_at' => now()->subMinutes(30),
                'last_activity_at' => now()->subMinutes(30),
                'created_by' => $adminUser->id,
            ],
            [
                'chatwoot_id' => 1002,
                'inbox_id' => 4,
                'display_id' => 1002,
                'status' => 'pending',
                'priority' => 'high',
                'channel_name' => 'Facebook Messenger',
                'channel_type' => 'Channel::FacebookPage',
                'clients_id' => $clients->get(1)?->id,
                'user_id' => $adminUser->id,
                'chatwoot_created_at' => now()->subHours(4),
                'chatwoot_updated_at' => now()->subHours(1),
                'last_activity_at' => now()->subHours(1),
                'created_by' => $adminUser->id,
            ],
            [
                'chatwoot_id' => 1003,
                'inbox_id' => 3,
                'display_id' => 1003,
                'status' => 'resolved',
                'priority' => 'low',
                'channel_name' => 'Telegram',
                'channel_type' => 'Channel::Telegram',
                'clients_id' => $clients->get(2)?->id,
                'user_id' => $adminUser->id,
                'chatwoot_created_at' => now()->subDays(1),
                'chatwoot_updated_at' => now()->subHours(6),
                'last_activity_at' => now()->subHours(6),
                'created_by' => $adminUser->id,
            ],
        ];

        foreach ($conversations as $conversationData) {
            $conversation = Conversation::create($conversationData);

            // Create sample messages for each conversation
            $this->createSampleMessages($conversation, $adminUser);
        }

        $this->command->info('Sample conversations and messages created successfully!');
    }

    /**
     * Create sample messages for a conversation
     */
    private function createSampleMessages(Conversation $conversation, User $adminUser)
    {
        $messages = [
            // Customer message
            [
                'chatwoot_id' => $conversation->chatwoot_id * 1000 + 1,
                'conversation_id' => $conversation->id,
                'chatwoot_conversation_id' => $conversation->chatwoot_id,
                'content' => 'Hi, I have a question about your services.',
                'content_type' => 'text',
                'message_type' => 'incoming',
                'sender_type' => 'contact',
                'sender_client_id' => $conversation->clients_id,
                'receiver_type' => 'agent',
                'receiver_user_id' => $adminUser->id,
                'status' => 'read',
                'chatwoot_created_at' => $conversation->chatwoot_created_at,
                'created_by' => $adminUser->id,
            ],

            // Agent response
            [
                'chatwoot_id' => $conversation->chatwoot_id * 1000 + 2,
                'conversation_id' => $conversation->id,
                'chatwoot_conversation_id' => $conversation->chatwoot_id,
                'content' => 'Hello! Thank you for reaching out. I\'d be happy to help you with any questions about our services. What would you like to know?',
                'content_type' => 'text',
                'message_type' => 'outgoing',
                'sender_type' => 'agent',
                'sender_user_id' => $adminUser->id,
                'receiver_type' => 'client',
                'receiver_client_id' => $conversation->clients_id,
                'status' => 'delivered',
                'chatwoot_created_at' => $conversation->chatwoot_created_at->addMinutes(5),
                'created_by' => $adminUser->id,
            ],

            // Customer follow-up
            [
                'chatwoot_id' => $conversation->chatwoot_id * 1000 + 3,
                'conversation_id' => $conversation->id,
                'chatwoot_conversation_id' => $conversation->chatwoot_id,
                'content' => 'I\'m interested in your SEO services. Can you tell me more about your packages?',
                'content_type' => 'text',
                'message_type' => 'incoming',
                'sender_type' => 'contact',
                'sender_client_id' => $conversation->clients_id,
                'receiver_type' => 'agent',
                'receiver_user_id' => $adminUser->id,
                'status' => 'read',
                'chatwoot_created_at' => $conversation->chatwoot_created_at->addMinutes(10),
                'created_by' => $adminUser->id,
            ],
        ];

        foreach ($messages as $messageData) {
            Message::create($messageData);
        }
    }
}
