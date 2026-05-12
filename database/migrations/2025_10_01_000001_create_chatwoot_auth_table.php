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
        Schema::create('chatwoot_auth', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            // Chatwoot credentials
            $table->string('chatwoot_email');
            $table->string('chatwoot_password')->nullable(); // We'll encrypt this

            // Authentication tokens from Chatwoot
            $table->text('access_token')->nullable();
            $table->string('authorization')->nullable();
            $table->string('uid')->nullable();

            // Chatwoot account details
            $table->unsignedBigInteger('chatwoot_account_id')->nullable();
            $table->unsignedBigInteger('chatwoot_user_id')->nullable();
            $table->string('chatwoot_user_name')->nullable();
            $table->string('chatwoot_user_role')->nullable();

            // Session management
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamp('last_authenticated_at')->nullable();
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Indexes
            $table->unique('user_id');
            $table->index('chatwoot_email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chatwoot_auth');
    }
};

