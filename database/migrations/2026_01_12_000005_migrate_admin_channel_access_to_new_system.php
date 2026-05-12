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
     * Migrate existing data from admin_channel_access to new system:
     * 1. For each admin's channel access, determine the department (from channel)
     * 2. Create user_companies entries based on department's company
     * 3. Create user_departments entries
     * 4. Create department_channels entries (channel to department)
     * 5. Create user_channels entries (preserving explicit access)
     */
    public function up(): void
    {
        Log::info('Starting migration from admin_channel_access to new department-based system');

        // Get all existing admin channel access records
        $adminChannelAccess = DB::table('admin_channel_access')->get();

        foreach ($adminChannelAccess as $access) {
            try {
                // Get the channel with its department and company
                $channel = DB::table('channels')
                    ->where('id', $access->channel_id)
                    ->first();

                if (!$channel) {
                    Log::warning('Channel not found during migration', ['channel_id' => $access->channel_id]);
                    continue;
                }

                // Get the user (admin)
                $user = DB::table('users')
                    ->where('id', $access->admin_id)
                    ->first();

                if (!$user) {
                    Log::warning('User not found during migration', ['user_id' => $access->admin_id]);
                    continue;
                }

                // If channel has a department, use it; otherwise we need to handle orphan channels
                if ($channel->department_id) {
                    $department = DB::table('departments')
                        ->where('id', $channel->department_id)
                        ->first();

                    if ($department) {
                        // 1. Create user_companies entry
                        DB::table('user_companies')->insertOrIgnore([
                            'user_id' => $access->admin_id,
                            'company_id' => $department->company_id,
                            'assigned_by' => $access->granted_by,
                            'assigned_at' => $access->granted_at,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        // 2. Create user_departments entry
                        DB::table('user_departments')->insertOrIgnore([
                            'user_id' => $access->admin_id,
                            'department_id' => $department->id,
                            'assigned_by' => $access->granted_by,
                            'assigned_at' => $access->granted_at,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        // 3. Create department_channels entry
                        DB::table('department_channels')->insertOrIgnore([
                            'department_id' => $department->id,
                            'channel_id' => $channel->id,
                            'assigned_by' => $access->granted_by,
                            'assigned_at' => $access->granted_at,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                } elseif ($channel->company_id) {
                    // Channel has company but no department - create user_companies entry
                    DB::table('user_companies')->insertOrIgnore([
                        'user_id' => $access->admin_id,
                        'company_id' => $channel->company_id,
                        'assigned_by' => $access->granted_by,
                        'assigned_at' => $access->granted_at,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // 4. Create user_channels entry (explicit channel access for this admin)
                DB::table('user_channels')->insertOrIgnore([
                    'user_id' => $access->admin_id,
                    'channel_id' => $access->channel_id,
                    'granted_by' => $access->granted_by,
                    'granted_at' => $access->granted_at,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // 5. Also migrate agents under this admin
                $agents = DB::table('users')
                    ->where('admin_id', $access->admin_id)
                    ->get();

                foreach ($agents as $agent) {
                    // Give agents the same company/department access as their admin
                    if ($channel->department_id) {
                        $department = DB::table('departments')
                            ->where('id', $channel->department_id)
                            ->first();

                        if ($department) {
                            DB::table('user_companies')->insertOrIgnore([
                                'user_id' => $agent->id,
                                'company_id' => $department->company_id,
                                'assigned_by' => $access->admin_id,
                                'assigned_at' => now(),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);

                            DB::table('user_departments')->insertOrIgnore([
                                'user_id' => $agent->id,
                                'department_id' => $department->id,
                                'assigned_by' => $access->admin_id,
                                'assigned_at' => now(),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }

                    // Give agents the same channel access as their admin (inherited)
                    DB::table('user_channels')->insertOrIgnore([
                        'user_id' => $agent->id,
                        'channel_id' => $access->channel_id,
                        'granted_by' => $access->admin_id,
                        'granted_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                Log::info('Migrated admin channel access', [
                    'admin_id' => $access->admin_id,
                    'channel_id' => $access->channel_id,
                ]);

            } catch (\Exception $e) {
                Log::error('Error migrating admin channel access', [
                    'admin_id' => $access->admin_id,
                    'channel_id' => $access->channel_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Completed migration from admin_channel_access to new system');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Clear the new tables (will be repopulated from admin_channel_access if needed)
        DB::table('user_channels')->truncate();
        DB::table('department_channels')->truncate();
        DB::table('user_departments')->truncate();
        DB::table('user_companies')->truncate();

        Log::info('Rolled back migration - cleared new pivot tables');
    }
};

