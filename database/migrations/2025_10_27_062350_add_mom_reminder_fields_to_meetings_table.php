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
        Schema::table('meetings', function (Blueprint $table) {
            $table->timestamp('mom_first_reminder_sent_at')->nullable()->after('minutes_of_meeting');
            $table->timestamp('mom_admin_notification_sent_at')->nullable()->after('mom_first_reminder_sent_at');
            $table->timestamp('mom_escalation_sent_at')->nullable()->after('mom_admin_notification_sent_at');
            $table->boolean('mom_completed')->default(false)->after('mom_escalation_sent_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->dropColumn([
                'mom_first_reminder_sent_at',
                'mom_admin_notification_sent_at',
                'mom_escalation_sent_at',
                'mom_completed'
            ]);
        });
    }
};
