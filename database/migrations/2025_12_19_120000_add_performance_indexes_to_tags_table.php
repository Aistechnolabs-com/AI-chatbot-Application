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
        Schema::table('tags', function (Blueprint $table) {
            // Add composite index for common query patterns
            $table->index(['is_active', 'created_at'], 'tags_active_created_idx');

            // Add index for soft deletes with active status
            $table->index(['deleted_at', 'is_active'], 'tags_deleted_active_idx');

            // Add index for full-text search optimization (if using MySQL)
            // $table->fullText(['name', 'description'], 'tags_fulltext_idx');
        });

        Schema::table('conversation_tag', function (Blueprint $table) {
            // Add composite indexes for common queries
            $table->index(['tag_id', 'created_at'], 'conv_tag_tag_created_idx');
            $table->index(['conversation_id', 'created_at'], 'conv_tag_conv_created_idx');
            $table->index(['assigned_by', 'created_at'], 'conv_tag_assigned_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tags', function (Blueprint $table) {
            $table->dropIndex('tags_active_created_idx');
            $table->dropIndex('tags_deleted_active_idx');
            // $table->dropIndex('tags_fulltext_idx');
        });

        Schema::table('conversation_tag', function (Blueprint $table) {
            $table->dropIndex('conv_tag_tag_created_idx');
            $table->dropIndex('conv_tag_conv_created_idx');
            $table->dropIndex('conv_tag_assigned_created_idx');
        });
    }
};

