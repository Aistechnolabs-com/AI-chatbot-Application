<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ChatwootConfiguration;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ClientSyncOptimizedService
{
    private $authHeaders;
    private $config;
    private $updateExisting;
    private $stats = [
        'clients_imported' => 0,
        'clients_updated' => 0,
        'clients_skipped' => 0,
        'errors' => 0
    ];

    public function __construct(array $authHeaders, bool $updateExisting = false)
    {
        $this->authHeaders = $authHeaders;
        $this->updateExisting = $updateExisting;
        $this->config = ChatwootConfiguration::getActiveConfig();

        if (!$this->config) {
            throw new \Exception('No active Chatwoot configuration found');
        }
    }

    /**
     * Sync all contacts/clients from Chatwoot
     */
    public function syncClients(int $maxPages = 50, int $perPage = 100): array
    {
        try {
            set_time_limit(300);

            Log::info('Starting client sync from Chatwoot', [
                'max_pages' => $maxPages,
                'per_page' => $perPage,
                'update_mode' => $this->updateExisting ? 'complete' : 'fast'
            ]);

            $startTime = microtime(true);
            $page = 1;
            $hasMore = true;

            while ($hasMore && $page <= $maxPages) {
                $contacts = $this->fetchContactsPage($page, $perPage);

                if (empty($contacts)) {
                    $hasMore = false;
                    break;
                }

                $this->processContactsBatch($contacts);

                if ($page % 5 === 0) {
                    Log::info('Client sync progress', [
                        'page' => $page,
                        'clients_synced' => $this->stats['clients_imported'] + $this->stats['clients_updated'],
                        'elapsed_seconds' => round(microtime(true) - $startTime, 2)
                    ]);
                }

                $page++;
                usleep(50000); // 50ms delay
            }

            $totalTime = round(microtime(true) - $startTime, 2);

            Log::info('Client sync completed', array_merge($this->stats, [
                'total_time_seconds' => $totalTime
            ]));

            return [
                'success' => true,
                'stats' => $this->stats,
                'time_taken' => $totalTime
            ];

        } catch (\Exception $e) {
            Log::error('Error in client sync', [
                'error' => $e->getMessage(),
                'stats' => $this->stats
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'stats' => $this->stats
            ];
        }
    }

    /**
     * Fetch contacts page from Chatwoot
     */
    private function fetchContactsPage(int $page, int $perPage): array
    {
        try {
            $url = $this->config->getApiBaseUrl() . '/contacts';

            $headers = array_merge($this->authHeaders, ['Content-Type' => 'application/json']);

            $response = Http::withHeaders($headers)
                ->timeout(30)
                ->get($url, [
                    'page' => $page,
                    'per_page' => $perPage
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $contacts = $data['payload'] ?? [];

                Log::info('Fetched contacts page', [
                    'page' => $page,
                    'count' => count($contacts)
                ]);

                return $contacts;
            }

            return [];

        } catch (\Exception $e) {
            Log::error('Exception fetching contacts page', [
                'page' => $page,
                'error' => $e->getMessage()
            ]);

            return [];
        }
    }

    /**
     * Process batch of contacts
     */
    private function processContactsBatch(array $contacts): void
    {
        if ($this->updateExisting) {
            $this->processWithUpdates($contacts);
        } else {
            $this->processNewOnly($contacts);
        }
    }

    /**
     * Process with updates (slower but complete)
     */
    private function processWithUpdates(array $contacts): void
    {
        foreach ($contacts as $contactData) {
            try {
                $existing = Client::where('chatwoot_id', $contactData['id'])->first();

                $clientData = $this->prepareClientData($contactData);

                if ($existing) {
                    $existing->update($clientData);
                    $this->stats['clients_updated']++;
                } else {
                    Client::create($clientData);
                    $this->stats['clients_imported']++;
                }
            } catch (\Exception $e) {
                Log::error('Error processing contact', [
                    'contact_id' => $contactData['id'] ?? 'unknown',
                    'error' => $e->getMessage()
                ]);
                $this->stats['errors']++;
            }
        }
    }

    /**
     * Process new only (faster)
     */
    private function processNewOnly(array $contacts): void
    {
        // Get existing chatwoot IDs
        $chatwootIds = array_column($contacts, 'id');
        $existingIds = Client::whereIn('chatwoot_id', $chatwootIds)
            ->pluck('chatwoot_id')
            ->toArray();

        $clientsToInsert = [];
        $now = now();

        foreach ($contacts as $contactData) {
            $chatwootId = $contactData['id'] ?? null;

            if (!$chatwootId || in_array($chatwootId, $existingIds)) {
                $this->stats['clients_skipped']++;
                continue;
            }

            $clientData = $this->prepareClientData($contactData);
            $clientData['created_at'] = $now;
            $clientData['updated_at'] = $now;

            $clientsToInsert[] = $clientData;
        }

        // Bulk insert
        if (!empty($clientsToInsert)) {
            $chunks = array_chunk($clientsToInsert, 100);
            foreach ($chunks as $chunk) {
                try {
                    Client::insert($chunk);
                    $this->stats['clients_imported'] += count($chunk);
                } catch (\Exception $e) {
                    Log::error('Error bulk inserting clients', [
                        'error' => $e->getMessage()
                    ]);
                    $this->stats['errors'] += count($chunk);
                }
            }
        }
    }

    /**
     * Prepare client data from contact
     */
    private function prepareClientData(array $contactData): array
    {
        $name = $contactData['name'] ?? 'Unknown';
        $email = $contactData['email'] ?? null;
        $phone = $contactData['phone_number'] ?? null;

        // Extract first and last name
        $nameParts = explode(' ', $name, 2);
        $firstName = $nameParts[0] ?? 'Unknown';
        $lastName = $nameParts[1] ?? null;

        return [
            'chatwoot_id' => $contactData['id'],
            'account_id' => $contactData['account_id'] ?? null,
            'identifier' => $contactData['identifier'] ?? null,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'avatar_url' => $contactData['thumbnail'] ?? $contactData['avatar_url'] ?? null,
            'additional_attributes' => !empty($contactData['additional_attributes'])
                ? json_encode($contactData['additional_attributes'])
                : null,
            'custom_attributes' => !empty($contactData['custom_attributes'])
                ? json_encode($contactData['custom_attributes'])
                : null,
            'contact_type' => $contactData['contact_type'] ?? 'general',
            'client_type' => 'chatwoot',
            'status' => 'active',
            'chatwoot_created_at' => isset($contactData['created_at'])
                ? Carbon::parse($contactData['created_at'])->utc()
                : null,
            'chatwoot_updated_at' => isset($contactData['updated_at'])
                ? Carbon::parse($contactData['updated_at'])->utc()
                : null,
        ];
    }

    public function getStats(): array
    {
        return $this->stats;
    }
}

