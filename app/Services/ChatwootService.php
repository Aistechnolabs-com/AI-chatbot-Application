<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use App\Models\ChatwootAuth;
use App\Models\ChatwootConfiguration;
use App\Models\User;
use App\Traits\UsesChatwootConfiguration;
use Carbon\Carbon;

/**
 * ChatwootService - Handles all Chatwoot API interactions
 *
 * Authentication Method (UPDATED):
 * - Uses SYSTEM-LEVEL authentication from chatwoot_configurations table
 * - Single system-wide Chatwoot authentication for all CRM users
 * - Tokens stored in chatwoot_auth table with user_id = null
 * - Automatically refreshes tokens when expired
 *
 * Preferred Usage:
 * $service = ChatwootService::withActiveConfig();
 * $service->sendMessage($conversationId, $message);
 */
class ChatwootService
{
    use UsesChatwootConfiguration;
    protected ?string $host;
    protected ?string $apiHost;
    protected string $apiVersion;
    protected ?string $accountId;
    protected ?string $email;
    protected ?string $password;
    protected ?string $apiAccessToken;
    protected ?ChatwootAuth $userAuth = null;
    protected ?ChatwootConfiguration $superAdminConfig = null;

    public function __construct()
    {
        // Remove static configuration dependency
        // All configuration will come from super admin's ChatwootConfiguration or user's ChatwootAuth
        $this->host = null;
        $this->apiHost = null;
        $this->apiVersion = 'v1';
        $this->accountId = null;
        $this->email = null;
        $this->password = null;
        $this->apiAccessToken = null;
    }

    /**
     * Create a new instance with active configuration pre-loaded
     * This will automatically detect and use the best available authentication
     */
    public static function withActiveConfig(): self
    {
        $instance = new self();

        // The instance will automatically use the authentication priority:
        // 1. Super admin's ChatwootAuth
        // 2. Current user's ChatwootAuth
        // 3. ChatwootConfiguration API key

        return $instance;
    }

    /**
     * Set user-specific authentication for this instance
     */
    public function setUserAuth(?ChatwootAuth $userAuth): self
    {
        $this->userAuth = $userAuth;
        return $this;
    }

    /**
     * @deprecated No longer used - kept for rollback purposes
     * Set super admin Chatwoot configuration
     */
    public function setSuperAdminConfig(?ChatwootConfiguration $config): self
    {
        $this->superAdminConfig = $config;
        return $this;
    }

    /**
     * Get authentication headers for API requests
     * 
     * NEW BEHAVIOR: Uses system-level authentication from chatwoot_configurations
     * All CRM users share the same Chatwoot authentication
     */
    public function getAuthHeaders(): ?array
    {
        // NEW: Use system-level authentication (single for all users)
        $systemAuth = ChatwootAuth::getValidSystemAuth();
        
        if ($systemAuth && $systemAuth->isValid()) {
            Log::info('Using system-level Chatwoot authentication', [
                'chatwoot_user_name' => $systemAuth->chatwoot_user_name,
                'chatwoot_email' => $systemAuth->chatwoot_email,
                'account_id' => $systemAuth->chatwoot_account_id,
            ]);

            return [
                'authorization' => $systemAuth->authorization,
                'access_token' => $systemAuth->access_token,
                'account_id' => $systemAuth->chatwoot_account_id,
            ];
        }

        // Fallback to configuration API key if system auth fails
        if ($this->hasChatwootConfig()) {
            $config = $this->getChatwootConfig();
            Log::warning('Fallback: Using Chatwoot configuration API key (system auth unavailable)', [
                'account_id' => $config->chatwoot_account_id,
            ]);

            return [
                'api_access_token' => $config->chatwoot_api_key,
                'account_id' => $config->chatwoot_account_id,
            ];
        }

        Log::error('No valid Chatwoot authentication available - please run: php artisan chatwoot:init-system-auth');
        return null;
    }

    // ============================================================================
    // LEGACY METHODS (Kept for potential rollback, but not used anymore)
    // ============================================================================

    /**
     * @deprecated No longer used - kept for rollback purposes
     * Get the current user's Chatwoot authentication
     */
    protected function getUserAuth(): ?ChatwootAuth
    {
        if ($this->userAuth) {
            return $this->userAuth;
        }

        if (Auth::check()) {
            $this->userAuth = ChatwootAuth::where('user_id', Auth::id())
                ->where('is_active', true)
                ->first();

            if ($this->userAuth && $this->userAuth->isValid()) {
                return $this->userAuth;
            }
        }

        return null;
    }

    /**
     * @deprecated No longer used - kept for rollback purposes
     * Get super admin's Chatwoot authentication
     */
    protected function getSuperAdminAuth(): ?ChatwootAuth
    {
        // Find a super admin with valid Chatwoot authentication
        $superAdmins = User::role('super_admin')->get();

        foreach ($superAdmins as $superAdmin) {
            $auth = ChatwootAuth::where('user_id', $superAdmin->id)
                ->where('is_active', true)
                ->first();

            if ($auth && $auth->isValid()) {
                return $auth;
            }
        }

        return null;
    }

