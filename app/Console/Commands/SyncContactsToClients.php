<?php

namespace App\Console\Commands;

use App\Services\ClientSyncService;
use Illuminate\Console\Command;

class SyncContactsToClients extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'contacts:sync-to-clients
                          {--dry-run : Run without making changes}
                          {--force : Force sync even if client already exists}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync all Chatwoot contacts to CRM clients';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 Starting contact-to-client synchronization...');

        $isDryRun = $this->option('dry-run');
        $force = $this->option('force');

        if ($isDryRun) {
            $this->warn('🔍 Running in DRY RUN mode - no changes will be made');
        }

        try {
            $clientSyncService = new ClientSyncService();

            if ($isDryRun) {
                $this->info('📊 This would sync all contacts to clients...');
                $this->info('✅ Dry run completed successfully');
                return 0;
            }

            $stats = $clientSyncService->syncAllContactClients();

            $this->info('📊 Synchronization Statistics:');
            $this->table(
                ['Metric', 'Count'],
                [
                    ['Contacts Processed', $stats['processed']],
                    ['Clients Created', $stats['created']],
                    ['Clients Updated', $stats['updated']],
                    ['Errors', $stats['errors']],
                ]
            );

            if ($stats['errors'] > 0) {
                $this->warn("⚠️  {$stats['errors']} errors occurred. Check logs for details.");
            }

            $this->info('🎉 Contact-to-client synchronization completed!');
            return 0;

        } catch (\Exception $e) {
            $this->error('❌ Synchronization failed: ' . $e->getMessage());
            return 1;
        }
    }
}
