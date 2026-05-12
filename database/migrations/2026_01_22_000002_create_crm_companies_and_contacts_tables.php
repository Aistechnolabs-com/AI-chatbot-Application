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
        Schema::create('crm_companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('industry_option_id')->nullable()->constrained('crm_company_industry_options')->nullOnDelete();
            $table->foreignId('type_option_id')->nullable()->constrained('crm_company_type_options')->nullOnDelete();
            $table->string('name');
            $table->string('domain')->nullable();
            $table->string('city')->nullable();
            $table->string('state_region')->nullable();
            $table->string('postal_code')->nullable();
            $table->unsignedInteger('employees_count')->nullable();
            $table->decimal('annual_revenue', 15, 2)->nullable();
            $table->string('timezone')->nullable();
            $table->text('description')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['department_id', 'name']);
            $table->index(['department_id', 'domain']);
        });

        Schema::create('crm_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('lead_status_option_id')->nullable()->constrained('crm_contact_lead_status_options')->nullOnDelete();
            $table->foreignId('region_option_id')->nullable()->constrained('crm_contact_region_options')->nullOnDelete();
            $table->foreignId('industry_option_id')->nullable()->constrained('crm_contact_industry_options')->nullOnDelete();
            $table->foreignId('source_option_id')->nullable()->constrained('crm_contact_source_options')->nullOnDelete();
            $table->foreignId('followup_option_id')->nullable()->constrained('crm_contact_followup_options')->nullOnDelete();
            $table->foreignId('activity_option_id')->nullable()->constrained('crm_contact_activity_options')->nullOnDelete();
            $table->foreignId('crm_company_id')->nullable()->constrained('crm_companies')->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('email')->nullable();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('job_title')->nullable();
            $table->string('form_url')->nullable();
            $table->string('country_region')->nullable();
            $table->string('skype')->nullable();
            $table->string('mobile_phone')->nullable();
            $table->text('message')->nullable();
            $table->date('meeting_schedule_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['department_id', 'email']);
            $table->index(['department_id', 'owner_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm_contacts');
        Schema::dropIfExists('crm_companies');
    }
};

