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
        Schema::create('messages', function (Blueprint $table) {
            $table->id();

            // Chatwoot message details
            $table->unsignedBigInteger('chatwoot_id')->unique()->comment('Chatwoot message ID')->nullable();
            $table->unsignedBigInteger('conversation_id')->comment('CRM conversation ID');
            $table->unsignedBigInteger('chatwoot_conversation_id')->comment('Chatwoot conversation ID');

            // Message content and type
            $table->text('content')->nullable()->comment('Message text content');
            $table->string('content_type')->default('text')->comment('text, input_email, cards, input_select, image, file, audio, video');
            $table->string('message_type')->comment('incoming, outgoing');

            // Sender information (relationships only, no duplicate fields)
            $table->string('sender_type')->comment('contact, agent, bot, system');
            $table->unsignedBigInteger('sender_id')->nullable()->comment('Chatwoot sender ID');
            $table->unsignedBigInteger('sender_user_id')->nullable()->comment('CRM user ID of sender (for outgoing messages)');
            $table->unsignedBigInteger('sender_client_id')->nullable()->comment('Client ID of sender (for incoming messages from clients)');

            // Receiver information (relationships only)
            $table->string('receiver_type')->nullable()->comment('client, agent/user');
            $table->unsignedBigInteger('receiver_user_id')->nullable()->comment('CRM user ID of receiver (for incoming messages)');
            $table->unsignedBigInteger('receiver_client_id')->nullable()->comment('Client ID of receiver (for outgoing messages to clients)');

            // Message metadata
            $table->json('attachments')->nullable()->comment('JSON array of attachment data');
            $table->json('metadata')->nullable()->comment('Additional message metadata');
            $table->string('status')->default('sent')->comment('sent, delivered, read, failed');

            // Read tracking
            $table->boolean('mark_as_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->unsignedBigInteger('read_by_user_id')->nullable();

            // Timestamps
            $table->timestamp('chatwoot_created_at')->nullable()->comment('When created in Chatwoot');
            $table->timestamp('chatwoot_updated_at')->nullable()->comment('When last updated in Chatwoot');

            // CRM tracking
            $table->unsignedBigInteger('created_by')->nullable()->comment('CRM user who created this record');
            $table->unsignedBigInteger('updated_by')->nullable()->comment('CRM user who last updated');

            $table->timestamps();

            // Indexes for performance
            $table->index(['conversation_id', 'created_at']);
            $table->index(['chatwoot_conversation_id', 'created_at']);
            $table->index(['message_type', 'created_at']);
            $table->index(['sender_type', 'created_at']);
            $table->index(['sender_user_id', 'created_at']);
            $table->index(['sender_client_id', 'created_at']);
            $table->index(['receiver_user_id', 'created_at']);
            $table->index(['receiver_client_id', 'created_at']);
            $table->index(['receiver_type', 'created_at']);
            $table->index(['conversation_id', 'mark_as_read']);
            $table->index(['conversation_id', 'message_type', 'mark_as_read']);
            $table->index('chatwoot_created_at');

            // Foreign key constraints
            $table->foreign('conversation_id')->references('id')->on('conversations')->onDelete('cascade');
            $table->foreign('sender_user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('sender_client_id')->references('id')->on('clients')->onDelete('set null');
            $table->foreign('receiver_user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('receiver_client_id')->references('id')->on('clients')->onDelete('set null');
            $table->foreign('read_by_user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
