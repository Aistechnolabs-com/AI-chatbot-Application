<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\BusinessHours;

class BusinessHoursSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
                // Clear existing data
        BusinessHours::truncate();

        // Standard weekday business hours (Monday to Friday, 9 AM to 6 PM)
        BusinessHours::create([
            'days_of_week' => [1,         2, 3, 4, 5], // Monday to Friday
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'is_active' => true,
            'label' => 'Standard Business Hours',
            'notes' => 'Default weekday business hours for follow-up system',
        ]);

        // Weekend hours (Saturday and Sunday, 10 AM to 2 PM)
        BusinessHours::create([
            'days_of_week' => [0, 6], // Sunday and Saturday
            'start_time' => '10:00:00',
            'end_time' => '14:00:00',
            'is_active' => true,
            'label' => 'Weekend Hours',
            'notes' => 'Limited weekend support hours',
        ]);

        // Extended hours example (All days, 8 AM to 8 PM)
        BusinessHours::create([
            'days_of_week' => [0, 1, 2, 3, 4, 5, 6], // All days
            'start_time' => '08:00:00',
            'end_time' => '20:00:00',
            'is_active' => false, // Disabled by default
            'label' => 'Extended Hours',
            'notes' => 'Extended support hours for all channels',
        ]);
    }
}
