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
        Schema::create('group_participants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conversation_id')->comment('Foreign key to conversations table');

            // Participant identification
            $table->string('participant_phone')->comment('Phone number from Periskope');
            $table->string('participant_name')->nullable()->comment('Display name');
            $table->string('participant_id')->nullable()->comment('Periskope participant ID');

            // Participant metadata
            $table->boolean('is_admin')->default(false)->comment('Is group admin');
            $table->boolean('is_internal')->default(false)->comment('Is internal (org) member');
            $table->string('role')->nullable()->comment('admin, member, etc.');

            // Status tracking
            $table->timestamp('joined_at')->nullable()->comment('When participant joined the group');
            $table->timestamp('left_at')->nullable()->comment('When participant left the group');
            $table->boolean('is_active')->default(true)->comment('Whether participant is currently active in group');

            $table->timestamps();

            // Foreign keys
            $table->foreign('conversation_id')->references('id')->on('conversations')->onDelete('cascade');

            // Indexes for performance
            $table->index('conversation_id');
            $table->index('participant_phone');
            $table->index('is_active');
            $table->index('is_admin');

            // Unique constraint: one participant per conversation (by phone)
            $table->unique(['conversation_id', 'participant_phone'], 'unique_participant_per_conversation');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('group_participants');
    }
};
