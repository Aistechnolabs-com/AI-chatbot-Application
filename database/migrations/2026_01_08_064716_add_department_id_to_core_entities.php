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
        // Add department_id to clients table
        if (!Schema::hasColumn('clients', 'department_id')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->unsignedBigInteger('department_id')->nullable()->after('company_id');
                $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');
                $table->index('department_id');
            });
        }

        // Add department_id to meetings table
        if (!Schema::hasColumn('meetings', 'department_id')) {
            Schema::table('meetings', function (Blueprint $table) {
                $table->unsignedBigInteger('department_id')->nullable()->after('user_id');
                $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');
                $table->index('department_id');
            });
        }

        // Add department_id to channels table
        if (!Schema::hasColumn('channels', 'department_id')) {
            Schema::table('channels', function (Blueprint $table) {
                $table->unsignedBigInteger('department_id')->nullable()->after('company_id');
                $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');
                $table->index('department_id');
            });
        }

        // Add department_id to tags table
        if (!Schema::hasColumn('tags', 'department_id')) {
            Schema::table('tags', function (Blueprint $table) {
                $table->unsignedBigInteger('department_id')->nullable()->after('updated_by');
                $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');
                $table->index('department_id');
            });
        }

        // Add department_id to labels table
        if (!Schema::hasColumn('labels', 'department_id')) {
            Schema::table('labels', function (Blueprint $table) {
                $table->unsignedBigInteger('department_id')->nullable()->after('updated_by');
                $table->foreign('department_id')->references('id')->on('departments')->onDelete('set null');
                $table->index('department_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove department_id from clients table
        if (Schema::hasColumn('clients', 'department_id')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->dropForeign(['department_id']);
                $table->dropIndex(['department_id']);
                $table->dropColumn('department_id');
            });
        }

        // Remove department_id from meetings table
        if (Schema::hasColumn('meetings', 'department_id')) {
            Schema::table('meetings', function (Blueprint $table) {
                $table->dropForeign(['department_id']);
                $table->dropIndex(['department_id']);
                $table->dropColumn('department_id');
            });
        }

        // Remove department_id from channels table
        if (Schema::hasColumn('channels', 'department_id')) {
            Schema::table('channels', function (Blueprint $table) {
                $table->dropForeign(['department_id']);
                $table->dropIndex(['department_id']);
                $table->dropColumn('department_id');
            });
        }

        // Remove department_id from tags table
        if (Schema::hasColumn('tags', 'department_id')) {
            Schema::table('tags', function (Blueprint $table) {
                $table->dropForeign(['department_id']);
                $table->dropIndex(['department_id']);
                $table->dropColumn('department_id');
            });
        }

        // Remove department_id from labels table
        if (Schema::hasColumn('labels', 'department_id')) {
            Schema::table('labels', function (Blueprint $table) {
                $table->dropForeign(['department_id']);
                $table->dropIndex(['department_id']);
                $table->dropColumn('department_id');
            });
        }
    }
};
