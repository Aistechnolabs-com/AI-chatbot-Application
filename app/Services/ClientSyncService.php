<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\Client;
use App\Traits\UsesChatwootConfiguration;
use App\Traits\SanitizesUtf8;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Services\PhoneParser;
use App\Services\LeadIdService;
use App\Models\General;

class ClientSyncService
{
    use UsesChatwootConfiguration, SanitizesUtf8;
    /**
     * Synchronize or create a client from Chatwoot contact data
     * 
     * @param array $contactData Contact data from Chatwoot
     * @param int|null $inboxId Optional Chatwoot inbox ID to determine company_id
     * @return Client|null
     */
    public function syncClientFromChatwootData(array $contactData, ?int $inboxId = null): ?Client
    {
        try {
            return DB::transaction(function () use ($contactData, $inboxId) {
                // If contact data doesn't have a proper name, try to fetch from Chatwoot API
                if (empty($contactData['name']) ||
                    str_contains($contactData['name'], 'Client ') ||
                    str_contains($contactData['name'], 'Contact #') ||
                    $contactData['name'] === 'Unknown Contact') {

                    $freshContactData = $this->fetchContactFromChatwootAPI($contactData['id']);
                    if ($freshContactData) {
                        // Merge fresh data with existing data, preferring fresh data
                        $contactData = array_merge($contactData, $freshContactData);

                        Log::info('Fetched fresh contact data from Chatwoot API', [
                            'chatwoot_contact_id' => $contactData['id'],
                            'name' => $contactData['name'] ?? 'No name'
                        ]);
                    }
                }

                // Check if client already exists by chatwoot_id
                $existingClient = Client::where('chatwoot_id', $contactData['id'])->first();

                if ($existingClient) {
                    // Update existing client (and add company_id/lead_id if missing)
                    $updatedClient = $this->updateClientFromChatwootData($existingClient, $contactData);
                    $this->ensureClientHasCompanyAndLeadId($updatedClient, $inboxId);
                    return $updatedClient;
                }

                // Try to find existing client by email or phone
                $existingClient = $this->findExistingClientByChatwootData($contactData);

                if ($existingClient) {
                    // Link existing client to this Chatwoot contact
                    $updatedClient = $this->updateClientFromChatwootData($existingClient, $contactData);
                    $this->ensureClientHasCompanyAndLeadId($updatedClient, $inboxId);

                    Log::info('Linked existing client to Chatwoot contact', [
                        'client_id' => $updatedClient->id,
                        'chatwoot_contact_id' => $contactData['id']
                    ]);

                    return $updatedClient;
                }

                // Create new client from contact data
                $newClient = $this->createClientFromChatwootData($contactData, $inboxId);
                $this->ensureClientHasCompanyAndLeadId($newClient, $inboxId);
                return $newClient;
            });
        } catch (\Exception $e) {
            Log::error('Error syncing client from Chatwoot data', [
                'chatwoot_contact_id' => $contactData['id'] ?? 'unknown',
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Find existing client by email or phone from Chatwoot data
     */
    private function findExistingClientByChatwootData(array $contactData): ?Client
    {
        $email = $contactData['email'] ?? null;
        $phone = $contactData['phone_number'] ?? $contactData['phone'] ?? null;

        // Try to find by email first
        if ($email) {
            $client = Client::where('email', $email)->first();
            if ($client) {
                return $client;
            }
        }

        // Try to find by phone number
        if ($phone) {
            $client = Client::where('phone', $phone)->first();
            if ($client) {
                return $client;
            }

            // Also try cleaned phone number
            $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
            if ($cleanPhone) {
                $client = Client::where('phone', 'LIKE', '%' . $cleanPhone . '%')->first();
                if ($client) {
                    return $client;
                }
            }
        }

        return null;
    }

    /**
     * Create a new client from Chatwoot contact data
     */
    private function createClientFromChatwootData(array $contactData, ?int $inboxId = null): Client
    {
        $names = $this->parseContactName($contactData['name'] ?? null);

        // Generate email if not provided
        $email = $contactData['email'] ?? null;
        // if (empty($email)) {
        //     $phone = $contactData['phone_number'] ?? $contactData['phone'] ?? null;
        //     if ($phone) {
        //         $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
        //         $email = 'chatwoot_' . $cleanPhone . '@generated.local';
        //     } else {
        //         $email = 'chatwoot_contact_' . $contactData['id'] . '@generated.local';
        //     }
        // }

        // Parse phone number to extract country code and phone
        $rawPhone = $contactData['phone_number'] ?? $contactData['phone'] ?? null;
        $phoneResult = PhoneParser::parse($rawPhone);

        // Get company_id, department_id, and lead_id from channel using LeadIdService
        $companyId = null;
        $departmentId = null;
        $leadId = null;
        
        if ($inboxId) {
            $channel = Channel::where('chatwoot_inbox_id', $inboxId)->first();
            if ($channel) {
                $companyId = $channel->company_id;
                
                $leadIdService = new LeadIdService();
                $departmentId = $leadIdService->getDepartmentIdFromChannel($channel);
                $leadId = $leadIdService->generateLeadIdFromChannel($channel);
            }
        }

        $client = Client::create([
            'first_name' => $this->sanitizeUtf8($names['first_name']),
            'last_name' => $this->sanitizeUtf8($names['last_name']),
            'name' => $this->sanitizeUtf8($contactData['name'] ?? null),
            'email' => $this->sanitizeUtf8($email),
            'phone' => $this->sanitizeUtf8($phoneResult['national_number'] ?? $phoneResult['phone']),
            'country_code_id' => $phoneResult['country_code_id'],
            'status' => 'active',
            'is_ai_active' => General::getGlobalAIStatus(), // Respect Global AI setting
            'ai_followup' => true, // Default to AI followup for Chatwoot clients
            'client_type' => 'chatwoot',
            'chatwoot_id' => $contactData['id'],
            'account_id' => $this->getChatwootAccountId() ?? 1,
            'identifier' => $this->sanitizeUtf8($contactData['identifier'] ?? null),
            'avatar_url' => $this->sanitizeUtf8($contactData['thumbnail'] ?? $contactData['avatar_url'] ?? null),
            'additional_attributes' => $contactData['additional_attributes'] ?? [],
            'custom_attributes' => $contactData['custom_attributes'] ?? [],
            'contact_type' => $this->determineContactType($contactData),
            'chatwoot_created_at' => isset($contactData['created_at']) ?
                \Carbon\Carbon::createFromTimestamp($contactData['created_at']) : now(),
            'chatwoot_updated_at' => isset($contactData['updated_at']) ?
                \Carbon\Carbon::createFromTimestamp($contactData['updated_at']) :
                (isset($contactData['created_at']) ? \Carbon\Carbon::createFromTimestamp($contactData['created_at']) : now()),
            'notes' => 'Auto-created from Chatwoot contact ID: ' . $contactData['id'],
            'company_id' => $companyId,
            'department_id' => $departmentId,
            'lead_id' => $leadId,
        ]);

        Log::info('Created new client from Chatwoot contact', [
            'client_id' => $client->id,
            'chatwoot_contact_id' => $contactData['id'],
            'company_id' => $companyId,
            'department_id' => $departmentId,
            'lead_id' => $leadId,
        ]);

        return $client;
    }

    /**
     * Update existing client with Chatwoot contact data
     */
    private function updateClientFromChatwootData(Client $client, array $contactData): Client
    {
        $names = $this->parseContactName($contactData['name'] ?? null);

        // Parse phone number to extract country code and phone
        $rawPhone = $contactData['phone_number'] ?? $contactData['phone'] ?? null;
        $phoneResult = PhoneParser::parse($rawPhone);

        $updateData = [
            'first_name' => $this->sanitizeUtf8($names['first_name']) ?: $client->first_name,
            'last_name' => $this->sanitizeUtf8($names['last_name']) ?: $client->last_name,
            'name' => $this->sanitizeUtf8($contactData['name'] ?? $client->name),
            'email' => $this->sanitizeUtf8($contactData['email'] ?? $client->email),
            'client_type' => 'chatwoot', // Ensure it's marked as Chatwoot client
            'chatwoot_id' => $contactData['id'],
            'account_id' => $this->getChatwootAccountId() ?? 1,
            'identifier' => $this->sanitizeUtf8($contactData['identifier'] ?? $client->identifier),
            'avatar_url' => $this->sanitizeUtf8($contactData['thumbnail'] ?? $contactData['avatar_url'] ?? $client->avatar_url),
            'additional_attributes' => $contactData['additional_attributes'] ?? $client->additional_attributes,
            'custom_attributes' => $contactData['custom_attributes'] ?? $client->custom_attributes,
            'contact_type' => $this->determineContactType($contactData),
            'chatwoot_created_at' => isset($contactData['created_at']) ?
                \Carbon\Carbon::createFromTimestamp($contactData['created_at']) : $client->chatwoot_created_at,
            'chatwoot_updated_at' => isset($contactData['updated_at']) ?
                \Carbon\Carbon::createFromTimestamp($contactData['updated_at']) :
                (isset($contactData['created_at']) ? \Carbon\Carbon::createFromTimestamp($contactData['created_at']) : $client->chatwoot_updated_at),
        ];

        // Only update phone and country_code_id if we have a valid phone number
        if ($rawPhone) {
            $updateData['phone'] = $this->sanitizeUtf8($phoneResult['national_number'] ?? $phoneResult['phone']);
            $updateData['country_code_id'] = $phoneResult['country_code_id'];
        }

        $client->update($updateData);

        Log::info('Updated client from Chatwoot contact', [
            'client_id' => $client->id,
            'chatwoot_contact_id' => $contactData['id']
        ]);

        return $client;
    }

    /**
     * Determine contact type based on data
     */
    private function determineContactType(array $contactData): string
    {
        // Check if custom attributes or additional attributes specify type
        if (isset($contactData['custom_attributes']['contact_type'])) {
            return $contactData['custom_attributes']['contact_type'];
        }

        if (isset($contactData['additional_attributes']['contact_type'])) {
            return $contactData['additional_attributes']['contact_type'];
        }

        // Simple heuristic based on available data
        if (!empty($contactData['email']) || !empty($contactData['phone_number']) || !empty($contactData['phone'])) {
            return 'lead';
        }

        return 'visitor';
    }

    /**
     * Parse contact name into first and last name
     */
    private function parseContactName(?string $fullName): array
    {
        if (empty($fullName)) {
            return ['first_name' => 'Unknown', 'last_name' => 'Contact'];
        }

        $nameParts = explode(' ', trim($fullName), 2);

        return [
            'first_name' => $nameParts[0] ?? 'Unknown',
            'last_name' => $nameParts[1] ?? ''
        ];
    }

    /**
     * Fetch contact data from Chatwoot API
     */
    private function fetchContactFromChatwootAPI(int $contactId): ?array
    {
        try {
            $config = $this->getChatwootConfig();
            if (!$config) {
                Log::warning('No valid Chatwoot configuration found for contact fetch');
                return null;
            }

            $url = $config->getApiBaseUrl() . "/contacts/{$contactId}";

            $response = Http::withHeaders([
                'api_access_token' => $config->chatwoot_api_key,
                'Content-Type' => 'application/json',
            ])->timeout(10)->get($url);

            if ($response->successful()) {
                $data = $response->json();
                $contactData = $data['payload'] ?? $data;

                Log::info('Successfully fetched contact from Chatwoot API', [
                    'contact_id' => $contactId,
                    'name' => $contactData['name'] ?? 'No name'
                ]);

                return $contactData;
            } else {
                Log::warning('Failed to fetch contact from Chatwoot API', [
                    'contact_id' => $contactId,
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);
                return null;
            }
        } catch (\Exception $e) {
            Log::error('Error fetching contact from Chatwoot API: ' . $e->getMessage(), [
                'contact_id' => $contactId
            ]);
            return null;
        }
    }

    /**
     * Sync clients for all Chatwoot clients (updated method)
     */
    public function syncAllChatwootClients(): array
    {
        $stats = [
            'processed' => 0,
            'updated' => 0,
            'errors' => 0
        ];

        // This method would need to be called with actual Chatwoot data
        // For now, it's a placeholder that could be used with API data

        Log::info('Chatwoot client sync completed', $stats);

        return $stats;
    }

    /**
     * Get company_id from Chatwoot inbox_id
     */
    private function getCompanyIdFromInbox(?int $inboxId): ?int
    {
        if (!$inboxId) {
            return null;
        }

        $channel = \App\Models\Channel::where('chatwoot_inbox_id', $inboxId)->first();
        return $channel?->company_id;
    }

    // Lead ID generation moved to LeadIdService for department-based generation

    /**
     * Ensure client has department_id and lead_id
     * Checks conversations if inbox_id not provided
     */
    private function ensureClientHasCompanyAndLeadId(Client $client, ?int $inboxId = null): void
    {
        // If client already has lead_id, skip
        if ($client->lead_id) {
            return;
        }

        $leadIdService = new LeadIdService();
        $channel = null;

        // Try to get channel from inbox_id if provided
        if ($inboxId) {
            $channel = Channel::where('chatwoot_inbox_id', $inboxId)->first();
        }

        // If still no channel, try to get from client's conversations
        if (!$channel) {
            $conversation = \App\Models\Conversation::where('clients_id', $client->id)
                ->whereNotNull('channel_id')
                ->with('channel')
                ->latest('last_activity_at')
                ->first();

            if ($conversation && $conversation->channel) {
                $channel = $conversation->channel;
            }
        }

        // If we found a channel, get department and generate lead_id
        if ($channel) {
            $departmentId = $leadIdService->getDepartmentIdFromChannel($channel);
            $leadId = $leadIdService->generateLeadIdFromChannel($channel);
            
            $updateData = [];
            if (!$client->company_id && $channel->company_id) {
                $updateData['company_id'] = $channel->company_id;
            }
            if (!$client->department_id && $departmentId) {
                $updateData['department_id'] = $departmentId;
            }
            if (!$client->lead_id && $leadId) {
                $updateData['lead_id'] = $leadId;
            }

            if (!empty($updateData)) {
                $client->update($updateData);
                
                Log::info('Updated client with department_id and lead_id', [
                    'client_id' => $client->id,
                    'company_id' => $updateData['company_id'] ?? $client->company_id,
                    'department_id' => $updateData['department_id'] ?? $client->department_id,
                    'lead_id' => $updateData['lead_id'] ?? $client->lead_id,
                    'source' => $inboxId ? 'inbox_id' : 'conversation',
                ]);
            }
        }
    }
}
