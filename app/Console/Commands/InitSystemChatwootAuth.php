<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ChatwootAuth;
use App\Models\ChatwootConfiguration;
use Illuminate\Support\Facades\Log;

class InitSystemChatwootAuth extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chatwoot:init-system-auth 
                            {--force : Force re-authentication even if system auth exists}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Initialize system-level Chatwoot authentication using credentials from chatwoot_configurations table';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🔐 Initializing system-level Chatwoot authentication...');
        $this->newLine();

        try {
            // Check if active configuration exists
            $config = ChatwootConfiguration::getActiveConfig();
            
            if (!$config) {
                $this->error('❌ No active Chatwoot configuration found!');
                $this->info('💡 Please create and activate a Chatwoot configuration first:');
                $this->line('   - Go to Super Admin → Chatwoot Configuration');
                $this->line('   - Create a new configuration or activate an existing one');
                return 1;
            }

            $this->info('✅ Found active Chatwoot configuration:');
            $this->line("   Email: {$config->chatwoot_email}");
            $this->line("   Host: {$config->chatwoot_api_host}");
            $this->line("   Account ID: {$config->chatwoot_account_id}");
            $this->newLine();

            // Check if system auth already exists
            $existingAuth = ChatwootAuth::getSystemAuth();
            
            if ($existingAuth && !$this->option('force')) {
                if ($existingAuth->isValid()) {
                    $this->info('✅ System authentication already exists and is valid!');
                    $this->line("   User: {$existingAuth->chatwoot_user_name}");
                    $this->line("   Email: {$existingAuth->chatwoot_email}");
                    $this->line("   Expires: {$existingAuth->token_expires_at->diffForHumans()}");
                    $this->newLine();
                    $this->info('💡 Use --force to re-authenticate');
                    return 0;
                } else {
                    $this->warn('⚠️  System authentication exists but is expired/invalid');
                    $this->info('🔄 Refreshing authentication...');
                }
            }

            // Initialize or refresh system authentication
            $this->info('🔄 Authenticating with Chatwoot...');
            
            $systemAuth = ChatwootAuth::getOrCreateSystemAuth();

            if (!$systemAuth) {
                $this->error('❌ Failed to authenticate with Chatwoot!');
                $this->info('💡 Please check:');
                $this->line('   - Chatwoot credentials are correct');
                $this->line('   - Chatwoot host is accessible');
                $this->line('   - Check logs: storage/logs/laravel.log');
                return 1;
            }

            if (!$systemAuth->isValid()) {
                $this->error('❌ Authentication succeeded but tokens are invalid!');
                $this->info('💡 This shouldn\'t happen. Check logs for details.');
                return 1;
            }

            $this->newLine();
            $this->info('✅ System authentication initialized successfully!');
            $this->line("   Chatwoot User: {$systemAuth->chatwoot_user_name}");
            $this->line("   Email: {$systemAuth->chatwoot_email}");
            $this->line("   Role: {$systemAuth->chatwoot_user_role}");
            $this->line("   Account ID: {$systemAuth->chatwoot_account_id}");
            $this->line("   Token Expires: {$systemAuth->token_expires_at->toDateTimeString()}");
            $this->line("   Expires in: {$systemAuth->token_expires_at->diffForHumans()}");
            $this->newLine();

            $this->info('🎉 All CRM users can now access Chatwoot conversations!');
            $this->info('💡 No separate Chatwoot login required.');
            
            return 0;

        } catch (\Exception $e) {
            $this->error('❌ An error occurred:');
            $this->error($e->getMessage());
            $this->newLine();
            $this->info('💡 Check logs: storage/logs/laravel.log');
            
            Log::error('Failed to initialize system Chatwoot auth', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return 1;
        }
    }
}
