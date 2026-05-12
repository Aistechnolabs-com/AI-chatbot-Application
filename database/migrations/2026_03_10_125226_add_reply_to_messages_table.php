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
        Schema::table('messages', function (Blueprint $table) {
            // Adding parent_message_id as bigint unsigned and nullable
            $table->bigInteger('parent_message_id')->unsigned()->nullable()->after('chatwoot_updated_at');
            
            // Adding quoted_message_payload as JSON and nullable
            $table->json('quoted_message_payload')->nullable()->after('parent_message_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            // Dropping parent_message_id and quoted_message_payload
            $table->dropColumn(['parent_message_id', 'quoted_message_payload']);
        });
    }
};
