<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChatwootConfiguration extends Model
{
    use HasFactory;

    protected $fillable = [
        'chatwoot_host',
        'chatwoot_api_host',
        'chatwoot_api_version',
        'chatwoot_account_id',
        'chatwoot_api_key',
        'chatwoot_email',
        'chatwoot_password',
        'is_active',
        'last_tested_at',
        'last_test_result',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_tested_at' => 'datetime',
    ];

    protected $hidden = [
        'chatwoot_api_key',
        'chatwoot_password',
    ];

    /**
     * Test the Chatwoot connection with current configuration.
     */
    public function testConnection(): array
    {
        try {
            // Check if we've tested recently and got a rate limit error
            if ($this->last_tested_at &&
                $this->last_tested_at->diffInMinutes(now()) < 5 &&
                str_contains($this->last_test_result ?? '', '429')) {
                return [
                    'success' => false,
                    'message' => 'Rate limited. Please wait a few minutes before testing again.',
                ];
            }

            // First try to test with API key using profile endpoint
            $profileUrl = "{$this->chatwoot_api_host}/api/{$this->chatwoot_api_version}/profile";

            $apiResponse = Http::withHeaders([
                'api_access_token' => $this->chatwoot_api_key,
                'Content-Type' => 'application/json',
            ])->timeout(15)->get($profileUrl);

            if ($apiResponse->successful()) {
                $profileData = $apiResponse->json();

                $this->update([
                    'last_tested_at' => now(),
                    'last_test_result' => 'Connection successful - API key verified',
                ]);

                return [
                    'success' => true,
                    'message' => 'Connection successful - API key verified',
                    'data' => [
                        'user_name' => $profileData['name'] ?? 'Unknown',
                        'user_email' => $profileData['email'] ?? 'Unknown',
                        'account_id' => $profileData['account_id'] ?? $this->chatwoot_account_id,
                    ],
                ];
            }

            // If API key test fails, try authentication endpoint as fallback
            $authUrl = "{$this->chatwoot_api_host}/auth/sign_in";

            $authResponse = Http::withHeaders([
                'Content-Type' => 'application/json',
                'User-Agent' => 'CRM-Agent/1.0',
            ])->timeout(15)->post($authUrl, [
                'email' => $this->chatwoot_email,
                'password' => $this->chatwoot_password
            ]);

            if ($authResponse->successful()) {
                $authData = $authResponse->json();

                // Check if we got a valid response with access token
                if (isset($authData['data']['access_token'])) {
                    $userData = $authData['data'];

                    $this->update([
                        'last_tested_at' => now(),
                        'last_test_result' => 'Connection successful - Authentication verified',
                    ]);

                    return [
                        'success' => true,
                        'message' => 'Connection successful - Authentication verified',
                        'data' => [
                            'user_name' => $userData['name'] ?? 'Unknown',
                            'user_email' => $userData['email'] ?? 'Unknown',
                            'account_id' => $userData['account_id'] ?? $this->chatwoot_account_id,
                        ],
                    ];
                } else {
                    $errorMessage = 'Authentication successful but no access token received';

                    $this->update([
                        'last_tested_at' => now(),
                        'last_test_result' => $errorMessage,
                    ]);

                    return [
                        'success' => false,
                        'message' => $errorMessage,
                    ];
                }
            } else {
                $statusCode = $authResponse->status();
                $responseBody = $authResponse->body();

                // Handle specific error codes
                if ($statusCode === 429) {
                    $errorMessage = 'Rate limited by Chatwoot server. Please wait a few minutes and try again.';
                } elseif ($statusCode === 401) {
                    $errorMessage = 'Authentication failed: Invalid email or password.';
                } elseif ($statusCode === 422) {
                    $errorMessage = 'Authentication failed: Invalid request format.';
                } else {
                    $errorMessage = "Authentication failed: {$statusCode} - {$responseBody}";
                }

                $this->update([
                    'last_tested_at' => now(),
                    'last_test_result' => $errorMessage,
                ]);

                return [
                    'success' => false,
                    'message' => $errorMessage,
                ];
            }
        } catch (\Exception $e) {
            $errorMessage = 'Connection error: ' . $e->getMessage();

            $this->update([
                'last_tested_at' => now(),
                'last_test_result' => $errorMessage,
            ]);

            Log::error('Chatwoot configuration test failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => $errorMessage,
            ];
        }
    }

    /**
     * Get the API headers for Chatwoot requests.
     */
    public function getApiHeaders(): array
    {
        return [
            'api_access_token' => $this->chatwoot_api_key,

            'Content-Type' => 'application/json',
        ];
    }

    /**
     * Get the base API URL for this configuration.
     */
    public function getApiBaseUrl(): string
    {
        return "{$this->chatwoot_api_host}/api/{$this->chatwoot_api_version}/accounts/{$this->chatwoot_account_id}";
    }

    /**
     * Check if the configuration is valid and active.
     */
    public function isValid(): bool
    {
        return $this->is_active &&
               !empty($this->chatwoot_host) &&
               !empty($this->chatwoot_account_id) &&
               !empty($this->chatwoot_api_key);
    }

    /**
     * Check if the configuration is valid AND has a recent successful connection test.
     * This method does NOT make API calls to avoid rate limiting.
     */
    public function isValidAndConnected(): bool
    {
        if (!$this->isValid()) {
            return false;
        }

        // Check if we have a recent successful connection test (within last 24 hours)
        if ($this->last_tested_at &&
            $this->last_tested_at->diffInHours(now()) < 24 &&
            str_contains($this->last_test_result ?? '', 'successful')) {
            return true;
        }

        // If we're rate limited, consider it as not connected
        if ($this->last_tested_at &&
            $this->last_tested_at->diffInMinutes(now()) < 30 &&
            (str_contains($this->last_test_result ?? '', '429') || str_contains($this->last_test_result ?? '', 'Rate limited'))) {
            return false;
        }

        // If we have no test results or old results, consider it as not connected
        // User should manually test connection using the "Test Connection" button
        return false;
    }

    /**
     * Check if the configuration is valid AND can actually connect to Chatwoot API.
     * This method DOES make API calls and should only be used when explicitly testing.
     */
    public function testAndValidateConnection(): bool
    {
        if (!$this->isValid()) {
            return false;
        }

        // Test the connection in real-time
        $result = $this->testConnection();
        return $result['success'];
    }

    /**
     * Scope to get active configurations only.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the active configuration.
     */
    public static function getActiveConfig(): ?self
    {
        return static::where('is_active', true)->first();
    }
}
