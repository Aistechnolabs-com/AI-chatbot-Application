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
        Schema::create('follow_up_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('conversation_id')->nullable();
            $table->unsignedBigInteger('follow_up_time_id')->nullable();
            $table->unsignedBigInteger('original_follow_up_id')->nullable(); // Reference to original follow_up
            $table->string('follow_up_order'); // followup1, followup2, etc.
            $table->integer('order_sequence')->default(1); // 1, 2, 3, etc.
            $table->text('message_sent')->nullable();
            $table->timestamp('scheduled_time');
            $table->timestamp('sent_time');
            $table->enum('status', ['completed', 'failed', 'cancelled'])->default('completed');
            $table->text('error_message')->nullable();
            $table->string('channel_type')->nullable(); // whatsapp, facebook, etc.
            $table->unsignedBigInteger('channel_id')->nullable();
            $table->unsignedBigInteger('inbox_id')->nullable();
            $table->json('metadata')->nullable(); // Additional data like template used, etc.
            $table->timestamps();

            // Foreign key constraints
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
            $table->foreign('conversation_id')->references('id')->on('conversations')->onDelete('set null');
            $table->foreign('follow_up_time_id')->references('id')->on('follow_up_times')->onDelete('cascade');
            $table->foreign('original_follow_up_id')->references('id')->on('follow_ups')->onDelete('set null');

            // Indexes
            $table->index(['client_id', 'created_at']);
            $table->index(['status', 'sent_time']);
            $table->index(['follow_up_order', 'client_id']);
            $table->index('scheduled_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('follow_up_histories');
    }
};
