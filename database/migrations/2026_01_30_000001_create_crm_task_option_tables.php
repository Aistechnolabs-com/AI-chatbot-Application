<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createOptionTable('crm_task_status_options');
        $this->createOptionTable('crm_task_priority_options');
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_task_priority_options');
        Schema::dropIfExists('crm_task_status_options');
    }

    private function createOptionTable(string $tableName): void
    {
        Schema::create($tableName, function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->cascadeOnDelete();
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

