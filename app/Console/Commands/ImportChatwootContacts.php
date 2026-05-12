<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Services\ClientSyncService;
use App\Traits\UsesChatwootConfiguration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ImportChatwootContacts extends Command
{
    use UsesChatwootConfiguration;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'chatwoot:import-contacts
                            {--page=1 : Starting page for pagination}
                            {--limit=50 : Number of contacts per page}
                            {--type= : Filter by contact type (visitor, lead, customer)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import contacts from Chatwoot API';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 Starting Chatwoot contacts import...');

        try {
            // Authenticate with Chatwoot
            $token = $this->authenticateWithChatwoot();
            if (!$token) {
                $this->error('❌ Failed to authenticate with Chatwoot');
                return 1;
            }

            $this->info('✅ Authenticated with Chatwoot successfully');

            $page = (int) $this->option('page');
            $limit = (int) $this->option('limit');
            $type = $this->option('type');

            $totalImported = 0;
            $hasMore = true;

            while ($hasMore) {
                $this->info("📄 Fetching page {$page}...");

                $contacts = $this->fetchContacts($token, $page, $limit, $type);

                if (empty($contacts)) {
                    $hasMore = false;
                    break;
                }

                $this->info("📝 Processing " . count($contacts) . " contacts...");

                foreach ($contacts as $contactData) {
                    try {
                        $client = $this->saveClient($contactData);
                        $totalImported++;
                        $this->info("✅ Saved client #{$client->chatwoot_id}: {$client->display_name}");
                    } catch (\Exception $e) {
                        $this->error("❌ Error processing contact #{$contactData['id']}: " . $e->getMessage());
                        Log::error('Contact import error', [
                            'contact_id' => $contactData['id'],
                            'error' => $e->getMessage(),
                            'data' => $contactData
                        ]);
                    }
                }

                // Check if we have more pages
                if (count($contacts) < $limit) {
                    $hasMore = false;
                } else {
                    $page++;
                }
            }

            $this->info('🎉 Import completed successfully!');
            $this->info("📊 Total contacts imported: {$totalImported}");

        } catch (\Exception $e) {
            $this->error('❌ Import failed: ' . $e->getMessage());
            Log::error('Chatwoot contacts import failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }

        return 0;
    }

    /**
     * Authenticate with Chatwoot
     */
    private function authenticateWithChatwoot()
    {
        try {
            if (!$this->hasChatwootConfig()) {
                $this->error('No valid Chatwoot configuration found');
                return null;
            }

            $response = Http::post($this->getChatwootHost() . '/auth/sign_in', [
                'email' => $this->getChatwootEmail(),
                'password' => $this->getChatwootPassword(),
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return $data['data']['access_token'] ?? null;
            }

            Log::error('Chatwoot authentication failed', [
                'status' => $response->status(),
                'response' => $response->body()
            ]);

        } catch (\Exception $e) {
            Log::error('Chatwoot authentication error: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Fetch contacts from Chatwoot API
     */
    private function fetchContacts($token, $page = 1, $limit = 50, $type = null)
    {
        try {
            $url = $this->buildChatwootApiUrl('contacts');
            if (!$url) {
                return [];
            }

            $params = [
                'page' => $page,
                'per_page' => $limit,
            ];

            if ($type) {
                $params['type'] = $type;
            }

            $headers = $this->getChatwootAuthHeaders($token);
            if (!$headers) {
                return [];
            }

            $response = Http::withHeaders($headers)->get($url, $params);

            if ($response->successful()) {
                $data = $response->json();
                return $data['payload'] ?? $data['data'] ?? [];
            }

            Log::error('Failed to fetch contacts from Chatwoot', [
                'status' => $response->status(),
                'response' => $response->body(),
                'page' => $page
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching contacts from Chatwoot: ' . $e->getMessage());
        }

        return [];
    }

    /**
     * Save client from Chatwoot contact data
     */
    private function saveClient($contactData)
    {
        return DB::transaction(function () use ($contactData) {
            $clientSyncService = new ClientSyncService();
            return $clientSyncService->syncClientFromChatwootData($contactData);
        });
    }

    /**
     * Determine contact type based on data
     */
    private function determineContactType($contactData)
    {
        // Check if custom attributes or additional attributes specify type
        if (isset($contactData['custom_attributes']['contact_type'])) {
            return $contactData['custom_attributes']['contact_type'];
        }

        if (isset($contactData['additional_attributes']['contact_type'])) {
            return $contactData['additional_attributes']['contact_type'];
        }

        // Simple heuristic based on available data
        if (!empty($contactData['email']) || !empty($contactData['phone_number'])) {
            return 'lead';
        }

        return 'visitor';
    }
}
