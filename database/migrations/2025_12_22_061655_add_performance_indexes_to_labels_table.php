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
        Schema::table('labels', function (Blueprint $table) {
            // Composite index for accessibleByUser scope optimization
            // Covers: WHERE (is_global = true OR created_by = user_id)
            // This helps MySQL optimize the OR condition
            $table->index(['is_global', 'created_by', 'is_active'], 'labels_accessible_user_idx');

            // Index for usage_count ordering (popular scope)
            $table->index('usage_count', 'labels_usage_count_idx');

            // Composite index for search optimization (name + description)
            // Note: Full-text search would be better but requires InnoDB with MySQL 5.6+
            $table->index(['name', 'is_active'], 'labels_name_active_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('labels', function (Blueprint $table) {
            $table->dropIndex('labels_accessible_user_idx');
            $table->dropIndex('labels_usage_count_idx');
            $table->dropIndex('labels_name_active_idx');
        });
    }
};
