<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\Conversation;
use App\Models\Channel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class FixChatwootClientLeadIds extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chatwoot:fix-client-lead-ids 
                            {--dry-run : Run without making changes}
                            {--company= : Specific company ID to process (1, 2, or 3)}
                            {--client= : Specific client ID to process}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix Chatwoot clients that are missing company_id and lead_id by getting company from their conversations/channels';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        $companyId = $this->option('company');
        $clientId = $this->option('client');

        if ($isDryRun) {
            $this->warn('🔍 DRY RUN MODE - No changes will be made');
        }

        $this->info('🔄 Finding Chatwoot clients without lead_ids...');

        // Find clients without lead_id but with Chatwoot conversations
        $query = Client::where('client_type', 'chatwoot')
            ->whereNull('lead_id')
            ->whereHas('conversations', function($q) {
                $q->where('integration_source', 'chatwoot')
                  ->whereNotNull('channel_id');
            });

        if ($clientId) {
            $query->where('id', $clientId);
        }

        $clients = $query->with(['conversations.channel'])->get();

        if ($clients->isEmpty()) {
            $this->info('✅ No Chatwoot clients found without lead_ids');
            return 0;
        }

        $this->info("Found {$clients->count()} Chatwoot client(s) without lead_ids");

        $fixed = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($clients as $client) {
            try {
                // Get company_id from the most recent conversation's channel
                $conversation = $client->conversations()
                    ->where('integration_source', 'chatwoot')
                    ->whereNotNull('channel_id')
                    ->with('channel')
                    ->latest('last_activity_at')
                    ->first();

                if (!$conversation || !$conversation->channel) {
                    $this->warn("  ⚠️  Client {$client->id} ({$client->name}): No valid conversation/channel found");
                    $skipped++;
                    continue;
                }

                $channelCompanyId = $conversation->channel->company_id;

                if (!$channelCompanyId) {
                    $this->warn("  ⚠️  Client {$client->id} ({$client->name}): Channel has no company_id");
                    $skipped++;
                    continue;
                }

                // Filter by company if specified
                if ($companyId && $channelCompanyId != $companyId) {
                    continue;
                }

                // Generate lead_id
                $leadId = $this->generateLeadId($channelCompanyId);

                if (!$leadId) {
                    $this->warn("  ⚠️  Client {$client->id} ({$client->name}): Could not generate lead_id for company {$channelCompanyId}");
                    $skipped++;
                    continue;
                }

                $this->line("  📝 Client {$client->id}: {$client->name}");
                $this->line("     Current: company_id={$client->company_id}, lead_id={$client->lead_id}");
                $this->line("     Will set: company_id={$channelCompanyId}, lead_id={$leadId}");

                if (!$isDryRun) {
                    $client->update([
                        'company_id' => $channelCompanyId,
                        'lead_id' => $leadId,
                    ]);

                    Log::info('Fixed Chatwoot client lead_id', [
                        'client_id' => $client->id,
                        'company_id' => $channelCompanyId,
                        'lead_id' => $leadId,
                        'channel_id' => $conversation->channel_id,
                    ]);
                }

                $fixed++;
            } catch (\Exception $e) {
                $this->error("  ❌ Error processing client {$client->id}: " . $e->getMessage());
                Log::error('Error fixing Chatwoot client lead_id', [
                    'client_id' => $client->id,
                    'error' => $e->getMessage(),
                ]);
                $errors++;
            }
        }

        $this->newLine();
        $this->info("📊 Summary:");
        $this->line("   Fixed: {$fixed}");
        $this->line("   Skipped: {$skipped}");
        $this->line("   Errors: {$errors}");

        if ($isDryRun) {
            $this->warn("\n💡 This was a dry run. Run without --dry-run to apply changes.");
        }

        return 0;
    }

    /**
     * Generate lead_id based on company_id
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

