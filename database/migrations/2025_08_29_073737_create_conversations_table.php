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
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('channel_id')->nullable()->comment('Channel ID for multi-tenancy');

            // Chatwoot conversation details
            $table->unsignedBigInteger('chatwoot_id')->unique()->comment('Chatwoot conversation ID')->nullable();
            $table->unsignedBigInteger('inbox_id')->comment('Chatwoot inbox ID');
            $table->string('display_id')->nullable()->comment('Chatwoot display ID');

            // Conversation metadata
            $table->string('status')->default('open')->comment('open, resolved, pending, snoozed');
            $table->string('priority')->nullable()->comment('urgent, high, medium, low');
            $table->string('channel_name')->comment('WhatsApp, Facebook, Telegram, etc.');
            $table->string('channel_type')->comment('Channel::Whatsapp, Channel::FacebookPage, etc.');

            // Relationships (no duplicate fields)
            $table->unsignedBigInteger('clients_id')->nullable()->comment('Client ID associated with this conversation');
            $table->unsignedBigInteger('user_id')->nullable()->comment('CRM user ID associated with this conversation');

            // Timestamps
            $table->timestamp('chatwoot_created_at')->nullable()->comment('When created in Chatwoot');
            $table->timestamp('chatwoot_updated_at')->nullable()->comment('When last updated in Chatwoot');
            $table->timestamp('last_activity_at')->nullable()->comment('Last message timestamp');

            // CRM tracking
            $table->unsignedBigInteger('created_by')->nullable()->comment('CRM user who created this record');
            $table->unsignedBigInteger('updated_by')->nullable()->comment('CRM user who last updated');

            $table->timestamps();

            // Indexes for performance
            $table->index(['channel_id']);
            $table->index(['inbox_id', 'status']);
            $table->index(['channel_name', 'status']);
            $table->index(['clients_id', 'status']);
            $table->index(['user_id', 'status']);
            $table->index('last_activity_at');

            // Foreign key constraints
            $table->foreign('channel_id')->references('id')->on('channels')->onDelete('set null');
            $table->foreign('clients_id')->references('id')->on('clients')->onDelete('set null');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
