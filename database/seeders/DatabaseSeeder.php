<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // RolePermissionSeeder::class,
            // UserSeeder::class,  // Add UserSeeder after RolePermissionSeeder
            // CountrySeeder::class,
            // SourceSeeder::class,
            // ConversationSeeder::class,
            // BusinessHoursSeeder::class,
            // FollowUpTimeSeeder::class,
            // FollowUpPermissionsSeeder::class,
            // CustomFollowupTemplateSeeder::class,
            // CountryCodeSeeder::class,
            CrmContactLeadStatusSeeder::class,
            CrmDealPipelineSeeder::class,
            CrmTicketPipelineSeeder::class,
            CrmHubspotPermissionsSeeder::class,
            CrmHubspotOptionsPermissionSeeder::class,
        ]);

    }
}
