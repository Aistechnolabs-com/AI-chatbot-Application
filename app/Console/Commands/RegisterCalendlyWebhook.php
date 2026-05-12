<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RegisterCalendlyWebhook extends Command
{
    protected $signature = 'calendly:register-webhook';

    protected $description = 'Register webhook with Calendly';

    public function handle(): int
    {
        // $token = config('services.calendly_alliance.token');
        $token = config('services.calendly_ais.token');
        $webhookUrl = rtrim(config('app.url'), '/') . '/api/webhook/calendly';

        if (!$token) {
            $this->error('CALENDLY_ALLIANCE_TOKEN or CALENDLY_AIS_TOKEN not configured in .env');
            return self::FAILURE;
        }

        $this->info("Registering webhook: {$webhookUrl}");

        try {
            $response = Http::withToken($token)
                ->post('https://api.calendly.com/webhook_subscriptions', [
                    'url' => $webhookUrl,
                    'events' => [
                        'invitee.created',
                        'invitee.canceled',
                    ],
                    'organization' => $this->getOrganizationUri($token),
                    'scope' => 'organization',
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $this->info('✓ Webhook registered successfully!');
                $this->info('Webhook URI: ' . $data['resource']['uri']);

                Log::info('Calendly webhook registered', ['response' => $data]);

                return self::SUCCESS;
            }

            $this->error('Failed to register webhook');
            $this->error('Response: ' . $response->body());

            return self::FAILURE;

        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            Log::error('Calendly webhook registration failed', ['error' => $e->getMessage()]);

            return self::FAILURE;
        }
    }

    private function getOrganizationUri(string $token): string
    {
        $response = Http::withToken($token)
            ->get('https://api.calendly.com/users/me')
            ->throw()
            ->json();

        return $response['resource']['current_organization'] ?? throw new \Exception('Organization URI not found');
    }
}

