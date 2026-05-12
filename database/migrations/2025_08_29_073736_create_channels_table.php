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
        Schema::create('channels', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('chatwoot_inbox_id')->nullable();
            $table->string('name'); // e.g., "AIS WhatsApp", "AIS HR WhatsApp"
            $table->string('type')->default('whatsapp'); // whatsapp, email, etc.
            $table->text('description')->nullable();
            $table->json('configuration')->nullable(); // Channel-specific config
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            // Foreign key constraints
            $table->foreign('created_by')->references('id')->on('users');

            // Indexes
            $table->index(['type', 'is_active']);
            $table->index('chatwoot_inbox_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('channels');
    }
};
