<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'crm_contact_lead_status_options',
            'crm_contact_region_options',
            'crm_contact_industry_options',
            'crm_contact_source_options',
            'crm_contact_followup_options',
            'crm_contact_activity_options',
            'crm_company_industry_options',
            'crm_company_type_options',
            'crm_deal_type_options',
            'crm_deal_priority_options',
            'crm_ticket_source_options',
            'crm_ticket_priority_options',
            'crm_ticket_status_options',
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable()->change();
                $table->unsignedBigInteger('department_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        $tables = [
            'crm_contact_lead_status_options',
            'crm_contact_region_options',
            'crm_contact_industry_options',
            'crm_contact_source_options',
            'crm_contact_followup_options',
            'crm_contact_activity_options',
            'crm_company_industry_options',
            'crm_company_type_options',
            'crm_deal_type_options',
            'crm_deal_priority_options',
            'crm_ticket_source_options',
            'crm_ticket_priority_options',
            'crm_ticket_status_options',
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable(false)->change();
                $table->unsignedBigInteger('department_id')->nullable(false)->change();
            });
        }
    }
};

