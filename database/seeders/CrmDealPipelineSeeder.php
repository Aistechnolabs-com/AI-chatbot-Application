<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CrmDealPipelineSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();
        $pipelineData = [
            'label' => 'Sales Pipeline',
            'internal_name' => 'sales_pipeline',
            'sort_order' => 1,
            'is_active' => true,
        ];

        $stages = [
            ['label' => 'Appointment Scheduled', 'internal_name' => 'appointment_scheduled', 'probability' => 20],
            ['label' => 'Qualified to Buy', 'internal_name' => 'qualified_to_buy', 'probability' => 40],
            ['label' => 'Presentation Scheduled', 'internal_name' => 'presentation_scheduled', 'probability' => 60],
            ['label' => 'Decision Maker Bought-In', 'internal_name' => 'decision_maker_bought_in', 'probability' => 80],
            ['label' => 'Contract Sent', 'internal_name' => 'contract_sent', 'probability' => 90],
            ['label' => 'Closed Won', 'internal_name' => 'closed_won', 'probability' => 100, 'is_won' => true],
            ['label' => 'Closed Lost', 'internal_name' => 'closed_lost', 'probability' => 0, 'is_lost' => true],
        ];

        DB::table('crm_deal_pipelines')->updateOrInsert(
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

        $pipelineId = DB::table('crm_deal_pipelines')
            ->whereNull('company_id')
            ->whereNull('department_id')
            ->where('internal_name', $pipelineData['internal_name'])
            ->value('id');

        foreach ($stages as $stage) {
            DB::table('crm_deal_stages')->updateOrInsert(
                [
                    'company_id' => null,
                    'department_id' => null,
                    'pipeline_id' => $pipelineId,
                    'internal_name' => $stage['internal_name'],
                ],
                [
                    'label' => $stage['label'],
                    'probability' => $stage['probability'],
                    'is_won' => $stage['is_won'] ?? false,
                    'is_lost' => $stage['is_lost'] ?? false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}

