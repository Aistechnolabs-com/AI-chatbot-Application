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
        Schema::create('inbox_channels', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('inbox_id')->unique(); // Chatwoot inbox ID
            $table->string('name'); // Inbox name
            $table->string('channel_type'); // Channel::Whatsapp, Channel::FacebookPage, etc.
            $table->string('channel_id'); // Channel ID
            $table->string('avatar_url')->nullable();
            $table->boolean('greeting_enabled')->default(false);
            $table->text('greeting_message')->nullable();
            $table->boolean('working_hours_enabled')->default(false);
            $table->json('working_hours')->nullable();
            $table->string('timezone')->nullable();
            $table->string('phone_number')->nullable(); // For WhatsApp
            $table->string('provider')->nullable(); // whatsapp_cloud, etc.
            $table->json('provider_config')->nullable(); // API keys, tokens, etc.
            $table->timestamps();

            $table->index(['channel_type']);
            $table->index(['inbox_id', 'channel_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inbox_channels');
    }
};
