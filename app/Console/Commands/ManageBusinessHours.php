<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\BusinessHours;

class ManageBusinessHours extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'business-hours:manage
                           {action : Action to perform (list, create, update, delete)}
                           {--inbox= : Inbox ID for channel-specific hours}
                           {--day= : Day of week (0=Sunday, 1=Monday, etc.)}
                           {--start= : Start time (HH:MM format)}
                           {--end= : End time (HH:MM format)}
                           {--timezone=Asia/Kolkata : Timezone}
                           {--label= : Label for the business hours}
                           {--id= : Business hours ID for update/delete operations}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manage business hours configuration for follow-up system';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $action = $this->argument('action');

        switch ($action) {
            case 'list':
                return $this->listBusinessHours();
            case 'create':
                return $this->createBusinessHours();
            case 'update':
                return $this->updateBusinessHours();
            case 'delete':
                return $this->deleteBusinessHours();
            default:
                $this->error("Invalid action: {$action}");
                $this->info('Valid actions: list, create, update, delete');
                return self::FAILURE;
        }
    }

    /**
     * List all business hours.
     */
    protected function listBusinessHours(): int
    {
        $businessHours = BusinessHours::active()
            ->orderBy('inbox_id')
            ->orderBy('day_of_week')
            ->get();

        if ($businessHours->isEmpty()) {
            $this->info('No business hours configured.');
            return self::SUCCESS;
        }

        $headers = ['ID', 'Inbox ID', 'Day', 'Start Time', 'End Time', 'Timezone', 'Label', 'Active'];
        $rows = [];

        foreach ($businessHours as $hours) {
            $rows[] = [
                $hours->id,
                $hours->inbox_id ?? 'Global',
                $hours->day_name,
                $hours->formatted_start_time,
                $hours->formatted_end_time,
                $hours->timezone,
                $hours->label ?? '-',
                $hours->is_active ? 'Yes' : 'No',
            ];
        }

        $this->table($headers, $rows);

        return self::SUCCESS;
    }

    /**
     * Create new business hours.
     */
    protected function createBusinessHours(): int
    {
        // Validate required options
        if (!$this->option('day') && $this->option('day') !== '0') {
            $this->error('Day of week is required (--day=0 for Sunday, --day=1 for Monday, etc.)');
            return self::FAILURE;
        }

        if (!$this->option('start')) {
            $this->error('Start time is required (--start=09:00)');
            return self::FAILURE;
        }

        if (!$this->option('end')) {
            $this->error('End time is required (--end=18:00)');
            return self::FAILURE;
        }

        $dayOfWeek = (int) $this->option('day');
        $inboxId = $this->option('inbox') ? (int) $this->option('inbox') : null;
        $startTime = $this->option('start') . ':00';
        $endTime = $this->option('end') . ':00';
        $timezone = $this->option('timezone');
        $label = $this->option('label');

        // Validate day of week
        if ($dayOfWeek < 0 || $dayOfWeek > 6) {
            $this->error('Day of week must be between 0 (Sunday) and 6 (Saturday)');
            return self::FAILURE;
        }

        // Validate time format
        if (!$this->isValidTimeFormat($startTime) || !$this->isValidTimeFormat($endTime)) {
            $this->error('Invalid time format. Use HH:MM format (e.g., 09:00, 18:30)');
            return self::FAILURE;
        }

        // Check for existing business hours
        $existing = BusinessHours::where('day_of_week', $dayOfWeek)
            ->where('inbox_id', $inboxId)
            ->first();

        if ($existing) {
            $this->error('Business hours already exist for this day and inbox combination.');
            $this->info('Use the update command to modify existing hours.');
            return self::FAILURE;
        }

        try {
            $businessHours = BusinessHours::create([
                'day_of_week' => $dayOfWeek,
                'inbox_id' => $inboxId,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'timezone' => $timezone,
                'label' => $label,
                'is_active' => true,
            ]);

            $this->info("Business hours created successfully (ID: {$businessHours->id})");
            $this->displayBusinessHours($businessHours);

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error('Failed to create business hours: ' . $e->getMessage());
            return self::FAILURE;
        }
    }

    /**
     * Update existing business hours.
     */
    protected function updateBusinessHours(): int
    {
        $id = $this->option('id');

        if (!$id) {
            $this->error('Business hours ID is required for update (--id=1)');
            return self::FAILURE;
        }

        $businessHours = BusinessHours::find($id);

        if (!$businessHours) {
            $this->error("Business hours with ID {$id} not found.");
            return self::FAILURE;
        }

        $updates = [];

        if ($this->option('day') !== null) {
            $dayOfWeek = (int) $this->option('day');
            if ($dayOfWeek < 0 || $dayOfWeek > 6) {
                $this->error('Day of week must be between 0 (Sunday) and 6 (Saturday)');
                return self::FAILURE;
            }
            $updates['day_of_week'] = $dayOfWeek;
        }

        if ($this->option('start')) {
            $startTime = $this->option('start') . ':00';
            if (!$this->isValidTimeFormat($startTime)) {
                $this->error('Invalid start time format. Use HH:MM format');
                return self::FAILURE;
            }
            $updates['start_time'] = $startTime;
        }

        if ($this->option('end')) {
            $endTime = $this->option('end') . ':00';
            if (!$this->isValidTimeFormat($endTime)) {
                $this->error('Invalid end time format. Use HH:MM format');
                return self::FAILURE;
            }
            $updates['end_time'] = $endTime;
        }

        if ($this->option('timezone')) {
            $updates['timezone'] = $this->option('timezone');
        }

        if ($this->option('label')) {
            $updates['label'] = $this->option('label');
        }

        if ($this->option('inbox')) {
            $updates['inbox_id'] = (int) $this->option('inbox');
        }

        if (empty($updates)) {
            $this->error('No updates provided. Specify at least one field to update.');
            return self::FAILURE;
        }

        try {
            $businessHours->update($updates);

            $this->info("Business hours updated successfully");
            $this->displayBusinessHours($businessHours->fresh());

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error('Failed to update business hours: ' . $e->getMessage());
            return self::FAILURE;
        }
    }

    /**
     * Delete business hours.
     */
    protected function deleteBusinessHours(): int
    {
        $id = $this->option('id');

        if (!$id) {
            $this->error('Business hours ID is required for delete (--id=1)');
            return self::FAILURE;
        }

        $businessHours = BusinessHours::find($id);

        if (!$businessHours) {
            $this->error("Business hours with ID {$id} not found.");
            return self::FAILURE;
        }

        $this->displayBusinessHours($businessHours);

        if (!$this->confirm('Are you sure you want to delete these business hours?')) {
            $this->info('Operation cancelled.');
            return self::SUCCESS;
        }

        try {
            $businessHours->delete();
            $this->info('Business hours deleted successfully.');

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error('Failed to delete business hours: ' . $e->getMessage());
            return self::FAILURE;
        }
    }

    /**
     * Display business hours details.
     */
    protected function displayBusinessHours(BusinessHours $businessHours): void
    {
        $this->table(
            ['Field', 'Value'],
            [
                ['ID', $businessHours->id],
                ['Inbox ID', $businessHours->inbox_id ?? 'Global'],
                ['Day', $businessHours->day_name],
                ['Start Time', $businessHours->formatted_start_time],
                ['End Time', $businessHours->formatted_end_time],
                ['Timezone', $businessHours->timezone],
                ['Label', $businessHours->label ?? '-'],
                ['Active', $businessHours->is_active ? 'Yes' : 'No'],
                ['Created', $businessHours->created_at->format('Y-m-d H:i:s')],
                ['Updated', $businessHours->updated_at->format('Y-m-d H:i:s')],
            ]
        );
    }

    /**
     * Validate time format (HH:MM:SS).
     */
    protected function isValidTimeFormat(string $time): bool
    {
        return preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$/', $time);
    }
}
