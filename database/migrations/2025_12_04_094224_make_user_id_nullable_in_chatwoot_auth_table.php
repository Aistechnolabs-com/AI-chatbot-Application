<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This migration makes user_id nullable to support system-level authentication.
     * System-level auth (user_id = null) uses credentials from chatwoot_configurations table.
     */
    public function up(): void
    {
        Schema::table('chatwoot_auth', function (Blueprint $table) {
            // Drop the foreign key constraint first
            $table->dropForeign(['user_id']);
        });

        Schema::table('chatwoot_auth', function (Blueprint $table) {
            // Drop the unique constraint on user_id
            $table->dropUnique(['user_id']);
        });

        Schema::table('chatwoot_auth', function (Blueprint $table) {
            // Make user_id nullable
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });

        Schema::table('chatwoot_auth', function (Blueprint $table) {
            // Add back foreign key with nullable
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            
            // Add index on user_id
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chatwoot_auth', function (Blueprint $table) {
            // Drop the index
            $table->dropIndex(['user_id']);
            
            // Drop foreign key
            $table->dropForeign(['user_id']);
            
            // Make user_id not nullable again
            $table->foreignId('user_id')->nullable(false)->change()->constrained()->onDelete('cascade');
            
            // Add back unique constraint
            $table->unique('user_id');
        });
    }
};
