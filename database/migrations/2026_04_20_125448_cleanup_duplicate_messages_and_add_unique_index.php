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
        // 1. Cleanup existing duplicates before adding unique index
        // We keep the oldest record (lowest id) for each unique combination
        DB::statement("
            DELETE m1 FROM messages m1
            INNER JOIN messages m2 
            WHERE m1.id > m2.id 
            AND m1.conversation_id = m2.conversation_id
            AND m1.integration_source = m2.integration_source
            AND m1.integration_id = m2.integration_id
            AND m1.integration_id IS NOT NULL
        ");

        // 2. Add unique index
        Schema::table('messages', function (Blueprint $table) {
            $table->unique(['conversation_id', 'integration_source', 'integration_id'], 'messages_integration_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropUnique('messages_integration_unique');
        });
    }
};
