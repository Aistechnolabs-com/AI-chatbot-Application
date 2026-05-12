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
        Schema::create('periskope_webhook_payloads', function (Blueprint $table) {
            $table->id();
            $table->string('event_type')->nullable();
            $table->string('status')->default('pending');
            $table->text('error_message')->nullable();
            $table->string('source_ip')->nullable();
            $table->text('user_agent')->nullable();
            $table->json('headers')->nullable();
            $table->json('payload');
            $table->string('account_identifier')->nullable();
            $table->unsignedBigInteger('channel_id')->nullable();
            $table->string('conversation_integration_id')->nullable();
            $table->string('message_integration_id')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('message_direction')->nullable();
            $table->text('message_content')->nullable();
            $table->string('message_content_type')->nullable();
            $table->boolean('has_attachments')->default(false);
            $table->unsignedInteger('attachments_count')->default(0);
            $table->boolean('processed')->default(false);
            $table->timestamp('received_at')->nullable();
            $table->timestamps();

            $table->index(['account_identifier', 'channel_id'], 'periskope_payload_account_channel_idx');
            $table->index('conversation_integration_id', 'periskope_payload_conversation_idx');
            $table->index('message_integration_id', 'periskope_payload_message_idx');

            $table->foreign('channel_id')->references('id')->on('channels')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('periskope_webhook_payloads');
    }
};

