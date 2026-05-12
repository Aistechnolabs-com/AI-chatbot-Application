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
        Schema::create('follow_ups', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->unsignedBigInteger('conversation_id');
            $table->unsignedBigInteger('inbox_id');
            $table->unsignedBigInteger('account_id')->nullable();
            $table->timestamp('follow_up_time');
            $table->string('follow_up_order')->default('followup1');
            $table->string('follow_up_time_key')->nullable()
                  ->comment('Reference to follow_up_times.key for dynamic intervals');
            $table->timestamp('client_last_message_time');
            $table->string('channel_id');
            $table->enum('status', ['pending', 'completed', 'paused', 'cancelled'])->default('pending');
            $table->boolean('is_meeting_scheduled')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            // Foreign key constraints
            $table->foreign('client_id')->references('id')->on('clients')->onDelete('cascade');
            $table->foreign('conversation_id')->references('id')->on('conversations')->onDelete('cascade');

            // Indexes for better performance
            $table->index(['client_id', 'status']);
            $table->index(['follow_up_time', 'status']);
            $table->index(['conversation_id']);
            $table->index(['inbox_id']);
            $table->index('follow_up_time_key');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('follow_ups');
    }
};
