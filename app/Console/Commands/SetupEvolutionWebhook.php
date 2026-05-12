<?php

namespace App\Console\Commands;

use App\Services\EvolutionApiService;
use Illuminate\Console\Command;

class SetupEvolutionWebhook extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'whatsapp:setup-webhook {--url= : Custom webhook URL (optional)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Configure webhook URL in Evolution API to receive WhatsApp messages';

    /**
     * Execute the console command.
     */
    public function handle(EvolutionApiService $evolutionApi)
    {
        $this->info('🔧 Setting up Evolution API Webhook...');
        $this->newLine();

        // Get webhook URL
        $webhookUrl = $this->option('url');
        
        if (!$webhookUrl) {
            // Try to get from APP_URL
            $appUrl = config('app.url');
            
            if ($appUrl && $appUrl !== 'http://localhost') {
                $webhookUrl = rtrim($appUrl, '/') . '/api/webhooks/evolution';
                $this->info("📍 Using APP_URL from .env: {$appUrl}");
            } else {
                $this->error('❌ No webhook URL provided and APP_URL is not set in .env');
                $this->newLine();
                $this->info('Please provide a webhook URL using one of these methods:');
                $this->info('1. Run: php artisan whatsapp:setup-webhook --url=https://your-domain.com/api/webhooks/evolution');
                $this->info('2. Set APP_URL in your .env file to your production domain');
                return Command::FAILURE;
            }
        }

        $this->info("🌐 Webhook URL: {$webhookUrl}");
        $this->newLine();

        // Set webhook
        $this->info('⏳ Configuring webhook in Evolution API...');
        
        $result = $evolutionApi->setWebhook($webhookUrl, [
            'MESSAGES_UPSERT',
            'MESSAGES_UPDATE',
            'CONNECTION_UPDATE',
        ]);

        if ($result) {
            $this->newLine();
            $this->info('✅ Webhook configured successfully!');
            $this->newLine();
            
            $this->table(
                ['Setting', 'Value'],
                [
                    ['Webhook URL', $webhookUrl],
                    ['Instance', config('services.evolution_api.instance')],
                    ['Events', 'MESSAGES_UPSERT, MESSAGES_UPDATE, CONNECTION_UPDATE'],
                    ['Status', 'Active'],
                ]
            );
            
            $this->newLine();
            $this->info('📱 Your Laravel CRM will now receive WhatsApp messages!');
            $this->newLine();
            $this->info('💡 Test it by sending a message to your WhatsApp number.');
            
            return Command::SUCCESS;
        } else {
            $this->newLine();
            $this->error('❌ Failed to configure webhook!');
            $this->newLine();
            $this->warn('Please check:');
            $this->warn('1. Evolution API is running and accessible');
            $this->warn('2. EVOLUTION_API_URL, EVOLUTION_API_KEY, EVOLUTION_INSTANCE_NAME are correct in .env');
            $this->warn('3. Check Laravel logs: storage/logs/laravel.log');
            
            return Command::FAILURE;
        }
    }
}
