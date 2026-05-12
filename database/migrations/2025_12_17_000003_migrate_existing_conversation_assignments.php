<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Migrate existing user_id assignments to the new conversation_assignments table
     * and populate owner_id and assigned_agents_count in conversations table
     */
    public function up(): void
    {
        Log::info('Starting migration of existing conversation assignments...');
        
        // Get count of conversations with assignments
        $assignedCount = DB::table('conversations')
            ->whereNotNull('user_id')
            ->count();
        
        Log::info("Found {$assignedCount} conversations with existing assignments");
        
        // Migrate existing assignments to conversation_assignments table
        // All existing user_id assignments become "owner" role
        $inserted = DB::statement("
            INSERT INTO conversation_assignments 
                (conversation_id, user_id, role, assigned_by, assigned_at, created_at, updated_at)
            SELECT 
                id as conversation_id,
                user_id,
                'owner' as role,
                user_id as assigned_by,
                created_at as assigned_at,
                created_at,
                updated_at
            FROM conversations
            WHERE user_id IS NOT NULL
        ");
        
        if ($inserted) {
            Log::info("Successfully migrated {$assignedCount} assignments to conversation_assignments table");
        } else {
            Log::warning('Migration insert returned false');
        }
        
        // Update owner_id in conversations table (copy from user_id)
        $updated = DB::statement("
            UPDATE conversations
            SET owner_id = user_id,
                assigned_agents_count = CASE 
                    WHEN user_id IS NOT NULL THEN 1 
                    ELSE 0 
                END
            WHERE id > 0
        ");
        
        if ($updated) {
            Log::info('Successfully updated owner_id and assigned_agents_count in conversations table');
        }
        
        // Verify migration
        $assignmentsCount = DB::table('conversation_assignments')->count();
        $ownersCount = DB::table('conversations')->whereNotNull('owner_id')->count();
        
        Log::info('Migration verification:', [
            'conversation_assignments_count' => $assignmentsCount,
            'conversations_with_owner_count' => $ownersCount,
            'match' => $assignmentsCount === $ownersCount
        ]);
        
        if ($assignmentsCount !== $ownersCount) {
            Log::warning('WARNING: Assignment counts do not match! Manual verification needed.');
        }
        
        Log::info('Conversation assignments migration completed successfully');
    }

    /**
     * Reverse the migrations.
     * 
     * Rollback: Clear the conversation_assignments table and reset owner_id
     */
    public function down(): void
    {
        Log::info('Rolling back conversation assignments migration...');
        
        // Clear conversation_assignments table
        DB::table('conversation_assignments')->truncate();
        Log::info('Cleared conversation_assignments table');
        
        // Reset owner_id and assigned_agents_count in conversations
        DB::statement("
            UPDATE conversations
            SET owner_id = NULL,
                assigned_agents_count = 0
            WHERE id > 0
        ");
        
        Log::info('Reset owner_id and assigned_agents_count in conversations table');
        Log::info('Rollback completed - assignments restored to user_id column only');
    }
};

