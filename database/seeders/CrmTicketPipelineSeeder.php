<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CrmTicketPipelineSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $pipelineData = [
            'label' => 'Support Pipeline',
            'internal_name' => 'support_pipeline',
            'sort_order' => 1,
            'is_active' => true,
        ];

        $statuses = [
            ['label' => 'New', 'internal_name' => 'new', 'sort_order' => 1],
            ['label' => 'In Progress', 'internal_name' => 'in_progress', 'sort_order' => 2],
            ['label' => 'Waiting on Customer', 'internal_name' => 'waiting_on_customer', 'sort_order' => 3],
            ['label' => 'Closed', 'internal_name' => 'closed', 'sort_order' => 4],
        ];

        // Add global pipeline (company_id and department_id are null)
        DB::table('crm_ticket_pipelines')->updateOrInsert(
            [
                'company_id' => null,
                'department_id' => null,
                'internal_name' => $pipelineData['internal_name'],
            ],
            [
                'label' => $pipelineData['label'],
                'sort_order' => $pipelineData['sort_order'],
                'is_active' => $pipelineData['is_active'],
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
        foreach ($statuses as $status) {
            DB::table('crm_ticket_status_options')->updateOrInsert(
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

