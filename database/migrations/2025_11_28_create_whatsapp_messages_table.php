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
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained('whatsapp_conversations')->cascadeOnDelete();
            $table->string('message_id')->unique();
            $table->string('instance_name');
            $table->string('from_number');
            $table->string('to_number')->nullable();
            $table->text('message_content');
            $table->string('message_type')->default('text'); // text, image, video, document, audio
            $table->string('media_url')->nullable();
            $table->string('media_mime_type')->nullable();
            $table->string('media_filename')->nullable();
            $table->boolean('from_me')->default(false);
            $table->string('status')->default('pending'); // pending, sent, delivered, read, failed
            $table->json('raw_data')->nullable();
            $table->timestamps();
            
            $table->index('message_id');
            $table->index('conversation_id');
            $table->index('from_number');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};



