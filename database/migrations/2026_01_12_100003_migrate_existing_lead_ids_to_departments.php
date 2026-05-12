<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * This migration:
     * 1. Sets up lead_id_prefix for existing departments based on company ID
     * 2. Sets primary_department_id for existing channels
     *
     * Note: Existing lead IDs (CR0001, ST0001, IN0001) will continue to work
     * as they use the same prefix logic, just now department-based.
     */
    public function up(): void
    {
        // Map old company-based prefixes to departments
        // Company 1 -> CR, Company 2 -> ST, Company 3 -> IN
        $companyPrefixMap = [
            1 => 'CR',
            2 => 'ST',
            3 => 'IN',
        ];

        // Step 1: Assign lead_id_prefix to departments based on their company
        // Only assign to the first/primary department of each company to avoid duplicates
        foreach ($companyPrefixMap as $companyId => $prefix) {
            // Check if any department already has this prefix
            $existingPrefixDept = DB::table('departments')
                ->where('lead_id_prefix', $prefix)
                ->first();

            if (!$existingPrefixDept) {
                // Get the first active department for this company
                $department = DB::table('departments')
                    ->where('company_id', $companyId)
                    ->where('is_active', true)
                    ->whereNull('deleted_at')
                    ->orderBy('id')
                    ->first();

                if ($department) {
                    DB::table('departments')
                        ->where('id', $department->id)
                        ->update(['lead_id_prefix' => $prefix]);

                    Log::info("Assigned lead_id_prefix '{$prefix}' to department ID {$department->id} (Company ID: {$companyId})");
                }
            } else {
                Log::info("Prefix '{$prefix}' already exists on department ID {$existingPrefixDept->id}");
            }
        }

        // Step 2: Set primary_department_id for channels that have a company_id
        // Use the department that has the lead_id_prefix for that company
        $channels = DB::table('channels')
            ->whereNotNull('company_id')
            ->whereNull('primary_department_id')
            ->get();

        foreach ($channels as $channel) {
            // Find a department with lead_id_prefix for this company
            $department = DB::table('departments')
                ->where('company_id', $channel->company_id)
                ->whereNotNull('lead_id_prefix')
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->first();

            if ($department) {
                DB::table('channels')
                    ->where('id', $channel->id)
                    ->update(['primary_department_id' => $department->id]);

                Log::info("Set primary_department_id {$department->id} for channel ID {$channel->id}");
            } else {
                // If no department has a prefix, try to find the first department for the company
                $fallbackDept = DB::table('departments')
                    ->where('company_id', $channel->company_id)
                    ->where('is_active', true)
                    ->whereNull('deleted_at')
                    ->orderBy('id')
                    ->first();

                if ($fallbackDept) {
                    DB::table('channels')
                        ->where('id', $channel->id)
                        ->update(['primary_department_id' => $fallbackDept->id]);

                    Log::info("Set primary_department_id {$fallbackDept->id} (fallback) for channel ID {$channel->id}");
                }
            }
        }

        // Step 3: Update existing clients to have department_id based on their lead_id prefix
        foreach ($companyPrefixMap as $companyId => $prefix) {
            // Get the department that now has this prefix
            $department = DB::table('departments')
                ->where('lead_id_prefix', $prefix)
                ->first();

            if ($department) {
                // Update clients that have this prefix in their lead_id but no department_id
                $affected = DB::table('clients')
                    ->where('company_id', $companyId)
                    ->where('lead_id', 'like', $prefix . '%')
                    ->whereNull('department_id')
                    ->update(['department_id' => $department->id]);

                if ($affected > 0) {
                    Log::info("Updated {$affected} clients with prefix '{$prefix}' to department ID {$department->id}");
                }
            }
        }

        Log::info('Lead ID prefix migration completed successfully');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Clear lead_id_prefix from departments
        DB::table('departments')->update(['lead_id_prefix' => null]);

        // Clear primary_department_id from channels
        DB::table('channels')->update(['primary_department_id' => null]);

        // Note: We don't clear department_id from clients as it might have been set manually
        Log::info('Lead ID prefix migration rolled back');
    }
};

