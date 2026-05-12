<?php

namespace App\Traits;

use App\Models\ChatwootConfiguration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

trait UsesChatwootConfiguration
{
    /**
     * Get the active Chatwoot configuration from database
     */
    protected function getChatwootConfig(): ?ChatwootConfiguration
    {
        $config = ChatwootConfiguration::getActiveConfig();

        if (!$config || !$config->isValid()) {
            Log::warning('No valid Chatwoot configuration found', [
                'class' => static::class,
                'method' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2)[1]['function'] ?? 'unknown'
            ]);
            return null;
        }

        return $config;
    }

    /**
     * Get Chatwoot API base URL
     */
    protected function getChatwootApiBaseUrl(): ?string
    {
        $config = $this->getChatwootConfig();
        return $config?->getApiBaseUrl();
    }

    /**
     * Get Chatwoot host URL
     */
    protected function getChatwootHost(): ?string
    {
        $config = $this->getChatwootConfig();
        return $config?->chatwoot_host;
    }

    /**
     * Get Chatwoot account ID
     */
    protected function getChatwootAccountId(): ?string
    {
        $config = $this->getChatwootConfig();
        return $config?->chatwoot_account_id;
    }

    /**
     * Get Chatwoot email
     */
    protected function getChatwootEmail(): ?string
    {
        $config = $this->getChatwootConfig();
        return $config?->chatwoot_email;
    }

    /**
     * Get Chatwoot password
     */
    protected function getChatwootPassword(): ?string
    {
        $config = $this->getChatwootConfig();
        return $config?->chatwoot_password;
    }

    /**
     * Get Chatwoot API key
     */
    protected function getChatwootApiKey(): ?string
    {
        $config = $this->getChatwootConfig();
        return $config?->chatwoot_api_key;
    }

    /**
     * Get Chatwoot API version
     */
    protected function getChatwootApiVersion(): ?string
    {
        $config = $this->getChatwootConfig();
        return $config?->chatwoot_api_version ?? 'v1';
    }

    /**
     * Build Chatwoot API URL for specific endpoint
     */
    protected function buildChatwootApiUrl(string $endpoint): ?string
    {
        $baseUrl = $this->getChatwootApiBaseUrl();
        if (!$baseUrl) {
            return null;
        }

        return $baseUrl . '/' . ltrim($endpoint, '/');
    }

    /**
     * Get Chatwoot authentication headers
     */
    protected function getChatwootAuthHeaders(?string $bearerToken = null): ?array
    {
        $config = $this->getChatwootConfig();
        if (!$config) {
            return null;
        }

        $headers = [
            'Content-Type' => 'application/json',
            'API-Access-Token' => $config->chatwoot_api_key,
        ];

        if ($bearerToken) {
            $headers['Authorization'] = 'Bearer ' . $bearerToken;
        }

        return $headers;
    }

    /**
     * Check if Chatwoot configuration is available and valid
     */
    protected function hasChatwootConfig(): bool
    {
        return $this->getChatwootConfig() !== null;
    }

    /**
     * Authenticate with Chatwoot and get access token
     */
    protected function authenticateWithChatwoot(): ?string
    {
        try {
            $config = $this->getChatwootConfig();
            if (!$config) {
                return null;
            }

            // Check if we have a cached token
            $cacheKey = 'chatwoot_bearer_token';
            $cachedToken = Cache::get($cacheKey);

            if ($cachedToken) {
                Log::info('Using cached Chatwoot bearer token');
                return $cachedToken;
            }

            Log::info('Attempting Chatwoot authentication', [
                'email' => $config->chatwoot_email,
                'host' => $config->chatwoot_host
            ]);

            // Retry logic for rate limiting
            $maxRetries = 3;
            $retryDelay = 2; // seconds

            for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
                $response = Http::post($config->chatwoot_host . '/auth/sign_in', [
                    'email' => $config->chatwoot_email,
                    'password' => $config->chatwoot_password,
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $accessToken = $data['data']['access_token'] ?? null;

                    if ($accessToken) {
                        // Cache the token for 30 minutes
                        Cache::put($cacheKey, $accessToken, now()->addMinutes(30));
                        return $accessToken;
                    }
                }

                // Handle rate limiting (429 status)
                if ($response->status() === 429) {
                    if ($attempt < $maxRetries) {
                        Log::warning('Rate limited, retrying in ' . $retryDelay . ' seconds');
                        sleep($retryDelay);
                        $retryDelay *= 2; // Exponential backoff
                        continue;
                    }
                }

                if ($attempt < $maxRetries) {
                    sleep(1); // Brief delay before retry
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Chatwoot authentication error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Create a contact in Chatwoot
     */
    protected function createChatwootContact(array $contactData): ?array
    {
        try {
            $token = $this->authenticateWithChatwoot();
            if (!$token) {
                Log::error('Failed to authenticate with Chatwoot for contact creation');
                return null;
            }

            $url = $this->buildChatwootApiUrl('contacts');
            if (!$url) {
                Log::error('Failed to build Chatwoot API URL for contact creation');
                return null;
            }

            $headers = $this->getChatwootAuthHeaders($token);
            if (!$headers) {
                Log::error('Failed to get Chatwoot auth headers for contact creation');
                return null;
            }

            // Prepare contact data for Chatwoot API
            $chatwootContactData = $this->prepareChatwootContactData($contactData);

            Log::info('Creating contact in Chatwoot', [
                'url' => $url,
                'data' => $chatwootContactData
            ]);

            $response = Http::withHeaders($headers)->post($url, $chatwootContactData);

            if ($response->successful()) {
                $responseData = $response->json();
                Log::info('Contact created successfully in Chatwoot', [
                    'response_structure' => array_keys($responseData),
                    'contact_id' => $responseData['payload']['id'] ?? $responseData['data']['id'] ?? $responseData['id'] ?? 'unknown',
                    'full_response' => $responseData
                ]);
                return $responseData;
            }

            Log::error('Failed to create contact in Chatwoot', [
                'status' => $response->status(),
                'response' => $response->body()
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('Error creating contact in Chatwoot: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Update a contact in Chatwoot
     */
    protected function updateChatwootContact(int $chatwootContactId, array $contactData): ?array
    {
        try {
            $token = $this->authenticateWithChatwoot();
            if (!$token) {
                Log::error('Failed to authenticate with Chatwoot for contact update');
                return null;
            }

            $url = $this->buildChatwootApiUrl("contacts/{$chatwootContactId}");
            if (!$url) {
                Log::error('Failed to build Chatwoot API URL for contact update');
                return null;
            }

            $headers = $this->getChatwootAuthHeaders($token);
            if (!$headers) {
                Log::error('Failed to get Chatwoot auth headers for contact update');
                return null;
            }

            // Prepare contact data for Chatwoot API
            $chatwootContactData = $this->prepareChatwootContactData($contactData);

            Log::info('Updating contact in Chatwoot', [
                'contact_id' => $chatwootContactId,
                'url' => $url,
                'data' => $chatwootContactData
            ]);

            $response = Http::withHeaders($headers)->patch($url, $chatwootContactData);

            if ($response->successful()) {
                $responseData = $response->json();
                Log::info('Contact updated successfully in Chatwoot', [
                    'contact_id' => $chatwootContactId,
                    'response_structure' => array_keys($responseData),
                    'full_response' => $responseData
                ]);
                return $responseData;
            }

            Log::error('Failed to update contact in Chatwoot', [
                'contact_id' => $chatwootContactId,
                'status' => $response->status(),
                'response' => $response->body()
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('Error updating contact in Chatwoot: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Prepare contact data for Chatwoot API format
     */
    protected function prepareChatwootContactData(array $clientData): array
    {
        $chatwootData = [];

        // Name is required - ensure we have one
        if (isset($clientData['name']) && !empty(trim($clientData['name']))) {
            $chatwootData['name'] = trim($clientData['name']);
        } elseif (isset($clientData['first_name']) || isset($clientData['last_name'])) {
            $name = trim(($clientData['first_name'] ?? '') . ' ' . ($clientData['last_name'] ?? ''));
            if (!empty($name)) {
                $chatwootData['name'] = $name;
            }
        }

        // If we still don't have a name, use email or generate one
        if (empty($chatwootData['name'])) {
            if (isset($clientData['email']) && !empty($clientData['email'])) {
                $chatwootData['name'] = explode('@', $clientData['email'])[0];
            } else {
                $chatwootData['name'] = 'Contact ' . time();
            }
        }

        // Optional fields - only add if they have valid values
        if (isset($clientData['email']) && !empty(trim($clientData['email'])) && filter_var($clientData['email'], FILTER_VALIDATE_EMAIL)) {
            $chatwootData['email'] = trim($clientData['email']);
        }

        if (isset($clientData['phone']) && !empty(trim($clientData['phone']))) {
            $formattedPhone = $this->formatPhoneNumberE164($clientData['phone']);
            if ($formattedPhone) {
                $chatwootData['phone_number'] = $formattedPhone;
            }
        }

        if (isset($clientData['identifier']) && !empty(trim($clientData['identifier']))) {
            $chatwootData['identifier'] = trim($clientData['identifier']);
        }

        if (isset($clientData['avatar_url']) && !empty(trim($clientData['avatar_url']))) {
            $chatwootData['avatar_url'] = trim($clientData['avatar_url']);
        }

        // Custom attributes
        $customAttributes = [];

        if (isset($clientData['first_name']) && !empty(trim($clientData['first_name']))) {
            $customAttributes['first_name'] = trim($clientData['first_name']);
        }

        if (isset($clientData['last_name']) && !empty(trim($clientData['last_name']))) {
            $customAttributes['last_name'] = trim($clientData['last_name']);
        }

        if (isset($clientData['contact_type']) && !empty(trim($clientData['contact_type']))) {
            $customAttributes['contact_type'] = trim($clientData['contact_type']);
        }

        if (isset($clientData['client_type']) && !empty(trim($clientData['client_type']))) {
            $customAttributes['client_type'] = trim($clientData['client_type']);
        }

        if (isset($clientData['status']) && !empty(trim($clientData['status']))) {
            $customAttributes['status'] = trim($clientData['status']);
        }

        if (isset($clientData['is_ai_active'])) {
            $customAttributes['is_ai_active'] = (bool) $clientData['is_ai_active'];
        }

        // Merge any existing custom attributes
        if (isset($clientData['custom_attributes']) && is_array($clientData['custom_attributes'])) {
            $customAttributes = array_merge($customAttributes, $clientData['custom_attributes']);
        }

        if (!empty($customAttributes)) {
            $chatwootData['custom_attributes'] = $customAttributes;
        }

        // Additional attributes
        if (isset($clientData['additional_attributes']) && is_array($clientData['additional_attributes']) && !empty($clientData['additional_attributes'])) {
            $chatwootData['additional_attributes'] = $clientData['additional_attributes'];
        }

        Log::info('Prepared Chatwoot contact data', [
            'original_data' => $clientData,
            'chatwoot_data' => $chatwootData
        ]);

        return $chatwootData;
    }

    /**
     * Sync client with Chatwoot (create or update)
     */
    protected function syncClientWithChatwoot(array $clientData, ?int $chatwootContactId = null): ?array
    {
        if ($chatwootContactId) {
            return $this->updateChatwootContact($chatwootContactId, $clientData);
        } else {
            return $this->createChatwootContact($clientData);
        }
    }

    /**
     * Format phone number to E.164 format for Chatwoot API
     */
    protected function formatPhoneNumberE164(?string $phoneNumber): ?string
    {
        if (empty($phoneNumber)) {
            return null;
        }

        // Remove all non-digit characters
        $cleanNumber = preg_replace('/[^0-9]/', '', $phoneNumber);

        if (empty($cleanNumber)) {
            return null;
        }

        // If the number doesn't start with +, add country code
        if (!str_starts_with($phoneNumber, '+')) {
            // If number starts with 1 and is 11 digits, assume US/Canada
            if (str_starts_with($cleanNumber, '1') && strlen($cleanNumber) === 11) {
                return '+' . $cleanNumber;
            }
            // If number is 10 digits, assume US/Canada and add +1
            elseif (strlen($cleanNumber) === 10) {
                return '+1' . $cleanNumber;
            }
            // If number starts with 91 and is 12 digits, assume India
            elseif (str_starts_with($cleanNumber, '91') && strlen($cleanNumber) === 12) {
                return '+' . $cleanNumber;
            }
            // If number is 10 digits and doesn't start with 1, could be Indian mobile without country code
            elseif (strlen($cleanNumber) === 10 && !str_starts_with($cleanNumber, '1')) {
                // Indian mobile numbers start with 6,7,8,9
                if (in_array($cleanNumber[0], ['6', '7', '8', '9'])) {
                    return '+91' . $cleanNumber;
                } else {
                    return '+1' . $cleanNumber; // Default to US
                }
            }
            // For other cases, try to add a default country code (US +1)
            else {
                return '+1' . $cleanNumber;
            }
        }

        // If it already starts with +, validate and return
        if (str_starts_with($phoneNumber, '+')) {
            $cleanWithPlus = '+' . preg_replace('/[^0-9]/', '', substr($phoneNumber, 1));

            // Basic validation: E.164 should be 7-15 digits after the +
            $digitsOnly = substr($cleanWithPlus, 1);
            if (strlen($digitsOnly) >= 7 && strlen($digitsOnly) <= 15) {
                return $cleanWithPlus;
            }
        }

        // If we can't format it properly, return null to avoid API errors
        Log::warning('Could not format phone number to E.164 format', [
            'original' => $phoneNumber,
            'cleaned' => $cleanNumber
        ]);

        return null;
    }
}
