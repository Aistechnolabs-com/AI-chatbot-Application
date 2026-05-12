<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            // Add index on conversation_id for faster conversation lookups
            $table->index('conversation_id', 'idx_messages_conversation_id');

            // Add index on created_at for sorting
            $table->index('created_at', 'idx_messages_created_at');

            // Add composite index for conversation_id + created_at (most common query pattern)
            $table->index(['conversation_id', 'created_at'], 'idx_messages_conv_created');

            // Add full-text index on content for faster LIKE searches
            // Note: Full-text indexes work best with InnoDB in MySQL 5.6+
            if (DB::getDriverName() !== 'sqlite') {
                DB::statement('ALTER TABLE messages ADD FULLTEXT INDEX idx_messages_content_fulltext (content)');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            // Drop indexes in reverse order
            $table->dropIndex('idx_messages_conversation_id');
            $table->dropIndex('idx_messages_created_at');
            $table->dropIndex('idx_messages_conv_created');

            // Drop full-text index
            if (DB::getDriverName() !== 'sqlite') {
                DB::statement('ALTER TABLE messages DROP INDEX idx_messages_content_fulltext');
            }
        });
    }
};
