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
            // Soft delete columns for message deletion tracking
            $table->timestamp('deleted_at')->nullable()->after('updated_at')->comment('When message was soft deleted');
            $table->unsignedBigInteger('deleted_by')->nullable()->after('deleted_at')->comment('User ID who deleted the message');
            
            // Index for efficient filtering of deleted messages
            $table->index('deleted_at', 'idx_deleted_at');
            $table->index(['conversation_id', 'deleted_at'], 'idx_conversation_deleted');
            
            // Foreign key for deleted_by
            $table->foreign('deleted_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            // Drop foreign key first
            $table->dropForeign(['deleted_by']);
            
            // Drop indexes
            $table->dropIndex('idx_deleted_at');
            $table->dropIndex('idx_conversation_deleted');
            
            // Drop columns
            $table->dropColumn(['deleted_at', 'deleted_by']);
        });
    }
};
