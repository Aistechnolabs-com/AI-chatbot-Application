<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\Conversation;
use App\Models\Channel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UpdateOldClientCompanyAndLeadId extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clients:update-company-lead-id
                            {--dry-run : Run in dry-run mode without making changes}
                            {--force : Force update even if company_id or lead_id already exists}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'One-time script to update old client records with proper company_id and lead_id';

    /**
     * Statistics tracking
     */
    private $stats = [
        'total_processed' => 0,
        'updated' => 0,
        'skipped_has_data' => 0,
        'skipped_no_conversation' => 0,
        'skipped_no_channel' => 0,
        'skipped_no_company' => 0,
        'errors' => 0,
    ];

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        $isForce = $this->option('force');

        $this->info('=================================================');
        $this->info('  Client Company ID & Lead ID Update Script');
        $this->info('=================================================');

        if ($isDryRun) {
            $this->warn('Running in DRY-RUN mode - No changes will be made');
        }

        if ($isForce) {
            $this->warn('FORCE mode enabled - Will update clients even if they have existing company_id or lead_id');
        }

        $this->newLine();

        // Log the start of the process
        Log::channel('daily')->info('Starting client company_id and lead_id update script', [
            'dry_run' => $isDryRun,
            'force' => $isForce,
        ]);

        try {
            // Get clients that need updating
            $query = Client::query();

            if (!$isForce) {
                $query->where(function ($q) {
                    $q->whereNull('company_id')
                      ->orWhereNull('lead_id');
                });
            }

            $clients = $query->orderBy('id')->get();
            $totalClients = $clients->count();

            $this->info("Found {$totalClients} client(s) to process");
            $this->newLine();

            if ($totalClients === 0) {
                $this->info('No clients need updating. All clients already have company_id and lead_id.');
                return Command::SUCCESS;
            }

            $progressBar = $this->output->createProgressBar($totalClients);
            $progressBar->start();

            // Process each client
            foreach ($clients as $client) {
                $this->stats['total_processed']++;

                try {
                    $this->processClient($client, $isDryRun, $isForce);
                } catch (\Exception $e) {
                    $this->stats['errors']++;
                    Log::channel('daily')->error('Error processing client', [
                        'client_id' => $client->id,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString(),
                    ]);
                }

                $progressBar->advance();
            }

            $progressBar->finish();
            $this->newLine(2);

            // Display results
            $this->displayResults($isDryRun);

            // Log completion
            Log::channel('daily')->info('Client company_id and lead_id update script completed', $this->stats);

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error('An error occurred: ' . $e->getMessage());
            Log::channel('daily')->error('Client update script failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return Command::FAILURE;
        }
    }

    /**
     * Process a single client
     */
    private function processClient(Client $client, bool $isDryRun, bool $isForce): void
    {
        // Skip if client already has both company_id and lead_id (unless force mode)
        if (!$isForce && $client->company_id && $client->lead_id) {
            $this->stats['skipped_has_data']++;
            Log::channel('daily')->debug('Skipped client - already has company_id and lead_id', [
                'client_id' => $client->id,
                'company_id' => $client->company_id,
                'lead_id' => $client->lead_id,
            ]);
            return;
        }

        // Find the most recent conversation with a channel for this client
        $conversation = Conversation::where('clients_id', $client->id)
            ->whereNotNull('channel_id')
            ->latest('last_activity_at')
            ->first();

        if (!$conversation) {
            $this->stats['skipped_no_conversation']++;
            Log::channel('daily')->debug('Skipped client - no conversation found', [
                'client_id' => $client->id,
                'client_name' => $client->display_name,
            ]);
            return;
        }

        // Get the channel
        $channel = Channel::find($conversation->channel_id);

        if (!$channel) {
            $this->stats['skipped_no_channel']++;
            Log::channel('daily')->debug('Skipped client - channel not found', [
                'client_id' => $client->id,
                'channel_id' => $conversation->channel_id,
            ]);
            return;
        }

        // Get company_id from channel
        $companyId = $channel->company_id;

        if (!$companyId) {
            $this->stats['skipped_no_company']++;
            Log::channel('daily')->debug('Skipped client - channel has no company_id', [
                'client_id' => $client->id,
                'channel_id' => $channel->id,
                'channel_name' => $channel->name,
            ]);
            return;
        }

        // Generate lead_id
        $leadId = $this->generateLeadId($companyId);

        // Update the client
        if (!$isDryRun) {
            DB::transaction(function () use ($client, $companyId, $leadId) {
                $client->update([
                    'company_id' => $companyId,
                    'lead_id' => $leadId,
                ]);
            });
        }

        $this->stats['updated']++;

        Log::channel('daily')->info('Updated client', [
            'client_id' => $client->id,
            'client_name' => $client->display_name,
            'company_id' => $companyId,
            'lead_id' => $leadId,
            'channel_id' => $channel->id,
            'channel_name' => $channel->name,
            'dry_run' => $isDryRun,
        ]);
    }

    /**
     * Generate lead_id based on company_id (same logic as ClientController)
     */
    private function generateLeadId(int $companyId): string
    {
        $prefix = '';

        if ($companyId == 1) {
            $prefix = 'CR';
        } elseif ($companyId == 2) {
            $prefix = 'ST';
        }

        // Get existing lead IDs with this prefix
        $existingLeadIds = Client::where('company_id', $companyId)
            ->where('lead_id', 'like', $prefix . '%')
            ->pluck('lead_id')
            ->toArray();

        // Extract the numbers from the existing lead_ids
        $leadNumbers = array_map(function ($leadId) use ($prefix) {
            return (int) substr($leadId, strlen($prefix));
        }, $existingLeadIds);

        // Find the next available lead_number
        $nextLeadNumber = 1;
        while (in_array($nextLeadNumber, $leadNumbers)) {
            $nextLeadNumber++;
        }

        // Generate the next lead_id using the available number
        return $prefix . str_pad($nextLeadNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Display the results
     */
    private function displayResults(bool $isDryRun): void
    {
        $this->info('=================================================');
        $this->info('  Results Summary');
        $this->info('=================================================');
        $this->newLine();

        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Clients Processed', $this->stats['total_processed']],
                ['✓ Successfully Updated', $this->stats['updated']],
                ['⊘ Skipped (Already Has Data)', $this->stats['skipped_has_data']],
                ['⊘ Skipped (No Conversation)', $this->stats['skipped_no_conversation']],
                ['⊘ Skipped (No Channel)', $this->stats['skipped_no_channel']],
                ['⊘ Skipped (No Company)', $this->stats['skipped_no_company']],
                ['✗ Errors Encountered', $this->stats['errors']],
            ]
        );

        $this->newLine();

        if ($isDryRun) {
            $this->warn('This was a DRY-RUN. No changes were made to the database.');
            $this->info('Run without --dry-run to apply changes.');
        } else {
            $this->info('✓ Update completed successfully!');
        }

        $this->newLine();
    }
}

