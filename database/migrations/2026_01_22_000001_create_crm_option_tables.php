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
        $this->createOptionTable('crm_contact_lead_status_options');
        $this->createOptionTable('crm_contact_region_options');
        $this->createOptionTable('crm_contact_industry_options');
        $this->createOptionTable('crm_contact_source_options');
        $this->createOptionTable('crm_contact_followup_options');
        $this->createOptionTable('crm_contact_activity_options');
        $this->createOptionTable('crm_company_industry_options');
        $this->createOptionTable('crm_company_type_options');
        $this->createOptionTable('crm_deal_type_options');
        $this->createOptionTable('crm_deal_priority_options');
        $this->createOptionTable('crm_ticket_source_options');
        $this->createOptionTable('crm_ticket_priority_options');
        $this->createOptionTable('crm_ticket_status_options');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm_ticket_status_options');
        Schema::dropIfExists('crm_ticket_priority_options');
        Schema::dropIfExists('crm_ticket_source_options');
        Schema::dropIfExists('crm_deal_priority_options');
        Schema::dropIfExists('crm_deal_type_options');
        Schema::dropIfExists('crm_company_type_options');
        Schema::dropIfExists('crm_company_industry_options');
        Schema::dropIfExists('crm_contact_activity_options');
        Schema::dropIfExists('crm_contact_followup_options');
        Schema::dropIfExists('crm_contact_source_options');
        Schema::dropIfExists('crm_contact_industry_options');
        Schema::dropIfExists('crm_contact_region_options');
        Schema::dropIfExists('crm_contact_lead_status_options');
    }

    private function createOptionTable(string $tableName): void
    {
        Schema::create($tableName, function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->string('label');
            $table->string('internal_name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'department_id']);
            $table->unique(['company_id', 'department_id', 'internal_name'], "{$table->getTable()}_internal_unique");
        });
    }
};

