<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Client;
use App\Services\PhoneParser;
use Illuminate\Support\Facades\DB;

class ParseExistingClientPhoneNumbers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clients:parse-phone-numbers {--force : Force update all clients even if they already have country_code_id} {--dry-run : Show what would be updated without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Parse existing client phone numbers and extract country code and national number';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $force = $this->option('force');
        $dryRun = $this->option('dry-run');

        $this->info('Starting phone number parsing for existing clients...');
        $this->newLine();

        // Build query based on options
        $query = Client::query()->whereNotNull('phone')->where('phone', '!=', '');

        if (!$force) {
            // Only update clients without country_code_id
            $query->whereNull('country_code_id');
        }

        $clients = $query->get();
        $totalClients = $clients->count();

        if ($totalClients === 0) {
            $this->info('No clients found with phone numbers to parse.');
            return 0;
        }

        $this->info("Found {$totalClients} clients with phone numbers to parse.");
        $this->newLine();

        if ($dryRun) {
            $this->warn('DRY RUN MODE - No changes will be saved to database');
            $this->newLine();
        }

        $stats = [
            'processed' => 0,
            'updated' => 0,
            'matched' => 0,
            'unmatched' => 0,
            'errors' => 0,
        ];

        $progressBar = $this->output->createProgressBar($totalClients);
        $progressBar->start();

        foreach ($clients as $client) {
            try {
                $stats['processed']++;

                // Parse the phone number
                $result = PhoneParser::parse($client->phone);

                if ($result['matched']) {
                    $stats['matched']++;

                    // Show details in dry-run mode
                    if ($dryRun) {
                        $progressBar->clear();
                        $this->line(sprintf(
                            'Client #%d: %s | Original: %s → Parsed: %s (country_code_id: %s, national: %s)',
                            $client->id,
                            $client->name ?? 'No name',
                            $client->phone,
                            $result['phone'],
                            $result['country_code_id'],
                            $result['national_number']
                        ));
                        $progressBar->display();
                    }

                    // Update client if not dry-run
                    if (!$dryRun) {
                        $client->update([
                            'phone' => $result['national_number'] ?? $result['phone'],
                            'country_code_id' => $result['country_code_id'],
                        ]);
                        $stats['updated']++;
                    }
                } else {
                    $stats['unmatched']++;

                    // Show unmatched numbers
                    if ($dryRun || $this->output->isVerbose()) {
                        $progressBar->clear();
                        $this->warn(sprintf(
                            'Client #%d: %s | Could not parse phone: %s',
                            $client->id,
                            $client->name ?? 'No name',
                            $client->phone
                        ));
                        $progressBar->display();
                    }
                }

                $progressBar->advance();

            } catch (\Exception $e) {
                $stats['errors']++;
                $progressBar->clear();
                $this->error(sprintf(
                    'Error processing client #%d: %s',
                    $client->id,
                    $e->getMessage()
                ));
                $progressBar->display();
            }
        }

        $progressBar->finish();
        $this->newLine(2);

        // Display summary
        $this->info('=== Summary ===');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Processed', $stats['processed']],
                ['Successfully Matched', $stats['matched']],
                ['Updated in DB', $dryRun ? '0 (dry-run)' : $stats['updated']],
                ['Unmatched', $stats['unmatched']],
                ['Errors', $stats['errors']],
            ]
        );

        if ($dryRun) {
            $this->newLine();
            $this->info('This was a dry-run. Run without --dry-run to save changes.');
        } elseif ($stats['updated'] > 0) {
            $this->newLine();
            $this->info("Successfully updated {$stats['updated']} client phone numbers!");
        }

        return 0;
    }
}
