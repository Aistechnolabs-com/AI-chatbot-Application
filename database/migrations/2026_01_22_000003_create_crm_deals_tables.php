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
        Schema::create('crm_deal_pipelines', function (Blueprint $table) {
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

            $table->unique(['company_id', 'department_id', 'internal_name'], 'crm_deal_pipelines_internal_unique');
        });

        Schema::create('crm_deal_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('pipeline_id')->constrained('crm_deal_pipelines')->cascadeOnDelete();
            $table->string('label');
            $table->string('internal_name');
            $table->boolean('is_won')->default(false);
            $table->boolean('is_lost')->default(false);
            $table->unsignedTinyInteger('probability')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['pipeline_id', 'probability']);
        });

        Schema::create('crm_deals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->foreignId('pipeline_id')->constrained('crm_deal_pipelines')->cascadeOnDelete();
            $table->foreignId('stage_id')->constrained('crm_deal_stages')->cascadeOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deal_type_option_id')->nullable()->constrained('crm_deal_type_options')->nullOnDelete();
            $table->foreignId('priority_option_id')->nullable()->constrained('crm_deal_priority_options')->nullOnDelete();
            $table->foreignId('primary_contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
            $table->foreignId('primary_company_id')->nullable()->constrained('crm_companies')->nullOnDelete();
            $table->string('name');
            $table->decimal('amount', 15, 2)->nullable();
            $table->date('close_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['department_id', 'owner_id']);
            $table->index(['pipeline_id', 'stage_id']);
        });

        Schema::create('crm_deal_line_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->constrained('crm_deals')->cascadeOnDelete();
            $table->string('label');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm_deal_line_items');
        Schema::dropIfExists('crm_deals');
        Schema::dropIfExists('crm_deal_stages');
        Schema::dropIfExists('crm_deal_pipelines');
    }
};

