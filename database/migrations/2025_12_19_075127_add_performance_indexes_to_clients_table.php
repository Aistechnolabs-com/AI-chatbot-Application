<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Add performance indexes to clients table
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            // Composite indexes for common query patterns
            $table->index(['status', 'created_at'], 'idx_clients_status_created');
            $table->index(['client_type', 'status'], 'idx_clients_type_status');
            $table->index(['contact_type', 'status'], 'idx_clients_contact_status');
            $table->index(['is_ai_active', 'status'], 'idx_clients_ai_status');
            $table->index(['ai_followup', 'status'], 'idx_clients_followup_status');
            $table->index(['company_id', 'status'], 'idx_clients_company_status');
            $table->index(['is_onboarded', 'status'], 'idx_clients_onboarded_status');

            // Index for ordering and filtering
            $table->index(['chatwoot_updated_at', 'updated_at'], 'idx_clients_updated_times');

            // Index for lead_id pattern matching (used in sync operations)
            $table->index(['company_id', 'lead_id'], 'idx_clients_company_lead');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropIndex('idx_clients_status_created');
            $table->dropIndex('idx_clients_type_status');
            $table->dropIndex('idx_clients_contact_status');
            $table->dropIndex('idx_clients_ai_status');
            $table->dropIndex('idx_clients_followup_status');
            $table->dropIndex('idx_clients_company_status');
            $table->dropIndex('idx_clients_onboarded_status');
            $table->dropIndex('idx_clients_updated_times');
            $table->dropIndex('idx_clients_company_lead');
        });
    }
};
