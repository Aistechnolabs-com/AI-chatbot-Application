<?php

namespace App\Console\Commands;

use App\Models\Client;
use Illuminate\Console\Command;

class FixContactTypes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'contacts:fix-types
                            {--dry-run : Show what would be updated without actually updating}
                            {--all : Fix all contacts, not just visitors}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix contact types for contacts that have email/phone but are marked as visitor';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔍 Checking for contacts with incorrect contact_type...');
        $this->newLine();

        // Find contacts marked as 'visitor' but have email or phone
        $query = Client::where('contact_type', 'visitor')
            ->where(function($q) {
                $q->whereNotNull('email')
                  ->where('email', '!=', '');
                //   ->where('email', 'NOT LIKE', '%@generated.local')
                //   ->where('email', 'NOT LIKE', '%@chatwoot.generated');
            })
            ->orWhere(function($q) {
                $q->where('contact_type', 'visitor')
                  ->whereNotNull('phone')
                  ->where('phone', '!=', '');
            });

        $contacts = $query->get();

        if ($contacts->isEmpty()) {
            $this->info('✅ No contacts found with incorrect contact_type');
            return 0;
        }

        $this->info("Found {$contacts->count()} contact(s) to fix:");
        $this->newLine();

        $table = [];
        foreach ($contacts as $contact) {
            $table[] = [
                $contact->id,
                $contact->name,
                $contact->email ?? 'N/A',
                $contact->phone ?? 'N/A',
                $contact->contact_type,
                'lead'
            ];
        }

        $this->table(
            ['ID', 'Name', 'Email', 'Phone', 'Current Type', 'New Type'],
            $table
        );

        if ($this->option('dry-run')) {
            $this->warn('🔍 DRY RUN MODE - No changes made');
            return 0;
        }

        if (!$this->confirm('Do you want to update these contacts?', true)) {
            $this->info('Operation cancelled');
            return 0;
        }

        $this->info('🔧 Updating contacts...');
        $this->newLine();

        $updated = 0;
        $failed = 0;

        foreach ($contacts as $contact) {
            try {
                // Update contact_type
                $contact->contact_type = 'lead';

                // Also update custom_attributes if it exists
                $customAttrs = $contact->custom_attributes ?? [];
                if (isset($customAttrs['contact_type'])) {
                    $customAttrs['contact_type'] = 'lead';
                    $contact->custom_attributes = $customAttrs;
                }

                $contact->save();

                $this->line("✅ Updated: {$contact->name} (ID: {$contact->id})");
                $updated++;
            } catch (\Exception $e) {
                $this->error("❌ Failed to update {$contact->name} (ID: {$contact->id}): " . $e->getMessage());
                $failed++;
            }
        }

        $this->newLine();
        $this->info("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");
        $this->info("✅ Summary:");
        $this->info("   Total contacts found: {$contacts->count()}");
        $this->info("   Successfully updated: {$updated}");
        if ($failed > 0) {
            $this->warn("   Failed: {$failed}");
        }
        $this->info("━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━");

        return 0;
    }
}


