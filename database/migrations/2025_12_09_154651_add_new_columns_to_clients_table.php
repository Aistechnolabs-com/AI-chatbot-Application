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
            $table->string('client_id')->nullable()->after('id');
            $table->string('lead_id')->nullable()->after('client_id');
            $table->foreignId('company_id')->nullable()->constrained('companies')->onDelete('set null')->after('lead_id');
            $table->boolean('is_onboarded')->default(false)->after('company_id');

            // Add indexes for better query performance
            $table->index('client_id');
            $table->index('lead_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropIndex(['client_id']);
            $table->dropIndex(['lead_id']);
            $table->dropColumn(['client_id', 'lead_id', 'company_id', 'is_onboarded']);
        });
    }
};
