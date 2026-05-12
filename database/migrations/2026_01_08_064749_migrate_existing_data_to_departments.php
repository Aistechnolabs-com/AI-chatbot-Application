<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Get all companies
        $companies = \App\Models\Company::all();

        foreach ($companies as $company) {
            // Create a default "General" department for each company
            $department = \App\Models\Department::create([
                'department_name' => 'General',
                'company_id' => $company->id,
                'description' => 'Default department created during migration',
                'is_active' => true,
                'created_by' => null, // System-created
            ]);

            // Assign all existing clients of this company to the default department
            \App\Models\Client::where('company_id', $company->id)
                ->whereNull('department_id')
                ->update(['department_id' => $department->id]);

            // Assign all existing channels of this company to the default department
            \App\Models\Channel::where('company_id', $company->id)
                ->whereNull('department_id')
                ->update(['department_id' => $department->id]);

            // Assign all existing meetings related to clients of this company to the default department
            $clientIds = \App\Models\Client::where('company_id', $company->id)->pluck('id');
            \App\Models\Meeting::whereIn('client_id', $clientIds)
                ->whereNull('department_id')
                ->update(['department_id' => $department->id]);
        }

        // Note: Tags and Labels remain nullable as they can be global or department-specific
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove the default "General" departments created during migration
        \App\Models\Department::where('department_name', 'General')
            ->where('description', 'Default department created during migration')
            ->delete();
    }
};
