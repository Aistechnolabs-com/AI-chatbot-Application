<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Alter the enum type to include 'calendly'
        DB::statement("ALTER TABLE meetings MODIFY COLUMN type ENUM('call', 'video_call', 'in_person', 'demo', 'presentation', 'calendly') NOT NULL DEFAULT 'call'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove 'calendly' from enum type
        DB::statement("ALTER TABLE meetings MODIFY COLUMN type ENUM('call', 'video_call', 'in_person', 'demo', 'presentation') NOT NULL DEFAULT 'call'");
    }
};
