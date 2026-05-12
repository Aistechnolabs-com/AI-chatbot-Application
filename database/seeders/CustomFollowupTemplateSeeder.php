<?php

namespace Database\Seeders;

use App\Models\CustomFollowupTemplate;
use Illuminate\Database\Seeder;

class CustomFollowupTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $templates = [
            [
                'short_code' => 'followup_1',
                'title' => 'First Follow-up',
                        'content' => 'Hi! Just checking in to see if you need any assistance with your inquiry. We\'re here to help! 😊',
                'order' => 1,
                'description' => 'Initial follow-up message sent to non-WhatsApp channels',
            ],
            [
                'short_code' => 'followup_2',
                'title' => 'Second Follow-up',
                'content' => 'Hello again! We\'re still here to help if you have any questions. Please don\'t hesitate to reach out.',
                'order' => 2,
                'description' => 'Second follow-up message for continued engagement',
            ],
            [
                'short_code' => 'followup_3',
                'title' => 'Third Follow-up',
                'content' => 'Hi there! We noticed you might need some help. Feel free to reach out anytime - we\'re here for you!',
                'order' => 3,
                'description' => 'Third follow-up with encouraging tone',
            ],
            [
                'short_code' => 'followup_4',
                'title' => 'Fourth Follow-up',
                'content' => 'Good day! We\'re still available to assist you with any questions. Your satisfaction is our priority.',
                'order' => 4,
                'description' => 'Fourth follow-up emphasizing customer satisfaction',
            ],
            [
                'short_code' => 'followup_5',
                'title' => 'Fifth Follow-up',
                'content' => 'Hello! We wanted to follow up on your previous inquiry. Is there anything we can help you with?',
                'order' => 5,
                'description' => 'Fifth follow-up with direct question',
            ],
            [
                'short_code' => 'followup_6',
                'title' => 'Sixth Follow-up',
                'content' => 'Hi! We\'re here if you need any further assistance. We value your business and want to ensure you\'re satisfied.',
                'order' => 6,
                'description' => 'Sixth follow-up showing business value',
            ],
            [
                'short_code' => 'followup_7',
                'title' => 'Seventh Follow-up',
                'content' => 'Hello! Just a friendly reminder that we\'re available to help. We appreciate your interest in our services.',
                'order' => 7,
                'description' => 'Seventh follow-up with appreciation message',
            ],
            [
                'short_code' => 'followup_8',
                'title' => 'Final Follow-up',
                'content' => 'Hi! This is our final follow-up. Please reach out if you need assistance in the future. Thank you for your time! 🙏',
                'order' => 8,
                'description' => 'Final follow-up message in the sequence',
            ],
        ];

        foreach ($templates as $template) {
            CustomFollowupTemplate::updateOrCreate(
                ['short_code' => $template['short_code']],
                $template
            );
        }

        $this->command->info('Custom follow-up templates seeded successfully!');
    }
}  