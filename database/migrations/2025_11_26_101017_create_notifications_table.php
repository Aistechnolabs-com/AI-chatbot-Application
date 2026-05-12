<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Recipient user
            $table->foreignId('message_id')->nullable()->constrained()->onDelete('cascade'); // Related message
            $table->foreignId('conversation_id')->nullable()->constrained()->onDelete('cascade'); // Related conversation
            $table->foreignId('channel_id')->nullable()->constrained()->onDelete('set null'); // Related channel
            
            // Notification content
            $table->string('type')->default('new_message'); // Type: new_message, assignment, mention, etc.
            $table->string('title'); // Notification title (e.g., sender name)
            $table->text('content')->nullable(); // Notification content (message preview)
            $table->json('data')->nullable(); // Additional data (flexible for future use)
            
            // Status tracking
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            
            // Timestamps
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['user_id', 'is_read', 'created_at']); // For fetching unread notifications
            $table->index(['user_id', 'created_at']); // For fetching all notifications
            $table->index(['channel_id', 'user_id']); // For channel-wise filtering
            $table->index('created_at'); // For cleanup operations
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
