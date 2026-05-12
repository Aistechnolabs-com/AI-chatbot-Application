<?php

namespace Database\Seeders;

use App\Models\FollowUpTime;
use Illuminate\Database\Seeder;

class FollowUpTimeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $followUpTimes = [
            [
                'title' => 'First Follow-up',
                'key' => 'followup1',
                'hours' => 0,
                'minutes' => 10,
                'order' => 1,
                'description' => 'Initial follow-up after 10 minutes of client message',
            ],
            [
                'title' => 'Second Follow-up',
                'key' => 'followup2',
                'hours' => 0,
                'minutes' => 30,
                'order' => 2,
                'description' => 'Second follow-up after 30 minutes if no response',
            ],
            [
                'title' => 'Third Follow-up',
                'key' => 'followup3',
                'hours' => 1,
                'minutes' => 0,
                'order' => 3,
                'description' => 'Third follow-up after 1 hour if no response',
            ],
            [
                'title' => 'Fourth Follow-up',
                'key' => 'followup4',
                'hours' => 6,
                'minutes' => 0,
                'order' => 4,
                'description' => 'Fourth follow-up after 6 hours if no response',
            ],
            [
                'title' => 'Fifth Follow-up',
                'key' => 'followup5',
                'hours' => 12,
                'minutes' => 0,
                'order' => 5,
                'description' => 'Fifth follow-up after 12 hours if no response',
            ],
            [
                'title' => 'Sixth Follow-up',
                'key' => 'followup6',
                'hours' => 23,
                'minutes' => 0,
                'order' => 6,
                'description' => 'Sixth follow-up after 23 hours if no response',
            ],
            [
                'title' => '24 Hours Follow-up',
                'key' => 'followup7',
                'hours' => 24,
                'minutes' => 0,
                'order' => 7,
                'description' => 'Follow-up after 24 hours if no response',
            ],
            [
                'title' => '48 Hours Follow-up',
                'key' => 'followup8',
                'hours' => 48,
                'minutes' => 0,
                'order' => 8,
                'description' => 'Follow-up after 48 hours if no response',
            ],
            [
                'title' => '72 Hours Follow-up',
                'key' => 'followup9',
                'hours' => 72,
                'minutes' => 0,
                'order' => 9,
                'description' => 'Follow-up after 72 hours if no response',
            ],
        ];

        foreach ($followUpTimes as $followUpTime) {
            FollowUpTime::updateOrCreate(
                ['key' => $followUpTime['key']],
                $followUpTime
            );
        }

        $this->command->info('Follow-up times seeded successfully!');
    }
}
