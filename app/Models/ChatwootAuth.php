<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class ChatwootAuth extends Model
{
    protected $table = 'chatwoot_auth';

    protected $fillable = [
        'user_id',
        'chatwoot_email',
        'chatwoot_password',
        'access_token',
        'authorization',
        'uid',
        'chatwoot_account_id',
        'chatwoot_user_id',
        'chatwoot_user_name',
        'chatwoot_user_role',
        'token_expires_at',
        'last_authenticated_at',
        'is_active',
    ];

    protected $casts = [
        'token_expires_at' => 'datetime',
        'last_authenticated_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected $hidden = [
        'chatwoot_password',
        'access_token',
        'authorization',
    ];

    /**
     * Get the user that owns the Chatwoot auth
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Set the password attribute (encrypt it)
     */
    public function setChatwootPasswordAttribute($value)
    {
        if ($value) {
            $this->attributes['chatwoot_password'] = Crypt::encryptString($value);
        }
    }

    /**
     * Get the password attribute (decrypt it)
     */
    public function getChatwootPasswordAttribute($value)
    {
        if ($value) {
            try {
                return Crypt::decryptString($value);
            } catch (\Exception $e) {
                return null;
            }
        }
        return null;
    }

    /**
     * Check if the token is expired
     */
    public function isTokenExpired(): bool
    {
        if (!$this->token_expires_at) {
            return true;
        }

        return Carbon::now()->isAfter($this->token_expires_at);
    }

    /**
     * Check if authentication is valid
     */
    public function isValid(): bool
    {
        return $this->is_active &&
               $this->access_token &&
               !$this->isTokenExpired();
    }

    /**
     * Update authentication tokens
     */
    public function updateTokens(array $authData): void
    {
        $this->update([
            'access_token' => $authData['access_token'] ?? $this->access_token,
            'authorization' => $authData['authorization'] ?? $this->authorization,
            'uid' => $authData['uid'] ?? $this->uid,
            'chatwoot_account_id' => $authData['account_id'] ?? $this->chatwoot_account_id,
            'chatwoot_user_id' => $authData['user_id'] ?? $this->chatwoot_user_id,
            'chatwoot_user_name' => $authData['user_name'] ?? $this->chatwoot_user_name,
            'chatwoot_user_role' => $authData['role'] ?? $this->chatwoot_user_role,
            'token_expires_at' => Carbon::now()->addMonth(), // Token expires in 1 month
            'last_authenticated_at' => Carbon::now(),
        ]);
    }

    /**
     * Clear authentication tokens
     */
    public function clearTokens(): void
    {
        $this->update([
            'access_token' => null,
            'authorization' => null,
            'uid' => null,
            'token_expires_at' => null,
        ]);
    }

    /**
     * Refresh authentication automatically using stored credentials
     *
     * @return bool True if successful, false otherwise
     */
    public function refreshAuthentication(): bool
    {
        try {
            if (!$this->chatwoot_password) {
                Log::warning('Cannot auto-refresh - no password stored', [
                    'user_id' => $this->user_id,
                    'email' => $this->chatwoot_email
                ]);
                return false;
            }

            $config = ChatwootConfiguration::getActiveConfig();
            if (!$config) {
                Log::error('Cannot auto-refresh - no Chatwoot configuration found');
                return false;
            }

            Log::info('Auto-refreshing Chatwoot authentication', [
                'user_id' => $this->user_id,
                'email' => $this->chatwoot_email
            ]);

            $authData = $this->authenticateWithChatwoot($config, $this->chatwoot_email, $this->chatwoot_password);

            if (!$authData) {
                return false;
            }

            $this->updateAuthenticationData($authData);

            Log::info('Successfully refreshed authentication', [
                'user_id' => $this->user_id,
                'expires_at' => $this->token_expires_at->toDateTimeString()
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Exception during authentication refresh', [
                'user_id' => $this->user_id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Authenticate with Chatwoot API
     *
     * @param ChatwootConfiguration $config
     * @param string $email
     * @param string $password
     * @return array|null Authentication data or null on failure
     */
    private function authenticateWithChatwoot(ChatwootConfiguration $config, string $email, string $password): ?array
    {
        $response = Http::post($config->chatwoot_api_host . '/auth/sign_in', [
            'email' => $email,
            'password' => $password,
        ]);

        if (!$response->successful()) {
            Log::error('Chatwoot authentication failed', [
                'status' => $response->status(),
                'email' => $email
            ]);
            return null;
        }

        $authorization = $response->header('Authorization');
        $uid = $response->header('uid');
        $data = $response->json('data', []);
        $accessToken = $data['access_token'] ?? null;

        if (!$authorization || !$accessToken) {
            Log::error('Missing tokens in Chatwoot response');
            return null;
        }

        return [
            'access_token' => $accessToken,
            'authorization' => $authorization,
            'uid' => $uid,
            'account_id' => $data['account_id'] ?? null,
            'user_id' => $data['id'] ?? null,
            'user_name' => $data['name'] ?? null,
            'role' => $data['role'] ?? null,
        ];
    }

    /**
     * Update authentication data from Chatwoot response
     *
     * @param array $authData
     * @return void
     */
    private function updateAuthenticationData(array $authData): void
    {
        $this->update([
            'access_token' => $authData['access_token'],
            'authorization' => $authData['authorization'],
            'uid' => $authData['uid'],
            'chatwoot_account_id' => $authData['account_id'] ?? $this->chatwoot_account_id,
            'chatwoot_user_id' => $authData['user_id'] ?? $this->chatwoot_user_id,
            'chatwoot_user_name' => $authData['user_name'] ?? $this->chatwoot_user_name,
            'chatwoot_user_role' => $authData['role'] ?? $this->chatwoot_user_role,
            'token_expires_at' => Carbon::now()->addMonth(),
            'last_authenticated_at' => Carbon::now(),
            'is_active' => true,
        ]);
    }

    /**
     * ========================================================================
     * SYSTEM-LEVEL AUTHENTICATION METHODS (NEW)
     * ========================================================================
     * These methods support a single system-level Chatwoot authentication
     * that uses credentials from chatwoot_configurations table.
     */

    /**
     * Get the system-level Chatwoot authentication record
     * System auth has user_id = null
     *
     * @return ChatwootAuth|null
     */
    public static function getSystemAuth(): ?ChatwootAuth
    {
        return self::whereNull('user_id')->first();
    }

    /**
     * Get or create system-level authentication using active configuration
     * Automatically refreshes token if expired
     *
     * @return ChatwootAuth|null
     */
    public static function getOrCreateSystemAuth(): ?ChatwootAuth
    {
        try {
            // Get active Chatwoot configuration
            $config = ChatwootConfiguration::getActiveConfig();
            if (!$config) {
                Log::error('System Auth: No active Chatwoot configuration found');
                return null;
            }

            // Get or create system auth record
            $systemAuth = self::getSystemAuth();

            if (!$systemAuth) {
                // Create new system auth record
                Log::info('System Auth: Creating new system-level authentication', [
                    'config_email' => $config->chatwoot_email
                ]);

                $systemAuth = new self([
                    'user_id' => null, // System-level (no user)
                    'chatwoot_email' => $config->chatwoot_email,
                    'chatwoot_password' => $config->chatwoot_password,
                    'is_active' => true,
                ]);
                $systemAuth->save();
            }

            // Check if token is valid
            if (!$systemAuth->isValid()) {
                Log::info('System Auth: Token expired or invalid, refreshing...', [
                    'expired' => $systemAuth->isTokenExpired(),
                    'has_token' => !empty($systemAuth->access_token)
                ]);

                // Refresh authentication using config credentials
                $authData = $systemAuth->authenticateWithChatwoot(
                    $config,
                    $config->chatwoot_email,
                    $config->chatwoot_password
                );

                if (!$authData) {
                    Log::error('System Auth: Failed to authenticate with Chatwoot', [
                        'email' => $config->chatwoot_email
                    ]);
                    return null;
                }

                $systemAuth->updateAuthenticationData($authData);

                Log::info('System Auth: Successfully authenticated', [
                    'email' => $config->chatwoot_email,
                    'account_id' => $systemAuth->chatwoot_account_id,
                    'expires_at' => $systemAuth->token_expires_at->toDateTimeString()
                ]);
            }

            return $systemAuth;

        } catch (\Exception $e) {
            Log::error('System Auth: Exception during authentication', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    /**
     * Check if system auth is valid and get it
     * This is the main method to use for getting system authentication
     *
     * @return ChatwootAuth|null
     */
    public static function getValidSystemAuth(): ?ChatwootAuth
    {
        $systemAuth = self::getOrCreateSystemAuth();

        if ($systemAuth && $systemAuth->isValid()) {
            return $systemAuth;
        }

        return null;
    }

    /**
     * Force refresh system authentication
     *
     * @return bool
     */
    public static function refreshSystemAuth(): bool
    {
        try {
            $systemAuth = self::getSystemAuth();
            if (!$systemAuth) {
                // Create new if doesn't exist
                $systemAuth = self::getOrCreateSystemAuth();
                return $systemAuth !== null;
            }

            $config = ChatwootConfiguration::getActiveConfig();
            if (!$config) {
                Log::error('System Auth: Cannot refresh - no active configuration');
                return false;
            }

            Log::info('System Auth: Force refreshing authentication');

            $authData = $systemAuth->authenticateWithChatwoot(
                $config,
                $config->chatwoot_email,
                $config->chatwoot_password
            );

            if (!$authData) {
                return false;
            }

            $systemAuth->updateAuthenticationData($authData);

            Log::info('System Auth: Force refresh successful');
            return true;

        } catch (\Exception $e) {
            Log::error('System Auth: Exception during force refresh', [
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }
}