    /**
     * Make an authenticated HTTP request to Chatwoot API
     * Automatically refreshes expired sessions and retries on 401 errors
     *
     * @param string $method HTTP method (get, post, patch, etc.)
     * @param string $endpoint API endpoint
     * @param array $data Request data
     * @param bool $isRetry Whether this is a retry attempt
     * @return \Illuminate\Http\Client\Response|null
     */
    protected function makeAuthenticatedRequest(string $method, string $endpoint, array $data = [], bool $isRetry = false): ?\Illuminate\Http\Client\Response
    {
        $authHeaders = $this->getAuthHeaders();
        if (!$authHeaders) {
            return null;
        }

        $url = $this->buildChatwootApiUrl($endpoint);
        if (!$url) {
            Log::error("No valid API base URL available");
            return null;
        }

        $headers = $this->buildRequestHeaders($authHeaders);

        try {
            $response = Http::withHeaders($headers)->$method($url, $data);

            // Handle session expiration (401 error)
            if ($response->status() === 401 && !$isRetry) {
                return $this->handleExpiredSession($method, $endpoint, $data);
            }

            return $response;

        } catch (\Exception $e) {
            Log::error("API request failed: {$method} {$endpoint}", [
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Build request headers based on authentication type
     *
     * @param array $authHeaders
     * @return array
     */
    private function buildRequestHeaders(array $authHeaders): array
    {
        $headers = ['Content-Type' => 'application/json'];

        if (isset($authHeaders['api_access_token'])) {
            // API key authentication
            $headers['api_access_token'] = $authHeaders['api_access_token'];
        } elseif (isset($authHeaders['authorization'])) {
            // Session-based authentication
            $headers['Authorization'] = $authHeaders['authorization'];
            if (isset($authHeaders['access_token'])) {
                $headers['api_access_token'] = $authHeaders['access_token'];
            }
        }

        return $headers;
    }

    /**
     * Handle expired session by refreshing and retrying
     *
     * @param string $method
     * @param string $endpoint
     * @param array $data
     * @return \Illuminate\Http\Client\Response|null
     */
    private function handleExpiredSession(string $method, string $endpoint, array $data): ?\Illuminate\Http\Client\Response
    {
        Log::warning('Session expired (401) - attempting refresh', [
            'endpoint' => $endpoint
        ]);

        if ($this->attemptAuthenticationRefresh()) {
            Log::info('Session refreshed - retrying request');
            return $this->makeAuthenticatedRequest($method, $endpoint, $data, true);
        }

        Log::error('Failed to refresh session');
        return null;
    }

    /**
     * Attempt to refresh authentication when session expires
     * Tries multiple authentication sources in priority order
     *
     * @return bool True if successfully refreshed, false otherwise
     */
    protected function attemptAuthenticationRefresh(): bool
    {
        try {
            // NEW: refresh system-level authentication first
            if (ChatwootAuth::refreshSystemAuth()) {
                Log::info('System authentication refreshed successfully');
                return true;
            }

            // Try super admin authentication
            if ($this->tryRefreshAuth($this->getSuperAdminAuth(), 'super admin')) {
                return true;
            }

            // Try current user authentication
            if ($this->tryRefreshAuth($this->getUserAuth(), 'current user')) {
                return true;
            }

            // Try configuration credentials as fallback
            if ($this->hasChatwootConfig()) {
                Log::info('Using configuration credentials as fallback');
                return $this->authenticateWithConfigCredentials();
            }

            Log::error('All authentication refresh attempts failed');
            return false;

        } catch (\Exception $e) {
            Log::error('Exception during authentication refresh', [
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Try to refresh authentication for a given auth instance
     *
     * @param ChatwootAuth|null $auth
     * @param string $authType
     * @return bool
     */
    private function tryRefreshAuth(?ChatwootAuth $auth, string $authType): bool
    {
        if (!$auth) {
            return false;
        }

        Log::info("Attempting {$authType} authentication refresh", [
            'user_id' => $auth->user_id,
            'email' => $auth->chatwoot_email
        ]);

        if ($auth->refreshAuthentication()) {
            Log::info("{$authType} authentication refreshed successfully");
            return true;
        }

        return false;
    }

    /**
     * Authenticate using configuration credentials and create/update super admin auth
     *
     * @return bool
     */
    protected function authenticateWithConfigCredentials(): bool
    {
        try {
            $config = $this->getChatwootConfig();
            if (!$config || !$config->chatwoot_email || !$config->chatwoot_password) {
                Log::error('Configuration credentials not available');
                return false;
            }

            $superAdmin = User::role('super_admin')->first();
            if (!$superAdmin) {
                Log::error('No super admin found');
                return false;
            }

            // Create or update ChatwootAuth with config credentials
            $auth = ChatwootAuth::updateOrCreate(
                ['user_id' => $superAdmin->id],
                [
                    'chatwoot_email' => $config->chatwoot_email,
                    'chatwoot_password' => $config->chatwoot_password,
                    'is_active' => true,
                ]
            );

            // Use the auth model's method to authenticate
            if ($auth->refreshAuthentication()) {
                Log::info('Successfully authenticated using config credentials', [
                    'super_admin_id' => $superAdmin->id,
                    'email' => $config->chatwoot_email
                ]);
                return true;
            }

            return false;

        } catch (\Exception $e) {
            Log::error('Exception during config credentials authentication', [
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }


    /**
     * Send a message to a conversation via Chatwoot API
     */
    // public function sendMessage(int $conversationId, string $message, string $messageType = 'outgoing'): bool
    // {
    //     try {
    //         $token = $this->getAuthToken();
    //         if (!$token) {
    //             Log::error('Cannot send message: Authentication token not available');
    //             return false;
    //         }

    //         $url = "{$this->apiHost}/{$this->apiVersion}/accounts/{$this->accountId}/conversations/{$conversationId}/messages";

    //         $response = Http::withHeaders([
    //             'Authorization' => 'Bearer ' . $token,
    //             'API-Access-Token' => $this->apiAccessToken,
    //             'Content-Type' => 'application/json',
    //         ])->post($url, [
    //             'content' => $message,
    //             'message_type' => $messageType,
    //             'private' => false
    //         ]);

    //         if ($response->successful()) {
    //             Log::info('Message sent successfully via Chatwoot', [
    //                 'conversation_id' => $conversationId,
    //                 'message_length' => strlen($message)
    //             ]);
    //             return true;
    //         }

    //         Log::error('Failed to send message via Chatwoot', [
    //             'conversation_id' => $conversationId,
    //             'status' => $response->status(),
    //             'response' => $response->body()
    //         ]);
    //         return false;

    //     } catch (\Exception $e) {
    //         Log::error('Error sending message via Chatwoot: ' . $e->getMessage(), [
    //             'conversation_id' => $conversationId
    //         ]);
    //         return false;
    //     }
    // }

    public function sendMessage(int $conversationId, string $message, string $messageType = 'outgoing', ?array $attachments = null, ?string $channelType = null): array
    {
        try {
            // ✅ If attachments present for WhatsApp, send each attachment as a separate message
            // WhatsApp API limitation: only ONE attachment per message
            // Check for both 'whatsapp' (Channel model) and 'Channel::Whatsapp' (InboxChannel model)
            $isWhatsApp = $channelType === 'whatsapp' ||
                         $channelType === 'Channel::Whatsapp' ||
                         stripos($channelType, 'whatsapp') !== false;

            if ($attachments && !empty($attachments) && $isWhatsApp) {
                Log::info('📎 WhatsApp detected: Sending each attachment as separate message', [
                    'conversation_id' => $conversationId,
                    'attachments_count' => count($attachments),
                    'channel_type' => $channelType
                ]);

                return $this->sendMessageWithAttachmentsForWhatsApp($conversationId, $message, $messageType, $attachments, $channelType);
            }

            // ✅ If attachments present for other channels, use multipart/form-data method (Chatwoot API requirement)
            if ($attachments && !empty($attachments)) {
                Log::info('📎 Sending message WITH attachments using multipart/form-data', [
                    'conversation_id' => $conversationId,
                    'attachments_count' => count($attachments),
                    'channel_type' => $channelType
                ]);

                return $this->sendMessageWithAttachments($conversationId, $message, $messageType, $attachments, $channelType);
            }

            // 🔧 BACKEND SAFETY: Convert format based on channel type (Chatwoot 4.4.0 fix)
            // This is a safety fallback in case frontend doesn't convert properly
            if ($channelType && preg_match('/<[^>]+>/', $message)) {
                $originalMessage = $message;
                $message = $message; // Conversion removed as MessageFormatConverter is not needed

                if ($originalMessage !== $message) {
                    Log::warning('⚠️ Backend formatting applied (frontend should handle this)', [
                        'channel' => $channelType,
                        'conversion_applied' => true,
                        'had_html_tags' => true,
                        'before_preview' => substr($originalMessage, 0, 50),
                        'after_preview' => substr($message, 0, 50),
                        'before_length' => strlen($originalMessage),
                        'after_length' => strlen($message)
                    ]);
                } else {
                    Log::debug('✅ Content already in proper format for channel', [
                        'channel' => $channelType,
                        'no_conversion_needed' => true
                    ]);
                }
            }

            // Regular text message (JSON)
            $payload = [
                'content' => $message,
                'message_type' => $messageType,
                'private' => false
            ];



            $response = $this->makeAuthenticatedRequest('post', "conversations/{$conversationId}/messages", $payload);

            if (!$response) {
                return [
                    'success' => false,
                    'error' => 'Authentication token not available'
                ];
            }

            if ($response->successful()) {
                $responseData = $response->json();
                $messageId = $responseData['id'] ?? null;

                Log::info('Message sent successfully via Chatwoot', [
                    'conversation_id' => $conversationId,
                    'message_length' => strlen($message),
                    'message_id' => $messageId
                ]);

                return [
                    'success' => true,
                    'message' => $responseData,
                    'message_id' => $messageId,
                ];
            }

            Log::error('Failed to send message via Chatwoot', [
                'conversation_id' => $conversationId,
                'status' => $response->status(),
                'response' => $response->body()
            ]);

            return [
                'success' => false,
                'error' => 'Failed to send message via Chatwoot',
                'chatwoot_response' => $response->json(),
                'conversation_id' => $conversationId,
            ];

        } catch (\Exception $e) {
            Log::error('Error sending message via Chatwoot: ' . $e->getMessage(), [
                'conversation_id' => $conversationId
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'conversation_id' => $conversationId,
            ];
        }
    }

    protected function sendMessageWithAttachments(int $conversationId, string $message, string $messageType, array $attachments, ?string $channelType = null): array
    {
        try {
            // 🔧 BACKEND SAFETY: Convert format based on channel type (with attachments)
            // This is a safety fallback in case frontend doesn't convert properly
            if ($channelType && preg_match('/<[^>]+>/', $message)) {
                $originalMessage = $message;
                $message = $message; // Conversion removed as MessageFormatConverter is not needed
               
                if ($originalMessage !== $message) {
                    Log::warning('⚠️ Backend formatting applied (with attachments)', [
                        'channel' => $channelType,
                        'conversion_applied' => true,
                        'had_html_tags' => true,
                        'before_preview' => substr($originalMessage, 0, 50),
                        'after_preview' => substr($message, 0, 50)
                    ]);
                }
            }

            $authHeaders = $this->getAuthHeaders();
            if (!$authHeaders) {
                return [
                    'success' => false,
                    'error' => 'Authentication token not available'
                ];
            }

            $url = $this->buildChatwootApiUrl("conversations/{$conversationId}/messages");
            if (!$url) {
                return [
                    'success' => false,
                    'error' => 'No valid API base URL available'
                ];
            }

            // Build headers for multipart request
            $headers = [];
            if (isset($authHeaders['api_access_token'])) {
                $headers['api_access_token'] = $authHeaders['api_access_token'];
            } elseif (isset($authHeaders['authorization'])) {
                $headers['Authorization'] = $authHeaders['authorization'];
                if (isset($authHeaders['access_token'])) {
                    $headers['api_access_token'] = $authHeaders['access_token'];
                }
            }
            // Don't set Content-Type - Laravel HTTP will set it automatically for multipart

            Log::info('📤 Preparing multipart/form-data request to Chatwoot', [
                'url' => $url,
                'attachments_count' => count($attachments),
                'channel_type' => $channelType,
                'message_content' => $message,
                'message_length' => strlen($message),
                'has_html_tags' => preg_match('/<[^>]+>/', $message) ? 'YES' : 'NO',
                'has_whatsapp_format' => preg_match('/[*_~]/', $message) ? 'YES' : 'NO',
            ]);

            // ✅ Build complete multipart data array (files + form fields)
            $multipartData = [
                // Form fields first
                [
                    'name' => 'content',
                    'contents' => $message ?: ''
                ],
                [
                    'name' => 'message_type',
                    'contents' => $messageType
                ],
                [
                    'name' => 'private',
                    'contents' => '0'
                ]
            ];

            // Note: Chatwoot doesn't support parse_mode in content_attributes
            // Formatting is handled by frontend conversion to Markdown

            // Add files to multipart data
            $filesAttached = 0;
            foreach ($attachments as $index => $attachment) {
                // Try multiple possible path locations
                $possiblePaths = [
                    storage_path('app/public/' . ($attachment['_temp_filepath'] ?? $attachment['file_path'])),
                    storage_path('app/public/' . $attachment['file_path']),
                    $attachment['_temp_filepath'] ?? null,
                    $attachment['file_path'] ?? null
                ];

                $filePath = null;
                foreach ($possiblePaths as $path) {
                    if ($path && file_exists($path)) {
                        $filePath = $path;
                        break;
                    }
                }

                if ($filePath && file_exists($filePath)) {
                    $fileName = $attachment['filename'] ?? $attachment['_temp_original_name'] ?? 'file';
                    $mimeType = $attachment['mime_type'] ?? 'application/octet-stream';

                    // Read file contents
                    $fileContents = file_get_contents($filePath);

                    // Add file to multipart data array
                    $multipartData[] = [
                        'name' => 'attachments[]',
                        'contents' => $fileContents,
                        'filename' => $fileName,
                        'headers' => [
                            'Content-Type' => $mimeType
                        ]
                    ];

                    $filesAttached++;

                    Log::info('📎 Added file to multipart data', [
                        'index' => $index,
                        'filename' => $fileName,
                        'size' => strlen($fileContents),
                        'mime' => $mimeType,
                        'path_used' => $filePath
                    ]);
                } else {
                    Log::error('❌ File not found for attachment', [
                        'index' => $index,
                        'attempted_paths' => $possiblePaths,
                        'attachment_data' => $attachment
                    ]);
                }
            }

            if ($filesAttached === 0) {
                Log::error('❌ No files were attached to the request!', [
                    'attachments_provided' => count($attachments)
                ]);
                return [
                    'success' => false,
                    'error' => 'No files could be attached. Files not found on disk.'
                ];
            }

            Log::info('📤 Sending multipart request', [
                'files_attached' => $filesAttached,
                'total_parts' => count($multipartData),
                'url' => $url
            ]);

            // Send request with all multipart data
            $response = Http::withHeaders($headers)
                ->send('POST', $url, [
                    'multipart' => $multipartData
                ]);

            if ($response->successful()) {
                $responseData = $response->json();
                $messageId = $responseData['id'] ?? null;

                Log::info('✅ Message with attachments sent successfully via Chatwoot', [
                    'conversation_id' => $conversationId,
                    'message_id' => $messageId,
                    'attachments_count' => count($attachments)
                ]);

                return [
                    'success' => true,
                    'message' => $responseData,
                    'message_id' => $messageId,
                ];
            }

            $errorBody = $response->body();
            $errorJson = null;
            try {
                $errorJson = $response->json();
            } catch (\Exception $e) {
                // Response might not be JSON
            }

            Log::error('❌ Failed to send message with attachments via Chatwoot', [
                'conversation_id' => $conversationId,
                'status' => $response->status(),
                'response_body' => $errorBody,
                'response_json' => $errorJson,
                'headers_sent' => array_keys($headers),
                'url' => $url
            ]);

            return [
                'success' => false,
                'error' => 'Failed to send message with attachments via Chatwoot. Status: ' . $response->status() . '. Response: ' . substr($errorBody, 0, 200),
                'chatwoot_response' => $errorJson,
                'conversation_id' => $conversationId,
                'status_code' => $response->status()
            ];

        } catch (\Exception $e) {
            Log::error('❌ Exception sending message with attachments: ' . $e->getMessage(), [
                'conversation_id' => $conversationId,
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'conversation_id' => $conversationId,
            ];
        }
    }

    /**
     * Send message with multiple attachments for WhatsApp (one attachment per message)
     * WhatsApp API limitation: only supports ONE attachment per message
     */
    protected function sendMessageWithAttachmentsForWhatsApp(int $conversationId, string $message, string $messageType, array $attachments, ?string $channelType = null): array
    {
        try {
            Log::info('📱 WhatsApp: Sending attachments as separate messages', [
                'conversation_id' => $conversationId,
                'attachments_count' => count($attachments),
                'has_text_content' => !empty(trim($message))
            ]);

            $allResponses = [];
            $firstMessageId = null;
            $allSuccess = true;

            // Send each attachment as a separate message
            foreach ($attachments as $index => $attachment) {
                // Only include text content with the FIRST attachment
                $contentForThisMessage = ($index === 0 && !empty(trim($message))) ? $message : '';

                // Send this attachment as a single message
                $response = $this->sendMessageWithAttachments(
                    $conversationId,
                    $contentForThisMessage,
                    $messageType,
                    [$attachment], // Send only this one attachment
                    $channelType
                );

                if (!$response['success']) {
                    Log::error('❌ Failed to send attachment ' . ($index + 1), [
                        'conversation_id' => $conversationId,
                        'attachment_index' => $index,
                        'filename' => $attachment['_temp_original_name'] ?? 'unknown',
                        'error' => $response['error'] ?? 'Unknown error'
                    ]);
                    $allSuccess = false;
                } else {
                    if ($index === 0) {
                        $firstMessageId = $response['message_id'] ?? null;
                    }
                    Log::info('✅ Attachment ' . ($index + 1) . ' sent successfully', [
                        'conversation_id' => $conversationId,
                        'message_id' => $response['message_id'] ?? 'unknown',
                        'filename' => $attachment['_temp_original_name'] ?? 'unknown'
                    ]);
                }

                $allResponses[] = $response;

                // Small delay between messages to avoid rate limiting
                if ($index < count($attachments) - 1) {
                    usleep(500000); // 0.5 second delay
                }
            }

            if ($allSuccess) {
                Log::info('✅ All WhatsApp attachments sent successfully', [
                    'conversation_id' => $conversationId,
                    'total_attachments' => count($attachments),
                    'first_message_id' => $firstMessageId
                ]);

                return [
                    'success' => true,
                    'message' => $allResponses[0]['message'] ?? [],
                    'message_id' => $firstMessageId,
                    'all_responses' => $allResponses,
                    'whatsapp_multi_message' => true
                ];
            } else {
                Log::warning('⚠️ Some WhatsApp attachments failed to send', [
                    'conversation_id' => $conversationId,
                    'total_attachments' => count($attachments),
                    'responses' => $allResponses
                ]);

                return [
                    'success' => false,
                    'error' => 'Some attachments failed to send',
                    'all_responses' => $allResponses
                ];
            }

        } catch (\Exception $e) {
            Log::error('❌ Exception sending WhatsApp attachments: ' . $e->getMessage(), [
                'conversation_id' => $conversationId,
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'conversation_id' => $conversationId,
            ];
        }
    }

    /**
     * Send WhatsApp template message via Chatwoot API
     *
     * @param int $conversationId The Chatwoot conversation ID
     * @param string $templateName The template name
     * @param string $templateNamespace The template namespace (usually from WhatsApp Business Account)
     * @param string $language Template language code (e.g., 'en', 'en_US')
     * @param string $category Template category (e.g., 'MARKETING', 'UTILITY')
     * @param array $processedParams Processed parameters for template variables (e.g., ['0' => ['value1'], '1' => ['value2']])
     * @return array Response with success status and message data
     */
    public function sendWhatsAppTemplate(
        int $conversationId,
        string $templateName,
        string $templateNamespace,
        string $language,
        string $category,
        array $processedParams = []
    ): array {
        try {
            Log::info('📤 Sending WhatsApp template message', [
                'conversation_id' => $conversationId,
                'template_name' => $templateName,
                'template_namespace' => $templateNamespace,
                'language' => $language,
                'category' => $category,
                'processed_params' => $processedParams
            ]);

            // Build template_params according to Chatwoot API spec
            $payload = [
                'message_type' => 'outgoing',
                'template_params' => [
                    'name' => $templateName,
                    'namespace' => $templateNamespace,
                    'language' => $language,
                    'category' => $category,
                    // processed_params must always be present, even for templates without variables.
                    // Chatwoot expects an object, not an empty array.
                    'processed_params' => !empty($processedParams)
                        ? $processedParams
                        : new \stdClass(),
                ]
            ];

            Log::info('📦 WhatsApp template payload', [
                'payload' => $payload
            ]);

            $response = $this->makeAuthenticatedRequest('post', "conversations/{$conversationId}/messages", $payload);

            if (!$response) {
                return [
                    'success' => false,
                    'error' => 'Authentication token not available'
                ];
            }

            if ($response->successful()) {
                $responseData = $response->json();
                $messageId = $responseData['id'] ?? null;

                Log::info('✅ WhatsApp template sent successfully via Chatwoot', [
                    'conversation_id' => $conversationId,
                    'template_name' => $templateName,
                    'message_id' => $messageId
                ]);

                return [
                    'success' => true,
                    'message' => $responseData,
                    'message_id' => $messageId,
                ];
            }

            $errorResponse = $response->json();
            Log::error('❌ Failed to send WhatsApp template via Chatwoot', [
                'conversation_id' => $conversationId,
                'template_name' => $templateName,
                'status' => $response->status(),
                'response' => $errorResponse
            ]);

            return [
                'success' => false,
                'error' => $errorResponse['error'] ?? 'Failed to send WhatsApp template',
                'chatwoot_response' => $errorResponse,
                'conversation_id' => $conversationId,
            ];

        } catch (\Exception $e) {
            Log::error('❌ Exception sending WhatsApp template: ' . $e->getMessage(), [
                'conversation_id' => $conversationId,
                'template_name' => $templateName,
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'conversation_id' => $conversationId,
            ];
        }
    }

    /**
     * Get conversation details from Chatwoot
     */
    public function getConversation(int $conversationId): ?array
    {
        try {
            $response = $this->makeAuthenticatedRequest('get', "conversations/{$conversationId}");

            if ($response && $response->successful()) {
                return $response->json();
            }

            // Return error information if conversation not found
            if ($response && $response->status() === 404) {
                return ['error' => 'Conversation not found in Chatwoot', 'status' => 404];
            }

            return ['error' => 'Failed to fetch conversation', 'status' => $response ? $response->status() : 0];

        } catch (\Exception $e) {
            Log::error('Error getting conversation from Chatwoot: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Search for existing conversation in Chatwoot by contact ID and inbox ID
     * For WhatsApp, we search by source_id (phone number) and inbox_id
     */
    public function findConversationByContact(int $contactId, int $inboxId, ?string $sourceId = null): ?array
    {
        try {
            Log::info('Searching for existing conversation in Chatwoot', [
                'contact_id' => $contactId,
                'inbox_id' => $inboxId,
                'source_id' => $sourceId
            ]);

            // For WhatsApp, search by source_id (phone number) and inbox_id
            // This is more reliable than searching by contact_id
            $params = [
                'inbox_id' => $inboxId,
                'status' => 'open'
            ];

            if ($sourceId) {
                // Format phone number (digits only for WhatsApp source_id)
                $cleanSourceId = preg_replace('/[^0-9]/', '', $sourceId);
                $params['source_id'] = $cleanSourceId;
            } else {
                // Fallback: search by contact_id
                $params['contact_id'] = $contactId;
            }

            $response = $this->makeAuthenticatedRequest('get', 'conversations', $params);

            if ($response && $response->successful()) {
                $data = $response->json();
                $conversations = $data['payload'] ?? [];

                // Return the first matching conversation if found
                if (!empty($conversations)) {
                    $conversation = $conversations[0];
                    Log::info('Found existing conversation in Chatwoot', [
                        'conversation_id' => $conversation['id'] ?? null,
                        'contact_id' => $contactId,
                        'inbox_id' => $inboxId,
                        'source_id' => $sourceId
                    ]);
                    return $conversation;
                }
            }

            Log::info('No existing conversation found in Chatwoot', [
                'contact_id' => $contactId,
                'inbox_id' => $inboxId,
                'source_id' => $sourceId
            ]);

            return null;

        } catch (\Exception $e) {
            Log::error('Error searching for conversation in Chatwoot: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }

    /**
     * Get message templates from Chatwoot
     */
    public function getMessageTemplates(): array
    {
        try {
            $response = $this->makeAuthenticatedRequest('get', 'canned_responses');

            if ($response && $response->successful()) {
                $data = $response->json();
                return $data['payload'] ?? [];
            }

            return [];

        } catch (\Exception $e) {
            Log::error('Error getting message templates from Chatwoot: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get specific template by short code
     */
    public function getTemplateByShortCode(string $shortCode): ?array
    {
        Log::info('DEBUG: getTemplateByShortCode called', ['short_code' => $shortCode]);

        // First try to get from Chatwoot API templates
        $templates = $this->getMessageTemplates();
        Log::info('DEBUG: Chatwoot API templates count', ['count' => count($templates)]);

        foreach ($templates as $template) {
            if ($template['short_code'] === $shortCode) {
                Log::info('DEBUG: Found template in Chatwoot API', ['short_code' => $shortCode]);
                return $template;
            }
        }

        // If not found in Chatwoot API, check our custom templates
        try {
            Log::info('DEBUG: Checking custom templates for short code', ['short_code' => $shortCode]);
            $customTemplate = \App\Models\CustomFollowupTemplate::where('short_code', $shortCode)
                ->where('is_active', true)
                ->first();

            if ($customTemplate) {
                Log::info('DEBUG: Found custom template', [
                    'short_code' => $shortCode,
                    'template_id' => $customTemplate->id,
                    'content_preview' => substr($customTemplate->content, 0, 50) . '...'
                ]);
                return [
                    'short_code' => $customTemplate->short_code,
                    'content' => $customTemplate->content,
                    'id' => 'custom_' . $customTemplate->id
                ];
            } else {
                Log::warning('DEBUG: No custom template found', ['short_code' => $shortCode]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to load custom template by short code: ' . $e->getMessage());
        }

        Log::warning('DEBUG: No template found anywhere', ['short_code' => $shortCode]);
        return null;
    }

    /**
     * Get follow-up templates specifically for automated follow-ups
     */
    public function getFollowUpTemplates(): array
    {
        $templates = $this->getMessageTemplates();
        $followUpTemplates = [];

        // Filter templates that are for follow-ups (by convention, start with 'followup_')
        foreach ($templates as $template) {
            if (str_starts_with($template['short_code'], 'followup_')) {
                $followUpTemplates[] = $template;
            }
        }

        // If no specific follow-up templates, return default ones
        if (empty($followUpTemplates)) {
            return $this->getDefaultFollowUpTemplates();
        }

        return $followUpTemplates;
    }

    /**
     * Get default follow-up templates from database or fallback to hardcoded
     */
    protected function getDefaultFollowUpTemplates(): array
    {
        try {
            // Try to get templates from database first
            $customTemplates = \App\Models\CustomFollowupTemplate::active()->ordered()->get();

            if ($customTemplates->isNotEmpty()) {
                return $customTemplates->map(function ($template) {
                    return [
                        'short_code' => $template->short_code,
                        'content' => $template->content,
                        'id' => 'custom_' . $template->id
                    ];
                })->toArray();
            }
        } catch (\Exception $e) {
            // If database query fails, fall back to hardcoded templates
            Log::warning('Failed to load custom follow-up templates, using fallback: ' . $e->getMessage());
        }

        // NO FALLBACK - Force use of custom templates only
        Log::error('CRITICAL: Custom follow-up templates not found in ChatwootService!');
        return [];
    }

    /**
     * Update conversation status
     */
    public function updateConversationStatus(int $conversationId, string $status): bool
    {
        try {
            $response = $this->makeAuthenticatedRequest('patch', "conversations/{$conversationId}", [
                'status' => $status
            ]);

            return $response && $response->successful();

        } catch (\Exception $e) {
            Log::error('Error updating conversation status: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get inbox details
     */
    public function getInbox(int $inboxId): ?array
    {
        try {
            $response = $this->makeAuthenticatedRequest('get', "inboxes/{$inboxId}");

            if ($response && $response->successful()) {
                return $response->json();
            }

            return null;

        } catch (\Exception $e) {
            Log::error('Error getting inbox from Chatwoot: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get messages for a specific conversation from Chatwoot API
     * Returns all messages with their current status
     */
    public function getMessages(int $conversationId): ?array
    {
        try {
            $response = $this->makeAuthenticatedRequest('get', "conversations/{$conversationId}/messages");

            if ($response && $response->successful()) {
                $data = $response->json();
                return $data['payload'] ?? [];
            }

            Log::warning('Failed to fetch messages from Chatwoot', [
                'conversation_id' => $conversationId,
                'status' => $response ? $response->status() : 'no response'
            ]);

            return null;

        } catch (\Exception $e) {
            Log::error('Error getting messages from Chatwoot: ' . $e->getMessage(), [
                'conversation_id' => $conversationId
            ]);
            return null;
        }
    }

    /**
     * Create a new conversation in Chatwoot
     *
     * @param string $sourceId Source identifier (e.g., phone number)
     * @param int $inboxId Chatwoot inbox ID
     * @param int $contactId Chatwoot contact ID
     * @return array|null
     */
    public function createConversation(string $sourceId, int $inboxId, int $contactId): ?array
    {
        try {
            $response = $this->makeAuthenticatedRequest('post', 'conversations', [
                'source_id' => $sourceId,
                'inbox_id' => $inboxId,
                'contact_id' => $contactId,
                'status' => 'open'
            ]);

            if ($response && $response->successful()) {
                $data = $response->json();
                Log::info('Created conversation in Chatwoot', [
                    'conversation_id' => $data['id'] ?? null,
                    'inbox_id' => $inboxId,
                    'contact_id' => $contactId
                ]);
                return $data;
            }

            Log::error('Failed to create conversation in Chatwoot', [
                'status' => $response ? $response->status() : 'No response',
                'response' => $response ? $response->body() : 'No response'
            ]);

            return null;

        } catch (\Exception $e) {
            Log::error('Error creating conversation in Chatwoot: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Create or get a contact in Chatwoot
     *
     * @param string $name Contact name
     * @param string|null $phoneNumber Contact phone number
     * @param string|null $email Contact email
     * @return array|null
     */
    public function createContact(string $name, ?string $phoneNumber = null, ?string $email = null): ?array
    {
        try {
            $contactData = ['name' => $name];

            if ($phoneNumber) {
                $contactData['phone_number'] = $phoneNumber;
            }

            if ($email) {
                $contactData['email'] = $email;
            }

            $response = $this->makeAuthenticatedRequest('post', 'contacts', $contactData);

            if ($response && $response->successful()) {
                $data = $response->json();
                $contactId = $data['payload']['contact']['id'] ?? null;

                Log::info('Created/retrieved contact in Chatwoot', [
                    'contact_id' => $contactId,
                    'name' => $name
                ]);

                return $data;
            }

            Log::error('Failed to create contact in Chatwoot', [
                'status' => $response ? $response->status() : 'No response',
                'response' => $response ? $response->body() : 'No response'
            ]);

            return null;

        } catch (\Exception $e) {
            Log::error('Error creating contact in Chatwoot: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Update contact in Chatwoot
     */
    public function updateContact(int $contactId, array $data): ?array
    {
        try {
            Log::info('Updating contact in Chatwoot', [
                'contact_id' => $contactId,
                'data' => $data
            ]);

            $response = $this->makeAuthenticatedRequest('patch', "contacts/{$contactId}", $data);

            if ($response && $response->successful()) {
                $responseData = $response->json();

                Log::info('Contact updated successfully', [
                    'contact_id' => $contactId
                ]);

                return $responseData;
            }

            Log::error('Failed to update contact in Chatwoot', [
                'contact_id' => $contactId,
                'status' => $response ? $response->status() : 'No response',
                'response' => $response ? $response->body() : 'No response'
            ]);

            return null;

        } catch (\Exception $e) {
            Log::error('Error updating contact in Chatwoot: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Search for contact in Chatwoot by phone number or email
     */
    public function searchContact(string $query): ?array
    {
        try {
            Log::info('Searching for contact in Chatwoot', ['query' => $query]);

            $response = $this->makeAuthenticatedRequest('get', 'contacts/search', [
                'q' => $query
            ]);

            if ($response && $response->successful()) {
                $data = $response->json();

                Log::info('Contact search successful', [
                    'query' => $query,
                    'results_count' => count($data['payload'] ?? [])
                ]);

                return $data;
            }

            Log::error('Failed to search contact in Chatwoot', [
                'query' => $query,
                'status' => $response ? $response->status() : 'No response',
                'response' => $response ? $response->body() : 'No response'
            ]);

            return null;

        } catch (\Exception $e) {
            Log::error('Error searching contact in Chatwoot: ' . $e->getMessage());
            return null;
        }
    }
}
