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
        Schema::create('chatwoot_configurations', function (Blueprint $table) {
            $table->id();

            // Only the fields matching your environment variables
            $table->string('chatwoot_host')->nullable();
            $table->string('chatwoot_api_host')->nullable();
            $table->string('chatwoot_api_version')->default('v1');
            $table->string('chatwoot_account_id');
            $table->string('chatwoot_api_key')->nullable();
            $table->string('chatwoot_email')->nullable();
            $table->string('chatwoot_password')->nullable();

            // System fields
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_tested_at')->nullable();
            $table->text('last_test_result')->nullable();
            $table->timestamps();

            // Indexes and unique constraints
            $table->index(['is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chatwoot_configurations');
    }
};
