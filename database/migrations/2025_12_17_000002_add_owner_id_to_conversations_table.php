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
        Schema::table('conversations', function (Blueprint $table) {
            // Add owner_id column (denormalized for performance)
            $table->unsignedBigInteger('owner_id')
                ->nullable()
                ->after('user_id')
                ->comment('Primary owner of conversation (denormalized from assignments table)');
            
            // Add cached count of assigned agents
            $table->tinyInteger('assigned_agents_count')
                ->unsigned()
                ->default(0)
                ->after('owner_id')
                ->comment('Cached count of assigned agents (owner + assistants)');
            
            // Foreign key for owner_id
            $table->foreign('owner_id')
                ->references('id')
                ->on('users')
                ->onDelete('set null')
                ->comment('Conversation becomes unassigned if owner deleted');
            
            // Index for performance
            $table->index('owner_id', 'idx_owner_id');
            $table->index('assigned_agents_count', 'idx_assigned_count');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            // Drop foreign key first
            $table->dropForeign(['owner_id']);
            
            // Drop indexes
            $table->dropIndex('idx_owner_id');
            $table->dropIndex('idx_assigned_count');
            
            // Drop columns
            $table->dropColumn(['owner_id', 'assigned_agents_count']);
        });
    }
};

