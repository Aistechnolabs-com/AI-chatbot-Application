<?php

namespace Database\Seeders;

use App\Models\Source;
use Illuminate\Database\Seeder;

class SourceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sources = [
            [
                'name' => 'Website',
                'type' => 'website',
                'platform' => null,
                'description' => 'Lead came from company website',
                'is_active' => true,
            ],
            [
                'name' => 'WhatsApp',
                'type' => 'social_media',
                'platform' => 'whatsapp',
                'description' => 'Lead came from WhatsApp',
                'is_active' => true,
            ],
            [
                'name' => 'Instagram',
                'type' => 'social_media',
                'platform' => 'instagram',
                'description' => 'Lead came from Instagram',
                'is_active' => true,
            ],
            [
                'name' => 'Facebook',
                'type' => 'social_media',
                'platform' => 'facebook',
                'description' => 'Lead came from Facebook',
                'is_active' => true,
            ],
            [
                'name' => 'LinkedIn',
                'type' => 'social_media',
                'platform' => 'linkedin',
                'description' => 'Lead came from LinkedIn',
                'is_active' => true,
            ],
            [
                'name' => 'Twitter',
                'type' => 'social_media',
                'platform' => 'twitter',
                'description' => 'Lead came from Twitter',
                'is_active' => true,
            ],
            [
                'name' => 'YouTube',
                'type' => 'social_media',
                'platform' => 'youtube',
                'description' => 'Lead came from YouTube',
                'is_active' => true,
            ],
            [
                'name' => 'Google Search',
                'type' => 'website',
                'platform' => 'google',
                'description' => 'Lead came from Google search results',
                'is_active' => true,
            ],
            [
                'name' => 'Bing Search',
                'type' => 'website',
                'platform' => 'bing',
                'description' => 'Lead came from Bing search results',
                'is_active' => true,
            ],
            [
                'name' => 'Referral',
                'type' => 'referral',
                'platform' => null,
                'description' => 'Lead came from customer referral',
                'is_active' => true,
            ],
            [
                'name' => 'Cold Call',
                'type' => 'cold_call',
                'platform' => null,
                'description' => 'Lead came from cold calling',
                'is_active' => true,
            ],
            [
                'name' => 'Email Campaign',
                'type' => 'email',
                'platform' => null,
                'description' => 'Lead came from email marketing campaign',
                'is_active' => true,
            ],
            [
                'name' => 'Event/Conference',
                'type' => 'event',
                'platform' => null,
                'description' => 'Lead came from event or conference',
                'is_active' => true,
            ],
            [
                'name' => 'Advertisement',
                'type' => 'advertisement',
                'platform' => null,
                'description' => 'Lead came from paid advertisement',
                'is_active' => true,
            ],
            [
                'name' => 'Other',
                'type' => 'other',
                'platform' => null,
                'description' => 'Lead came from other source',
                'is_active' => true,
            ],
        ];

        foreach ($sources as $source) {
            Source::create($source);
        }
    }
}
