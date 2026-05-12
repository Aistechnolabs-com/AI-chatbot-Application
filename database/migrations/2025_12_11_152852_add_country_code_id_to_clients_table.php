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
        Schema::table('clients', function (Blueprint $table) {
            $table->foreignId('country_code_id')->nullable()->after('phone')->constrained('country_codes')->onDelete('set null');
            $table->index('country_code_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropForeign(['country_code_id']);
            $table->dropIndex(['country_code_id']);
            $table->dropColumn('country_code_id');
        });
    }
};
