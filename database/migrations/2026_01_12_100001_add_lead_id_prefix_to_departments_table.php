<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds lead_id_prefix field to departments for dynamic lead ID generation
     */
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->string('lead_id_prefix', 10)->nullable()->unique()->after('department_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn('lead_id_prefix');
        });
    }
};

