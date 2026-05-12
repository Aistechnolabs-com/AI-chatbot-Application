<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\Conversation;
use App\Models\GroupParticipant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GroupManagementService
{
    public function __construct(
        protected PeriskopeGroupService $groupService,
        protected PeriskopeService $periskopeService
    ) {}

    /**
     * Check if the org phone number is an admin in the group.
     */
    public function isOrgAdminInGroup(Conversation $conversation): bool
    {
        if (!$conversation->is_group_chat) {
            return false;
        }

        $channel = $conversation->channel;
        if (!$channel) {
            return false;
        }

        $orgPhone = $this->groupService->getOrgPhoneForChannel($channel);
        if (!$orgPhone) {
            return false;
        }

        // Check if the org phone is an admin in the group
        $orgParticipant = GroupParticipant::where('conversation_id', $conversation->id)
            ->where(function ($query) use ($orgPhone) {
                $query->where('participant_phone', $orgPhone)
                      ->orWhere('participant_phone', str_replace(['@c.us', '@s.whatsapp.net'], '', $orgPhone))
                      ->orWhere('participant_phone', str_replace(['@c.us', '@s.whatsapp.net'], '', $orgPhone) . '@c.us');
            })
            ->first();

        return $orgParticipant && $orgParticipant->is_admin && $orgParticipant->is_active;
    }

    /**
     * Add a participant to the group via Periskope API.
     */
    public function addParticipantToGroup(Conversation $conversation, string $participantPhone): array
    {
        // 1. Validate phone number format
        if (!$this->validatePhoneNumber($participantPhone)) {
            return [
                'success' => false,
                'error' => 'Invalid phone number format. Please use international format (e.g., +1234567890).'
            ];
        }

        // 2. Format phone number for API
        $formattedPhone = $this->formatPhoneNumber($participantPhone);
        $cleanPhone = str_replace(['@c.us', '@s.whatsapp.net'], '', $formattedPhone);

        // 3. Check if participant already exists and is active
        $existingParticipant = GroupParticipant::where('conversation_id', $conversation->id)
            ->where(function ($query) use ($formattedPhone, $cleanPhone) {
                $query->where('participant_phone', $formattedPhone)
                      ->orWhere('participant_phone', $cleanPhone)
                      ->orWhere('participant_phone', $cleanPhone . '@c.us');
            })
            ->where('is_active', true)
            ->first();

        if ($existingParticipant) {
            return [
                'success' => false,
                'error' => 'Participant already exists in the group'
            ];
        }

        // 4. Check if org phone is admin
        if (!$this->isOrgAdminInGroup($conversation)) {
            return [
                'success' => false,
                'error' => 'Current Periskope number is not an admin in this group'
            ];
        }

        // 5. Try to fetch contact name from Periskope (optional)
        $channel = $conversation->channel;
        $contactName = $this->fetchPeriskopeContactName($formattedPhone, $channel);
        
        // If we can't fetch a name, we still proceed with addition
        if ($contactName === false) {
            $contactName = null;
        }

        // Prepare the API call to add participant
        $account = $this->periskopeService->getAccountForChannel($channel);
        $apiToken = $account['api_key'] ?? null;
        
        $headers = $this->getPeriskopeHeaders($channel);
        $baseUrl = $this->periskopeService->getBaseUrl($channel);

        // Try different API endpoints for adding participants
        $encodedGroupId = urlencode($conversation->group_id);
        $endpoints = [
            $baseUrl . '/v1/chats/' . $encodedGroupId . '/participants',
            $baseUrl . '/chats/' . $encodedGroupId . '/participants',
            $baseUrl . '/v1/chats/' . $encodedGroupId . '/add',
        ];

        $payload = [
            'participants' => [$formattedPhone],
        ];

        foreach ($endpoints as $endpoint) {
            try {
                $response = Http::withHeaders($headers)->post($endpoint, $payload);

                if ($response->successful()) {
                    $responseData = $response->json();
                    
                    // Sync the participant to the database
                    // Sync to database with fetched name
                    $this->syncParticipantToDatabase($conversation, $formattedPhone, false, $contactName ?: null);
                    
                    Log::info('Successfully added participant to group via Periskope API', [
                        'conversation_id' => $conversation->id,
                        'group_id' => $conversation->group_id,
                        'participant_phone' => $formattedPhone,
                        'endpoint' => $endpoint,
                        'response' => $response->json() // Log the response data
                    ]);

                    return [
                        'success' => true,
                        'message' => 'Participant added successfully',
                        'participant_name' => $contactName ?: $cleanPhone
                    ];
                } else {
                    Log::debug('Failed to add participant to group via Periskope API endpoint', [
                        'conversation_id' => $conversation->id,
                        'group_id' => $conversation->group_id,
                        'participant_phone' => $formattedPhone,
                        'endpoint' => $endpoint,
                        'response_status' => $response->status(),
                        'response_body' => $response->body()
                    ]);
                }
            } catch (\Exception $e) {
                Log::debug('Exception while adding participant to group via Periskope API endpoint', [
                    'conversation_id' => $conversation->id,
                    'group_id' => $conversation->group_id,
                    'participant_phone' => $formattedPhone,
                    'endpoint' => $endpoint,
                    'exception' => $e->getMessage()
                ]);
            }
        }

        // If all endpoints failed, log the error and return failure
        Log::error('Failed to add participant to group via all Periskope API endpoints', [
            'conversation_id' => $conversation->id,
            'group_id' => $conversation->group_id,
            'participant_phone' => $formattedPhone,
            'attempted_endpoints' => $endpoints
        ]);

        return [
            'success' => false,
            'error' => 'Failed to add participant to group via Periskope API. The functionality may not be supported or the API endpoints are not available.'
        ];
    }

    /**
     * Remove a participant from the group via Periskope API.
     */
    public function removeParticipantFromGroup(Conversation $conversation, string $participantPhone): array
    {
        if (!$this->isOrgAdminInGroup($conversation)) {
            return [
                'success' => false,
                'error' => 'Current Periskope number is not an admin in this group'
            ];
        }

        // Prepare the API call to remove participant
        $channel = $conversation->channel;
        $account = $this->periskopeService->getAccountForChannel($channel);
        $apiToken = $account['api_key'] ?? null;
        
        if (!$apiToken) {
            return [
                'success' => false,
                'error' => 'Periskope account not found for channel'
            ];
        }

        $headers = $this->getPeriskopeHeaders($channel);
        $baseUrl = $this->periskopeService->getBaseUrl($channel);

        // Ensure phone number is in correct format
        $formattedPhone = $this->formatPhoneNumber($participantPhone);

        // Try different API endpoints for removing participants
        $encodedGroupId = urlencode($conversation->group_id);
        $endpoints = [
            $baseUrl . '/v1/chats/' . $encodedGroupId . '/remove',
            $baseUrl . '/chats/' . $encodedGroupId . '/remove',
        ];

        $payload = [
            'participants' => [$formattedPhone],
        ];

        foreach ($endpoints as $endpoint) {
            try {
                // Use POST method for removing participants
                $response = Http::withHeaders($headers)->post($endpoint, $payload);

                if ($response->successful()) {
                    $responseData = $response->json();
                    
                    // Mark the participant as inactive in the database
                    $this->markParticipantAsRemoved($conversation, $formattedPhone);
                    
                    Log::info('Successfully removed participant from group via Periskope API', [
                        'conversation_id' => $conversation->id,
                        'group_id' => $conversation->group_id,
                        'participant_phone' => $formattedPhone,
                        'endpoint' => $endpoint,
                        'response' => $responseData
                    ]);

                    return [
                        'success' => true,
                        'message' => 'Participant removed successfully',
                        'data' => $responseData
                    ];
                } else {
                    Log::debug('Failed to remove participant from group via Periskope API endpoint', [
                        'conversation_id' => $conversation->id,
                        'group_id' => $conversation->group_id,
                        'participant_phone' => $formattedPhone,
                        'endpoint' => $endpoint,
                        'response_status' => $response->status(),
                        'response_body' => $response->body()
                    ]);
                }
            } catch (\Exception $e) {
                Log::debug('Exception while removing participant from group via Periskope API endpoint', [
                    'conversation_id' => $conversation->id,
                    'group_id' => $conversation->group_id,
                    'participant_phone' => $formattedPhone,
                    'endpoint' => $endpoint,
                    'exception' => $e->getMessage()
                ]);
            }
        }

        // If all endpoints failed, log the error and return failure
        Log::error('Failed to remove participant from group via all Periskope API endpoints', [
            'conversation_id' => $conversation->id,
            'group_id' => $conversation->group_id,
            'participant_phone' => $formattedPhone,
            'attempted_endpoints' => $endpoints
        ]);

        return [
            'success' => false,
            'error' => 'Failed to remove participant from group via Periskope API. The functionality may not be supported or the API endpoints are not available.'
        ];
    }

    /**
     * Promote a participant to admin via Periskope API.
     */
    public function promoteParticipantToAdmin(Conversation $conversation, string $participantPhone): array
    {
        if (!$this->isOrgAdminInGroup($conversation)) {
            return [
                'success' => false,
                'error' => 'Current Periskope number is not an admin in this group'
            ];
        }

        // Prepare the API call to promote participant to admin
        $channel = $conversation->channel;
        $account = $this->periskopeService->getAccountForChannel($channel);
        $apiToken = $account['api_key'] ?? null;
        
        if (!$apiToken) {
            return [
                'success' => false,
                'error' => 'Periskope account not found for channel'
            ];
        }

        $headers = $this->getPeriskopeHeaders($channel);
        $baseUrl = $this->periskopeService->getBaseUrl($channel);

        // Ensure phone number is in correct format
        $formattedPhone = $this->formatPhoneNumber($participantPhone);

        // Try different API endpoints for promoting participants
        // According to API documentation: https://api.periskope.app/v1/chats/:chat_id/promote
        $encodedGroupId = urlencode($conversation->group_id);
        $endpoints = [
            $baseUrl . '/v1/chats/' . $encodedGroupId . '/promote',
            $baseUrl . '/chats/' . $encodedGroupId . '/promote',
            $baseUrl . '/v1/promoteParticipant',
            $baseUrl . '/promoteParticipant',
            'https://api.periskope.app/v1/chats/' . $encodedGroupId . '/promote',
        ];

        $payload = [
            'participants' => [$formattedPhone],
        ];

        foreach ($endpoints as $endpoint) {
            try {
                // Use POST method for promoting participants
                $response = Http::withHeaders($headers)->post($endpoint, $payload);

                if ($response->successful()) {
                    $responseData = $response->json();
                    
                    // Update the participant's admin status in the database
                    $this->updateParticipantAdminStatus($conversation, $formattedPhone, true);
                    
                    Log::info('Successfully promoted participant to admin via Periskope API', [
                        'conversation_id' => $conversation->id,
                        'group_id' => $conversation->group_id,
                        'participant_phone' => $formattedPhone,
                        'endpoint' => $endpoint,
                        'response' => $responseData
                    ]);

                    return [
                        'success' => true,
                        'message' => 'Participant promoted to admin successfully',
                        'data' => $responseData
                    ];
                } else {
                    Log::debug('Failed to promote participant to admin via Periskope API endpoint', [
                        'conversation_id' => $conversation->id,
                        'group_id' => $conversation->group_id,
                        'participant_phone' => $formattedPhone,
                        'endpoint' => $endpoint,
                        'response_status' => $response->status(),
                        'response_body' => $response->body()
                    ]);
                }
            } catch (\Exception $e) {
                Log::debug('Exception while promoting participant to admin via Periskope API endpoint', [
                    'conversation_id' => $conversation->id,
                    'group_id' => $conversation->group_id,
                    'participant_phone' => $formattedPhone,
                    'endpoint' => $endpoint,
                    'exception' => $e->getMessage()
                ]);
            }
        }

        // If all endpoints failed, log the error and return failure
        Log::error('Failed to promote participant to admin via all Periskope API endpoints', [
            'conversation_id' => $conversation->id,
            'group_id' => $conversation->group_id,
            'participant_phone' => $formattedPhone,
            'attempted_endpoints' => $endpoints
        ]);

        return [
            'success' => false,
            'error' => 'Failed to promote participant to admin via Periskope API. The functionality may not be supported or the API endpoints are not available.'
        ];
    }

    /**
     * Format phone number to the expected format for Periskope API.
     */
    public function formatPhoneNumber(string $phone): string
    {
        // Remove any existing suffixes and clean the phone number
        $cleanPhone = preg_replace('/[@].*/', '', $phone);
        $cleanPhone = preg_replace('/[^0-9]/', '', $cleanPhone);
        
        // If it starts with 00, replace with +
        if (str_starts_with($phone, '00')) {
            $cleanPhone = substr($cleanPhone, 2);
        }

        // Basic heuristic for US numbers if no country code is apparent
        if (strlen($cleanPhone) === 10 && !str_starts_with($phone, '+') && !str_starts_with($phone, '00')) {
            $cleanPhone = '1' . $cleanPhone;
        }
        
        // Add @c.us suffix if not present
        if (!str_ends_with($cleanPhone, '@c.us')) {
            $cleanPhone .= '@c.us';
        }
        
        return $cleanPhone;
    }

    /**
     * Validate phone number format.
     */
    public function validatePhoneNumber(string $phone): bool
    {
        // Basic international format validation: + followed by 7-15 digits
        // Or just digits if it's a 10-digit number (we'll assume US)
        $clean = preg_replace('/[^0-9+]/', '', $phone);
        
        if (str_starts_with($clean, '+')) {
            return preg_match('/^\+[1-9]\d{6,14}$/', $clean);
        }
        
        return preg_match('/^[1-9]\d{9,14}$/', $clean);
    }

    /**
     * Fetch contact name from Periskope API.
     * Returns string name if found, null if not found but valid, false if invalid/not on WhatsApp.
     */
    public function fetchPeriskopeContactName(string $formattedPhone, Channel $channel): string|null|bool
    {
        $account = $this->periskopeService->getAccountForChannel($channel);
        $apiToken = $account['api_key'] ?? null;
        if (!$apiToken) {
            return null;
        }

        $contactId = $formattedPhone;
        if (!str_contains($contactId, '@')) {
            $contactId .= '@c.us';
        }

        $url = 'https://api.periskope.app/v1/contacts/' . $contactId;

        try {
            $response = Http::withToken($apiToken)
                ->acceptJson()
                ->timeout(5)
                ->get($url);

            if ($response->status() === 404) {
                Log::warning('Periskope contact lookup: Number not found (404)', [
                    'contact_id' => $contactId,
                ]);
                return false; // Not on WhatsApp or not known
            }

            if (!$response->successful()) {
                Log::warning('Periskope contact lookup failed', [
                    'status' => $response->status(),
                    'contact_id' => $contactId,
                    'response' => $response->body()
                ]);
                return null; // API error, but don't block
            }

            $contactName = trim((string) $response->json('contact_name'));
            
            // Check if name is generic or empty
            if ($contactName === '' || in_array(strtolower($contactName), ['periskope contact', 'periskope', 'unknown'])) {
                return null;
            }

            return $contactName;
        } catch (\Exception $e) {
            Log::warning('Periskope contact lookup exception', [
                'contact_id' => $contactId,
                'error' => $e->getMessage(),
            ]);
            return null; // Exception, but don't block
        }
    }

    /**
     * Get Periskope API headers.
     */
    private function getPeriskopeHeaders(Channel $channel): array
    {
        $account = $this->periskopeService->getAccountForChannel($channel);
        if (!$account) {
            return [];
        }

        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $account['api_key'],
        ];

        if ($account['phone']) {
            $headers['x-phone'] = str_replace(['@c.us', '@s.whatsapp.net'], '', $account['phone']);
        }

        return $headers;
    }

    /**
     * Sync participant to the database after adding via API.
     */
    private function syncParticipantToDatabase(Conversation $conversation, string $phone, bool $isAdmin = false, ?string $name = null, string $status = 'active'): void
    {
        // If name is not provided, try to find it from existing clients
        $cleanPhone = str_replace(['@c.us', '@s.whatsapp.net'], '', $phone);
        $client = \App\Models\Client::where('phone', 'like', '%' . $cleanPhone)->first();
        
        if ($client) {
            if (!$name) {
                $name = $client->name ?: ($client->first_name . ' ' . $client->last_name);
            }
        } else {
            // Automatically create a new client record with this number
            $client = \App\Models\Client::create([
                'phone' => $cleanPhone,
                'name' => $name ?: $cleanPhone,
                'first_name' => $name ?: $cleanPhone,
                'status' => 'active',
                'client_type' => 'general',
                'is_ai_active' => false,
            ]);
            if (!$name) {
                $name = $client->name;
            }
        }

        $participant = GroupParticipant::updateOrCreate(
            [
                'conversation_id' => $conversation->id,
                'participant_phone' => $phone,
            ],
            [
                'participant_name' => $name,
                'is_admin' => $isAdmin,
                'is_internal' => false,
                'role' => $isAdmin ? 'admin' : 'member',
                'status' => $status,
                'is_active' => true,
                'joined_at' => now(),
            ]
        );

        Log::info('Participant synced to database after adding to group', [
            'conversation_id' => $conversation->id,
            'participant_phone' => $phone,
            'is_admin' => $isAdmin,
            'participant_id' => $participant->id
        ]);
    }

    /**
     * Mark participant as removed in the database after removing via API.
     */
    private function markParticipantAsRemoved(Conversation $conversation, string $phone): void
    {
        $participant = GroupParticipant::where('conversation_id', $conversation->id)
            ->where('participant_phone', $phone)
            ->first();

        if ($participant) {
            $participant->update([
                'is_active' => false,
                'left_at' => now(),
                'role' => 'removed',
            ]);

            Log::info('Participant marked as removed in database after API removal', [
                'conversation_id' => $conversation->id,
                'participant_phone' => $phone,
                'participant_id' => $participant->id
            ]);
        }
    }

    /**
     * Update participant's admin status in the database after promotion via API.
     */
    private function updateParticipantAdminStatus(Conversation $conversation, string $phone, bool $isAdmin): void
    {
        $participant = GroupParticipant::where('conversation_id', $conversation->id)
            ->where('participant_phone', $phone)
            ->first();

        if ($participant) {
            $participant->update([
                'is_admin' => $isAdmin,
                'role' => $isAdmin ? 'admin' : 'member',
            ]);

            Log::info('Participant admin status updated in database after API promotion', [
                'conversation_id' => $conversation->id,
                'participant_phone' => $phone,
                'is_admin' => $isAdmin,
                'participant_id' => $participant->id
            ]);
        }
    }

    /**
     * Demote a participant from admin via Periskope API.
     */
    public function demoteParticipantFromAdmin(Conversation $conversation, string $participantPhone): array
    {
        if (!$this->isOrgAdminInGroup($conversation)) {
            return [
                'success' => false,
                'error' => 'Current Periskope number is not an admin in this group'
            ];
        }

        // Prepare the API call to demote participant from admin
        $channel = $conversation->channel;
        $account = $this->periskopeService->getAccountForChannel($channel);
        $apiToken = $account['api_key'] ?? null;
        
        if (!$apiToken) {
            return [
                'success' => false,
                'error' => 'Periskope account not found for channel'
            ];
        }

        $headers = $this->getPeriskopeHeaders($channel);
        $baseUrl = $this->periskopeService->getBaseUrl($channel);
        // Ensure phone number is in correct format
        $formattedPhone = $this->formatPhoneNumber($participantPhone);

        // Try different API endpoints for demoting participants
        // Following the pattern of promote endpoint
        $encodedGroupId = urlencode($conversation->group_id);
        $endpoints = [
            $baseUrl . '/v1/chats/' . $encodedGroupId . '/demote',
            $baseUrl . '/chats/' . $encodedGroupId . '/demote',
            $baseUrl . '/v1/demoteParticipant',
            $baseUrl . '/demoteParticipant',
            'https://api.periskope.app/v1/chats/' . $encodedGroupId . '/demote',
        ];

        $payload = [
            'participants' => [$formattedPhone],
        ];

        foreach ($endpoints as $endpoint) {
            try {
                // Use POST method for demoting participants
                $response = Http::withHeaders($headers)->post($endpoint, $payload);

                if ($response->successful()) {
                    $responseData = $response->json();
                    
                    // Update the participant's admin status in the database
                    $this->updateParticipantAdminStatus($conversation, $formattedPhone, false);
                    
                    Log::info('Successfully demoted participant from admin via Periskope API', [
                        'conversation_id' => $conversation->id,
                        'group_id' => $conversation->group_id,
                        'participant_phone' => $formattedPhone,
                        'endpoint' => $endpoint,
                        'response' => $responseData
                    ]);

                    return [
                        'success' => true,
                        'message' => 'Participant demoted from admin successfully',
                        'data' => $responseData
                    ];
                } else {
                    Log::debug('Failed to demote participant from admin via Periskope API endpoint', [
                        'conversation_id' => $conversation->id,
                        'group_id' => $conversation->group_id,
                        'participant_phone' => $formattedPhone,
                        'endpoint' => $endpoint,
                        'response_status' => $response->status(),
                        'response_body' => $response->body()
                    ]);
                }
            } catch (\Exception $e) {
                Log::debug('Exception while demoting participant from admin via Periskope API endpoint', [
                    'conversation_id' => $conversation->id,
                    'group_id' => $conversation->group_id,
                    'participant_phone' => $formattedPhone,
                    'endpoint' => $endpoint,
                    'exception' => $e->getMessage()
                ]);
            }
        }

        // If all endpoints failed, log the error and return failure
        Log::error('Failed to demote participant from admin via all Periskope API endpoints', [
            'conversation_id' => $conversation->id,
            'group_id' => $conversation->group_id,
            'participant_phone' => $formattedPhone,
            'attempted_endpoints' => $endpoints
        ]);

        return [
            'success' => false,
            'error' => 'Failed to demote participant from admin via Periskope API. The functionality may not be supported or the API endpoints are not available.'
        ];
    }
}