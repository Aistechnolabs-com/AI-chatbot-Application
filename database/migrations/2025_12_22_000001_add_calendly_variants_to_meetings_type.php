<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Extend the enum type to include separate Calendly variants
        DB::statement("
            ALTER TABLE meetings
            MODIFY COLUMN type ENUM(
                'call',
                'video_call',
                'in_person',
                'demo',
                'presentation',
                'calendly',
                'calendly_alliance',
                'calendly_ais'
            ) NOT NULL DEFAULT 'call'
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Roll back to the previous enum definition with single 'calendly'
        DB::statement("
            ALTER TABLE meetings
            MODIFY COLUMN type ENUM(
                'call',
                'video_call',
                'in_person',
                'demo',
                'presentation',
                'calendly'
            ) NOT NULL DEFAULT 'call'
        ");
    }
};
