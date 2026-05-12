<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class ManageCalendlyWebhooks extends Command
{
    protected $signature = 'calendly:webhooks {action=list : list or delete} {--id= : Webhook ID to delete}';

    protected $description = 'List or delete Calendly webhooks';

    public function handle(): int
    {
        // $token = config('services.calendly_alliance.token');
        $token = config('services.calendly_ais.token');

        if (!$token) {
            $this->error('CALENDLY_ALLIANCE_TOKEN or CALENDLY_AIS_TOKEN not configured');
            return self::FAILURE;
        }

        $action = $this->argument('action');

        return match ($action) {
            'list' => $this->listWebhooks($token),
            'delete' => $this->deleteWebhook($token),
            default => $this->error('Invalid action. Use: list or delete')
        };
    }

    private function listWebhooks(string $token): int
    {
        try {
            $orgUri = $this->getOrganizationUri($token);

            $response = Http::withToken($token)
                ->get('https://api.calendly.com/webhook_subscriptions', [
                    'organization' => $orgUri,
                    'scope' => 'organization',
                ])
                ->throw()
                ->json();

            $webhooks = $response['collection'] ?? [];

            if (empty($webhooks)) {
                $this->info('No webhooks found');
                return self::SUCCESS;
            }

            $this->info('Registered webhooks:');
            foreach ($webhooks as $webhook) {
                $this->line('');
                $this->line('URI: ' . $webhook['uri']);
                $this->line('Callback URL: ' . $webhook['callback_url']);
                $this->line('State: ' . $webhook['state']);
                $this->line('Events: ' . implode(', ', $webhook['events']));
                $this->line('Created: ' . $webhook['created_at']);
            }

            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
            return self::FAILURE;
        }
    }

    private function deleteWebhook(string $token): int
    {
        $webhookId = $this->option('id');

        if (!$webhookId) {
            $this->error('Please provide webhook ID with --id option');
            return self::FAILURE;
        }

        try {
            Http::withToken($token)
                ->delete("https://api.calendly.com/webhook_subscriptions/{$webhookId}")
                ->throw();

            $this->info("✓ Webhook {$webhookId} deleted successfully");
            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error('Error: ' . $e->getMessage());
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

