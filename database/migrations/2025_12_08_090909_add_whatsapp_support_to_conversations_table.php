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
        Schema::table('conversations', function (Blueprint $table) {
            $table->string('integration_source')
                ->default('chatwoot')
                ->after('channel_id')
                ->comment('chatwoot, whatsapp_direct, etc.');

            $table->string('integration_id')
                ->nullable()
                ->after('integration_source')
                ->comment('External conversation identifier (remote JID, thread ID, etc.)');

            $table->string('remote_jid')
                ->nullable()
                ->after('integration_id')
                ->comment('Raw remote JID / WhatsApp JID');

            $table->string('contact_phone')
                ->nullable()
                ->after('remote_jid')
                ->comment('Cached contact phone for non-Chatwoot channels');

            $table->string('contact_display_name')
                ->nullable()
                ->after('contact_phone')
                ->comment('Cached contact name when no Client record exists yet');

            $table->string('contact_profile_url')
                ->nullable()
                ->after('contact_display_name')
                ->comment('Profile picture URL for WhatsApp or other channels');

            $table->string('instance_name')
                ->nullable()
                ->after('channel_type')
                ->comment('Evolution instance slug / channel key');

            $table->uuid('instance_id')
                ->nullable()
                ->after('instance_name')
                ->comment('Evolution instance UUID (if provided)');

            $table->json('metadata')
                ->nullable()
                ->after('greeting_sent_at')
                ->comment('Arbitrary channel metadata (connection state, labels, etc.)');

            $table->index(['integration_source', 'integration_id'], 'conversations_integration_lookup');
            $table->index(['instance_name']);
        });

        DB::statement('ALTER TABLE conversations MODIFY inbox_id BIGINT UNSIGNED NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE conversations MODIFY inbox_id BIGINT UNSIGNED NOT NULL');

        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex('conversations_integration_lookup');
            $table->dropIndex(['instance_name']);

            $table->dropColumn([
                'integration_source',
                'integration_id',
                'remote_jid',
                'contact_phone',
                'contact_display_name',
                'contact_profile_url',
                'instance_name',
                'instance_id',
                'metadata',
            ]);
        });
    }
};
