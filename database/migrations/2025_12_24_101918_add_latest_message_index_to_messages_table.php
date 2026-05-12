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
        // Use raw SQL for composite index with descending order support
        // We check if it exists first because it was manually created during optimization
        $indexExists = \Illuminate\Support\Facades\DB::select("SHOW INDEX FROM messages WHERE Key_name = 'idx_messages_latest_by_type'");
        
        if (empty($indexExists)) {
            \Illuminate\Support\Facades\DB::statement("CREATE INDEX idx_messages_latest_by_type ON messages (conversation_id, message_type, deleted_at, chatwoot_created_at DESC)");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('idx_messages_latest_by_type');
        });
    }
};
