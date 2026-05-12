<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('telegram_webhook_payloads', function (Blueprint $table) {
            $table->id();
            $table->string('event_type', 100)->nullable();        // message, edited_message, my_chat_member, etc.
            $table->json('payload');                                // Raw Telegram Update JSON
            $table->string('status', 20)->default('pending');      // pending, processed, failed
            $table->boolean('processed')->default(false);
            $table->text('error_message')->nullable();
            $table->bigInteger('telegram_update_id')->nullable()->index();
            $table->bigInteger('telegram_chat_id')->nullable()->index();
            $table->unsignedBigInteger('channel_id')->nullable();
            $table->string('source_ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();

            $table->foreign('channel_id')->references('id')->on('channels')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('telegram_webhook_payloads');
    }
};
