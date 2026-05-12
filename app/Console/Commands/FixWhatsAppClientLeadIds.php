<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\Conversation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class FixWhatsAppClientLeadIds extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'whatsapp:fix-client-lead-ids 
                            {--dry-run : Run without making changes}
                            {--company= : Specific company ID to process (1, 2, or 3)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix WhatsApp clients that are missing company_id and lead_id by getting company from their conversations';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        $companyId = $this->option('company');

        if ($isDryRun) {
            $this->warn('🔍 DRY RUN MODE - No changes will be made');
        }

        $this->info('🔄 Finding WhatsApp clients without lead_ids...');

        // Find clients without lead_id but with WhatsApp conversations
        $query = Client::whereNull('lead_id')
            ->whereHas('conversations', function($q) {
                $q->where('integration_source', 'whatsapp_direct')
                  ->whereNotNull('channel_id');
            });

        if ($companyId) {
            $query->whereHas('conversations.channel', function($q) use ($companyId) {
                $q->where('company_id', $companyId);
            });
        }

        $clients = $query->get();

        $this->info(sprintf('Found %d clients without lead_ids', $clients->count()));

        if ($clients->isEmpty()) {
            $this->info('✅ No clients need fixing!');
            return Command::SUCCESS;
        }

        $fixed = 0;
        $skipped = 0;
        $errors = 0;

        $progressBar = $this->output->createProgressBar($clients->count());
        $progressBar->start();

        foreach ($clients as $client) {
            try {
                $progressBar->advance();

                // Get channel from most recent WhatsApp conversation
                $conversation = $client->conversations()
                    ->where('integration_source', 'whatsapp_direct')
                    ->whereNotNull('channel_id')
                    ->with('channel')
                    ->latest('last_activity_at')
                    ->first();
                    
                if (!$conversation || !$conversation->channel || !$conversation->channel->company_id) {
                    $skipped++;
                    continue;
                }

                $companyId = $conversation->channel->company_id;
                $leadId = $this->generateLeadId($companyId);

                if (!$leadId) {
                    $skipped++;
                    continue;
                }

                if (!$isDryRun) {
                    $client->update([
                        'company_id' => $companyId,
                        'lead_id' => $leadId,
                    ]);

                    Log::info('Fixed WhatsApp client lead_id', [
                        'client_id' => $client->id,
                        'phone' => $client->phone,
                        'company_id' => $companyId,
                        'lead_id' => $leadId,
                        'channel_id' => $conversation->channel_id,
                    ]);
                }

                $fixed++;

            } catch (\Exception $e) {
                $this->line('');
                $this->error(sprintf('❌ Error processing client %d: %s', $client->id, $e->getMessage()));
                Log::error('Failed to fix WhatsApp client lead_id', [
                    'client_id' => $client->id,
                    'error' => $e->getMessage()
                ]);
                $errors++;
            }
        }

        $progressBar->finish();
        $this->line('');
        $this->line('');

        // Summary
        $this->info('═══════════════════════════════════════════');
        $this->info('          SUMMARY');
        $this->info('═══════════════════════════════════════════');
        $this->info(sprintf('✅ Fixed: %d', $fixed));
        $this->info(sprintf('⏭️  Skipped: %d', $skipped));
        $this->info(sprintf('❌ Errors: %d', $errors));
        $this->info('═══════════════════════════════════════════');

        if ($isDryRun) {
            $this->line('');
            $this->warn('⚠️  This was a DRY RUN. Run without --dry-run to apply changes.');
        }

        return Command::SUCCESS;
    }

    /**
     * Generate lead_id based on company_id
     * Uses the same logic as client creation
     */
    private function generateLeadId(int $companyId): ?string
    {
        $prefix = '';
        if ($companyId == 1) {
            $prefix = 'CR';
        } elseif ($companyId == 2) {
            $prefix = 'ST';
        } elseif ($companyId == 3) {
            $prefix = 'IN';
        } else {
            return null;
        }

        $existingLeadIds = Client::where('company_id', $companyId)
            ->where('lead_id', 'like', $prefix . '%')
            ->pluck('lead_id')
            ->toArray();

        $leadNumbers = array_map(function ($leadId) use ($prefix) {
            return (int) substr($leadId, strlen($prefix));
        }, $existingLeadIds);

        $nextLeadNumber = 1;
        while (in_array($nextLeadNumber, $leadNumbers)) {
            $nextLeadNumber++;
        }

        return $prefix . str_pad($nextLeadNumber, 4, '0', STR_PAD_LEFT);
    }
}

