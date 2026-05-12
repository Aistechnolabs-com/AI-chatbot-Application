<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CrmContactLeadStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $statuses = [
            ['label' => 'New', 'internal_name' => 'new', 'sort_order' => 1],
            ['label' => 'Open', 'internal_name' => 'open', 'sort_order' => 2],
            ['label' => 'In Progress', 'internal_name' => 'in_progress', 'sort_order' => 3],
            ['label' => 'Open Deal', 'internal_name' => 'open_deal', 'sort_order' => 4],
            ['label' => 'Unqualified', 'internal_name' => 'unqualified', 'sort_order' => 5],
        ];

        // Add global statuses (company_id and department_id are null)
        foreach ($statuses as $status) {
            DB::table('crm_contact_lead_status_options')->updateOrInsert(
                [
                    'company_id' => null,
                    'department_id' => null,
                    'internal_name' => $status['internal_name'],
                ],
                [
                    'label' => $status['label'],
                    'sort_order' => $status['sort_order'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}

