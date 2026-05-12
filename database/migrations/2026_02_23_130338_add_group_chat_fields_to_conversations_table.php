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
        Schema::table('conversations', function (Blueprint $table) {
            // Group chat identification
            $table->boolean('is_group_chat')->default(false)->after('channel_type')->comment('Whether this is a group chat conversation');
            $table->string('group_id')->nullable()->after('is_group_chat')->comment('Periskope group chat ID');
            $table->string('group_name')->nullable()->after('group_id')->comment('Group display name');
            $table->string('group_created_by')->nullable()->after('group_name')->comment('Group creator phone/ID');
            $table->timestamp('group_created_at')->nullable()->after('group_created_by')->comment('When the group was created');

            // Indexes for performance
            $table->index('is_group_chat');
            $table->index('group_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropIndex(['is_group_chat']);
            $table->dropIndex(['group_id']);

            $table->dropColumn([
                'is_group_chat',
                'group_id',
                'group_name',
                'group_created_by',
                'group_created_at',
            ]);
        });
    }
};
