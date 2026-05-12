<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->string('integration_source')
                ->default('chatwoot')
                ->after('chatwoot_id')
                ->comment('chatwoot, whatsapp_direct, etc.');

            $table->string('integration_id')
                ->nullable()
                ->after('integration_source')
                ->comment('External message identifier (wamid, etc.)');

            $table->string('instance_name')
                ->nullable()
                ->after('integration_id')
                ->comment('Evolution instance slug for WhatsApp Direct');

            $table->string('from_number')->nullable()->after('receiver_client_id');
            $table->string('to_number')->nullable()->after('from_number');

            $table->string('media_url')->nullable()->after('attachments');
            $table->string('media_path')->nullable()->after('media_url');
            $table->string('media_mime_type')->nullable()->after('media_path');
            $table->string('media_filename')->nullable()->after('media_mime_type');

            $table->json('raw_payload')->nullable()->after('metadata');

            $table->index(['integration_source', 'integration_id'], 'messages_integration_lookup');
            $table->index(['instance_name']);
        });

        DB::statement('ALTER TABLE messages MODIFY chatwoot_conversation_id BIGINT UNSIGNED NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE messages MODIFY chatwoot_conversation_id BIGINT UNSIGNED NOT NULL');

        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex('messages_integration_lookup');
            $table->dropIndex(['instance_name']);

            $table->dropColumn([
                'integration_source',
                'integration_id',
                'instance_name',
                'from_number',
                'to_number',
                'media_url',
                'media_path',
                'media_mime_type',
                'media_filename',
                'raw_payload',
            ]);
        });
    }
};
