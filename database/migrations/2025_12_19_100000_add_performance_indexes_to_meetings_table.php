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
            // Add indexes for frequently queried columns
            // These indexes improve query performance for filtering and searching

            // Index for filtering by type
            $table->index('type', 'meetings_type_index');

            // Composite index for status and start_time (common filter combination)
            $table->index(['status', 'start_time'], 'meetings_status_start_time_index');

            // Index for end_time (used in MOM reminder system)
            $table->index('end_time', 'meetings_end_time_index');

            // Index for mom_completed (used in MOM reminder queries)
            $table->index('mom_completed', 'meetings_mom_completed_index');

            // Composite index for MOM escalation queries
            $table->index(['mom_completed', 'mom_escalation_sent_at'], 'meetings_mom_status_index');

            // Index for calendly_event_uri (used for Calendly integration lookups)
            $table->index('calendly_event_uri', 'meetings_calendly_uri_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            // Drop indexes in reverse order
            $table->dropIndex('meetings_calendly_uri_index');
            $table->dropIndex('meetings_mom_status_index');
            $table->dropIndex('meetings_mom_completed_index');
            $table->dropIndex('meetings_end_time_index');
            $table->dropIndex('meetings_status_start_time_index');
            $table->dropIndex('meetings_type_index');
        });
    }
};

