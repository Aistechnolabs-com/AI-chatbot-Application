<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\General;
use Illuminate\Support\Facades\DB;

class GeneralSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Seeds the general table with default global AI settings.
     * This is a singleton table - only one row should exist.
     */
    public function run(): void
    {
        // Check if record already exists
        if (General::count() > 0) {
            $this->command->info('General table already seeded. Skipping...');
            return;
        }

        // Create the default general settings
        General::create([
            'global_ai_enabled' => false, // Default: AI disabled globally
            'updated_by' => null, // No user has updated it yet
        ]);

        $this->command->info('General table seeded successfully with default settings (Global AI: OFF)');
    }
}
