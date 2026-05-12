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
        Schema::create('webhook_payloads', function (Blueprint $table) {
            $table->id();
            $table->string('webhook_type'); // 'conversation' or 'contact'
            $table->string('event_type'); // 'conversation_created', 'message_created', etc.
            $table->json('payload'); // Full webhook payload
            $table->string('status')->default('processed'); // 'processed', 'failed', 'pending'
            $table->text('error_message')->nullable();
            $table->string('source_ip')->nullable();
            $table->timestamps();
            
            $table->index(['webhook_type', 'created_at']);
            $table->index(['event_type', 'created_at']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_payloads');
    }
};
