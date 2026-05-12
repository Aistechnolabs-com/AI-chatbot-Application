<?php

namespace App\Console\Commands;

use App\Traits\UsesChatwootConfiguration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TestChatwootAuth extends Command
{
    use UsesChatwootConfiguration;
    protected $signature = 'chatwoot:test-auth';
    protected $description = 'Test Chatwoot authentication and API connectivity';

    public function handle()
    {
        $this->info('Testing Chatwoot Authentication...');
        
        // Step 1: Test configuration
        if (!$this->hasChatwootConfig()) {
            $this->error('No valid Chatwoot configuration found in database!');
            return 1;
        }

        $config = $this->getChatwootConfig();
        
        $this->line('Configuration:');
        $this->line("Host: {$config->chatwoot_host}");
        $this->line("Email: {$config->chatwoot_email}");
        $this->line("Password: " . (empty($config->chatwoot_password) ? 'Not configured' : str_repeat('*', strlen($config->chatwoot_password))));
        $this->line('');

        if (!$config->chatwoot_email || !$config->chatwoot_password) {
            $this->error('Chatwoot email and password must be configured!');
            return 1;
        }

        // Step 2: Test authentication
        $this->info('Step 1: Authenticating with Chatwoot...');
        
        try {
            $authUrl = $config->chatwoot_host . '/auth/sign_in';
            $response = Http::withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->post($authUrl, [
                'email' => $config->chatwoot_email,
                'password' => $config->chatwoot_password,
            ]);

            $this->line("Auth URL: {$authUrl}");
            $this->line("Response Status: {$response->status()}");
            
            if ($response->successful()) {
                $headers = $response->headers();
                $data = $response->json();

                $this->line('Response Headers:');
                foreach (['Authorization', 'uid', 'client'] as $header) {
                    $value = $headers[$header][0] ?? 'Not found';
                    $this->line("  {$header}: {$value}");
                }

                $this->line('');
                $this->line('Response Data:');
                $this->line("  Access Token: " . ($data['data']['access_token'] ?? 'Not found'));
                $this->line("  Account ID: " . ($data['data']['account_id'] ?? 'Not found'));
                $this->line("  User Name: " . ($data['data']['name'] ?? 'Not found'));
                $this->line("  User Role: " . ($data['data']['role'] ?? 'Not found'));

                // Extract authentication data
                $authorization = $headers['Authorization'][0] ?? null;
                $uid = $headers['uid'][0] ?? null;
                $accessToken = $data['data']['access_token'] ?? null;

                if (!$authorization || !$uid || !$accessToken) {
                    $this->error('Missing required authentication tokens!');
                    return 1;
                }

                $this->info('✓ Authentication successful!');
                $this->line('');

                // Step 3: Test inboxes API
                $this->info('Step 2: Testing Inboxes API...');
                
                $inboxesUrl = $this->buildChatwootApiUrl('inboxes');
                if (!$inboxesUrl) {
                    $this->error('Failed to build API URL');
                    return 1;
                }
                $this->line("Inboxes URL: {$inboxesUrl}");
                
                $inboxResponse = Http::withHeaders([
                    'Accept' => 'application/json',
                    'Authorization' => $authorization,
                    'api_access_token' => $accessToken,
                    'uid' => $uid,
                ])->get($inboxesUrl);

                $this->line("Inboxes Response Status: {$inboxResponse->status()}");
                
                if ($inboxResponse->successful()) {
                    $inboxData = $inboxResponse->json();
                    $inboxes = $inboxData['payload'] ?? [];
                    
                    $this->info("✓ Successfully fetched " . count($inboxes) . " inboxes!");
                    
                    foreach ($inboxes as $inbox) {
                        $this->line("  - {$inbox['name']} (ID: {$inbox['id']}, Type: {$inbox['channel_type']})");
                    }
                } else {
                    $this->error('Failed to fetch inboxes!');
                    $this->line('Response: ' . $inboxResponse->body());
                    return 1;
                }

                $this->info('');
                $this->info('🎉 All tests passed! Chatwoot integration is working properly.');
                return 0;

            } else {
                $this->error('Authentication failed!');
                $this->line('Response: ' . $response->body());
                return 1;
            }
            
        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            return 1;
        }
    }
}
