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
            // Add actual_sender_user_id for audit tracking
            // This tracks who ACTUALLY sent the message (Admin/Super Admin)
            // while sender_user_id tracks who the message is ATTRIBUTED to (assigned agent)
            $table->unsignedBigInteger('actual_sender_user_id')->nullable()->after('sender_user_id')
                  ->comment('CRM user ID who actually sent the message (for audit)');
            
            // Add foreign key
            $table->foreign('actual_sender_user_id')->references('id')->on('users')->onDelete('set null');
            
            // Add index for performance
            $table->index('actual_sender_user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            // Drop foreign key and index first
            $table->dropForeign(['actual_sender_user_id']);
            $table->dropIndex(['actual_sender_user_id']);
            
            // Drop column
            $table->dropColumn('actual_sender_user_id');
        });
    }
};
