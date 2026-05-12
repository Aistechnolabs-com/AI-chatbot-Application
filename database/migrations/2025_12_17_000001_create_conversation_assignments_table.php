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
        Schema::create('conversation_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('conversation_id')->comment('FK to conversations table');
            $table->unsignedBigInteger('user_id')->comment('FK to users table - the assigned agent');
            $table->enum('role', ['owner', 'assistant'])->default('assistant')->comment('Agent role in this conversation');
            $table->unsignedBigInteger('assigned_by')->nullable()->comment('FK to users table - who made this assignment');
            $table->timestamp('assigned_at')->useCurrent()->comment('When assignment was made');
            $table->timestamps();
            
            // Foreign Keys
            $table->foreign('conversation_id')
                ->references('id')
                ->on('conversations')
                ->onDelete('cascade')
                ->comment('Delete assignments when conversation is deleted');
            
            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade')
                ->comment('Delete assignments when user is deleted');
            
            $table->foreign('assigned_by')
                ->references('id')
                ->on('users')
                ->onDelete('set null')
                ->comment('Preserve assignment even if assigner is deleted');
            
            // Indexes for performance
            $table->index(['conversation_id', 'user_id'], 'idx_conversation_user');
            $table->index(['user_id', 'conversation_id'], 'idx_user_conversations');
            $table->index('role', 'idx_role');
            $table->index('assigned_at', 'idx_assigned_at');
            
            // Unique constraint - one user can only have one role per conversation
            $table->unique(['conversation_id', 'user_id'], 'unique_conversation_user');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conversation_assignments');
    }
};


