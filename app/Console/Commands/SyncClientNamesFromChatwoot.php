<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Services\ClientSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncClientNamesFromChatwoot extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'clients:sync-names-from-chatwoot
                           {--limit=50 : Number of clients to process}
                           {--dry-run : Show what would be updated without making changes}';

    /**
     * The console command description.
     */
    protected $description = 'Sync client names from Chatwoot for clients with generic names';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $limit = (int) $this->option('limit');
        $dryRun = $this->option('dry-run');

        $this->info('🔄 Syncing client names from Chatwoot...');

        if ($dryRun) {
            $this->warn('🧪 DRY RUN MODE - No changes will be made');
        }

        // Get clients with generic names that have chatwoot_id
        $clientsToSync = Client::where(function($query) {
            $query->where('name', 'LIKE', 'Client %')
                  ->orWhere('name', 'LIKE', 'Contact #%')
                  ->orWhere('name', '=', 'Unknown Contact')
                  ->orWhere('name', '=', '')
                  ->orWhereNull('name');
        })
        ->whereNotNull('chatwoot_id')
        ->limit($limit)
        ->get();

        $this->info("📋 Found {$clientsToSync->count()} clients with generic names to sync");

        if ($clientsToSync->isEmpty()) {
            $this->info('✅ No clients need name syncing');
            return 0;
        }

        $updated = 0;
        $errors = 0;
        $clientSyncService = new ClientSyncService();

        $progressBar = $this->output->createProgressBar($clientsToSync->count());
        $progressBar->start();

        foreach ($clientsToSync as $client) {
            try {
                $oldName = $client->name;

                // Create contact data structure for sync
                $contactData = [
                    'id' => $client->chatwoot_id,
                    'name' => $client->name,
                    'email' => $client->email,
                    'phone_number' => $client->phone,
                    'identifier' => $client->identifier,
                    'additional_attributes' => $client->additional_attributes ?? [],
                    'custom_attributes' => $client->custom_attributes ?? [],
                ];

                if (!$dryRun) {
                    // Sync the client (this will fetch from Chatwoot API if needed)
                    $syncedClient = $clientSyncService->syncClientFromChatwootData($contactData);

                    if ($syncedClient && $syncedClient->name !== $oldName) {
                        $this->newLine();
                        $this->info("✅ Updated client {$client->id}: '{$oldName}' → '{$syncedClient->name}'");
                        $updated++;
                    }
                } else {
                    // In dry run, just show what would be updated
                    $this->newLine();
                    $this->line("🔍 Would sync client {$client->id}: '{$oldName}' (chatwoot_id: {$client->chatwoot_id})");
                }

            } catch (\Exception $e) {
                $this->newLine();
                $this->error("❌ Error syncing client {$client->id}: " . $e->getMessage());
                $errors++;

                Log::error('Error syncing client name from Chatwoot', [
                    'client_id' => $client->id,
                    'chatwoot_id' => $client->chatwoot_id,
                    'error' => $e->getMessage()
                ]);
            }

            $progressBar->advance();

            // Small delay to avoid rate limiting
            usleep(100000); // 0.1 second
        }

        $progressBar->finish();
        $this->newLine(2);

        // Summary
        if (!$dryRun) {
            $this->info("📊 Sync Summary:");
            $this->info("   ✅ Successfully updated: {$updated} clients");
            $this->info("   ❌ Errors encountered: {$errors}");

            if ($updated > 0) {
                $this->info("🎉 Client names have been synced from Chatwoot!");
            }
        } else {
            $this->info("🧪 Dry run completed. Use --no-dry-run to apply changes.");
        }

        return 0;
    }
}

