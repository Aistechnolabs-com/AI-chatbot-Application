<?php

namespace App\Http\Controllers;

use App\Traits\UsesChatwootConfiguration;
use App\Traits\SanitizesUtf8;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Channel;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Models\ChatwootAuth;
use App\Models\ChatwootConfiguration;
use App\Models\Tag;
use App\Models\General;
use App\Services\EvolutionApiService;
use App\Services\MessageSendingService;
use App\Services\N8nWebhookService;
use App\Services\ConversationSyncService;
use App\Services\ChatwootService;
use App\Services\ConversationPermissionService;
use App\Services\TelegramService;
use App\Helpers\SummaryFormatter;
use App\Models\ConversationSummary;
use App\Services\GroupManagementService;
use App\Models\UserChannelPreference;
use App\Events\ConversationOwnershipTransferred;
use App\Events\ConversationAssignmentChanged;

class ConversationController extends Controller
{
    use UsesChatwootConfiguration, SanitizesUtf8;

    /**
     * @deprecated No longer used - System-level auth is now used
     * Check if user has valid Chatwoot authentication (LEGACY)
     */
    protected function checkChatwootAuth()
    {
        // OLD BEHAVIOR: Check per-user authentication
        // NEW BEHAVIOR: System-level authentication is used automatically
        // This method is kept for potential rollback only

        $chatwootAuth = ChatwootAuth::where('user_id', Auth::id())->first();

        if (!$chatwootAuth || !$chatwootAuth->isValid()) {
            return false;
        }

        return $chatwootAuth;
    }

    /**
     * @deprecated No longer used - System-level auth is now used
     * Get Chatwoot auth headers for API requests (LEGACY)
     */
    protected function getChatwootAuthHeaders($chatwootAuth = null)
    {
        // OLD BEHAVIOR: Use per-user authentication headers
        // NEW BEHAVIOR: System-level authentication is used via ChatwootService
        // This method is kept for potential rollback only

        if (!$chatwootAuth) {
            $chatwootAuth = $this->checkChatwootAuth();
        }

        if (!$chatwootAuth) {
            return null;
        }

        return [
            'Authorization' => $chatwootAuth->authorization,
            'api_access_token' => $chatwootAuth->access_token,
        ];
    }

    public function index(Request $request)
    {
        // Clear cache if refresh parameter is present
        if ($request->has('refresh')) {
            Cache::forget('chatwoot_inboxes');
            Cache::forget('chatwoot_auth');
        }

        $user = Auth::user();
        $populatedInboxes = [];

        // Get channels based on user role and permissions
        if ($user->isSuperAdmin()) {
            // Super admin sees all channels from database
            $localChannels = \App\Models\Channel::active()->with(['conversations'])->get();
        } elseif ($user->isAdmin()) {
            // Admin sees only channels they have access to
            $localChannels = $user->accessibleChannels()->where('is_active', true)->with(['conversations'])->get();
        } else {
            // For agents and custom roles: direct channels OVERRIDE department channels
            // If user has direct channel assignments, use ONLY those
            $directChannels = $user->accessibleChannels()->where('is_active', true)->with(['conversations'])->get();

            if ($directChannels->isNotEmpty()) {
                // User has direct channels - use ONLY those (ignore department channels)
                $localChannels = $directChannels;
            } else {
                // No direct channels - fall back to department-based channels
                $localChannels = $user->departmentChannels()->where('is_active', true)->with(['conversations'])->get();
            }

            // If no channels available, show empty state
            if ($localChannels->isEmpty()) {
                return view('conversations.index', [
                    'inboxes' => [],
                    'apiConfig' => $this->getApiConfig()
                ]);
            }
        }

        // Fetch inboxes from Chatwoot API for additional data
        $chatwootInboxes = $this->fetchInboxes();
        $chatwootInboxesById = collect($chatwootInboxes)->keyBy('id');

        // Process each accessible channel
        foreach ($localChannels as $channel) {
            // Get corresponding Chatwoot inbox data if available
            $chatwootInbox = $chatwootInboxesById->get($channel->id);

            // Use the Chatwoot inbox ID for stats lookup
            $inboxId = $channel->id;
            $conversationStats = $this->getInboxStats($inboxId, $user);

            $populatedInboxes[] = [
                'id' => $inboxId,
                'local_id' => $channel->id,
                'name' => $chatwootInbox['name'] ?? $channel->name,
                'channel_type' => $chatwootInbox['channel_type'] ?? $channel->type,
                'channel_name' => $chatwootInbox['channel_name'] ?? $this->extractChannelName($chatwootInbox ?? ['channel_type' => $channel->type]),
                'description' => $chatwootInbox['description'] ?? $channel->description ?? '',
                'conversations_count' => $conversationStats['count'],
                'last_updated' => $conversationStats['last_updated'],
                'status' => $chatwootInbox['status'] ?? 'active',
                'working_hours_enabled' => $chatwootInbox['working_hours_enabled'] ?? false,
                'enable_auto_assignment' => $chatwootInbox['enable_auto_assignment'] ?? false,
                'phone_number' => $chatwootInbox['phone_number'] ?? '',
                'website_url' => $chatwootInbox['website_url'] ?? '',
                'greeting_enabled' => $chatwootInbox['greeting_enabled'] ?? false,
                'csat_survey_enabled' => $chatwootInbox['csat_survey_enabled'] ?? false,
                'enable_email_collect' => $chatwootInbox['enable_email_collect'] ?? false,
                'timezone' => $chatwootInbox['timezone'] ?? 'UTC',
                'events' => $this->getInboxEvents($inboxId),
                'has_access' => true // User has access since we filtered by permissions
            ];
        }

        return view('conversations.index', [
            'inboxes' => $populatedInboxes,
            'apiConfig' => $this->getApiConfig()
        ]);
    }

    public function inbox(Request $request, $inboxId)
    {
        // Get inbox details from Chatwoot API
        $inbox = $this->getInboxById($inboxId);

        if (!$inbox) {
            abort(404, 'Inbox not found');
        }

        // Get conversations for this inbox from local database
        $conversations = $this->getConversationsForInbox($inboxId, $request->get('status', 'open'));

        // Get inbox stats
        $inboxStats = $this->getInboxStats($inboxId, Auth::user());

        return view('conversations.inbox', [
            'inbox' => $inbox,
            'conversations' => $conversations,
            'inboxStats' => $inboxStats,
            'status' => $request->get('status', 'open')
        ]);
    }

    public function conversation($conversationId)
    {
        // Get conversation from local database with relationships
        $conversation = Conversation::with([
            'messages' => function ($query) {
                $query->orderBy('chatwoot_created_at', 'asc');
            },
            'client.countryCode',
            'user'
        ])->where('chatwoot_id', $conversationId)->first();

        if (!$conversation) {
            $conversation = Conversation::with([
                'messages' => function ($query) {
                    $query->orderBy('chatwoot_created_at', 'asc');
                },
                'client.countryCode',
                'user'
            ])->find($conversationId);
        }

        if (!$conversation) {
            abort(404, 'Conversation not found');
        }

        // Permission check
        $permissionService = app(ConversationPermissionService::class);
        if (!$permissionService->canView(Auth::user(), $conversation)) {
            abort(403, 'You do not have permission to view this conversation.');
        }

        // Ensure the conversation is assigned to the current user if not already assigned
        if (Auth::check() && !$conversation->user_id) {
            $conversation->update([
                'user_id' => Auth::id(),
            ]);
        }

        // Find the associated client using the conversation's method
        $client = $conversation->getAssociatedClient();

        // Process conversation data for view
        $conversationData = [
            'id' => $conversation->chatwoot_id,
            'display_id' => $conversation->display_id,
            'inbox_id' => $conversation->inbox_id,
            'status' => $conversation->status,
            'priority' => $conversation->priority,
            'channel_name' => $conversation->channel_name,
            'channel_type' => $conversation->channel_type,
            'contact_name' => $conversation->client?->display_name ?? 'Unknown Contact',
            'contact_email' => $conversation->client?->email,
            'contact_phone' => $conversation->client?->phone,
            'contact_avatar_url' => $conversation->client?->avatar_url,
            'assigned_agent_name' => $conversation->user?->name,
            'assigned_agent_email' => $conversation->user?->email,
            'last_activity_at' => $conversation->last_activity_at,
            'chatwoot_created_at' => $conversation->chatwoot_created_at,
            'chatwoot_updated_at' => $conversation->chatwoot_updated_at,
            'created_at' => $conversation->chatwoot_created_at ? $conversation->chatwoot_created_at->toISOString() : null,
            'meta' => [
                'sender' => [
                    'name' => $conversation->client?->display_name ?? 'Unknown Contact',
                    'email' => $conversation->client?->email,
                    'phone_number' => $conversation->client?->phone,
                    'avatar_url' => $conversation->client?->avatar_url
                ],
                'assignee' => [
                    'name' => $conversation->user?->name,
                    'email' => $conversation->user?->email
                ]
            ],
            'messages' => $conversation->messages->map(function ($message) {
                return [
                    'id' => $message->chatwoot_id,
                    'content' => $message->content,
                    'content_type' => $message->content_type,
                    'message_type' => $message->message_type,
                    'sender_type' => $message->sender_type,
                    'sender_name' => $message->sender_name,
                    'sender_email' => $message->sender_email,
                    'sender_avatar_url' => $message->sender_avatar_url,
                    'sender' => [
                        'name' => $message->sender_name,
                        'email' => $message->sender_email,
                        'avatar_url' => $message->sender_avatar_url
                    ],
                    'attachments' => $message->attachments,
                    'metadata' => $message->metadata,
                    'status' => $message->status,
                    'created_at' => $message->chatwoot_created_at ? $message->chatwoot_created_at->toISOString() : null,
                    'chatwoot_created_at' => $message->chatwoot_created_at,
                    'chatwoot_updated_at' => $message->chatwoot_updated_at,
                    'parent_message_id' => $message->parent_message_id,
                    'quoted_message_payload' => $message->quoted_message_payload,
                ];
            })->toArray()
        ];

        return view('conversations.show', [
            'conversationData' => $conversationData,
            'messages' => $conversationData['messages'],
            'client' => $client
        ]);
    }

    public function fetchInboxes()
    {
        // Check cache first
        if (Cache::has('chatwoot_inboxes')) {
            return Cache::get('chatwoot_inboxes');
        }

        try {
            // NEW: Use system-level authentication via ChatwootService
            $chatwootService = ChatwootService::withActiveConfig();
            $authHeaders = $chatwootService->getAuthHeaders();

            if (!$authHeaders) {
                Log::error('System authentication not configured for Chatwoot');
                return [];
            }

            // Get dynamic configuration
            $config = ChatwootConfiguration::getActiveConfig();
            if (!$config) {
                Log::error('No active Chatwoot configuration found');
                return [];
            }

            // Build API URL for inboxes
            $url = $config->getApiBaseUrl() . '/inboxes';

            // Make API request with system-level auth headers
            $response = Http::withHeaders($authHeaders)->get($url);

            if ($response->successful()) {
                $inboxes = $response->json('payload', []);

                // Cache for 10 minutes
                Cache::put('chatwoot_inboxes', $inboxes, 600);

                Log::info('Successfully fetched inboxes from Chatwoot', ['count' => count($inboxes)]);
                return $inboxes;
            } else {
                Log::error('Failed to fetch inboxes from Chatwoot', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);
                return [];
            }
        } catch (\Exception $e) {
            Log::error('Exception while fetching inboxes', ['error' => $e->getMessage()]);
            return [];
        }
    }

    public function getInboxById($inboxId)
    {
        $cachedInboxes = Cache::get('chatwoot_inboxes', []);
        $inbox = collect($cachedInboxes)->firstWhere('id', $inboxId);

        if ($inbox) {
            return $inbox;
        }

        $channel = Channel::find($inboxId);

        if (!$channel) {
            return null;
        }

        $chatwootData = null;
        if ($channel->chatwoot_inbox_id) {
            $chatwootData = collect($cachedInboxes)->firstWhere('id', $channel->chatwoot_inbox_id);
        }

        $configuration = $channel->configuration ?? [];

        return array_merge($chatwootData ?? [], [
            'id' => $channel->id,
            'name' => $channel->name,
            'channel_type' => $channel->type,
            'channel_name' => $channel->name,
            'description' => $channel->description,
            'instance_name' => $configuration['instance_name'] ?? null,
            'configuration' => $configuration,
        ]);
    }

    public function getInboxStats($inboxId, $user = null)
    {
        if ($user) {
            $query = $this->buildConversationQuery($user, $inboxId);
        } else {
            $query = Conversation::where('channel_id', $inboxId);
        }

        return [
            'count' => $query->count(),
            'last_updated' => $query->max('last_activity_at')
        ];
    }

    public function getInboxEvents($inboxId)
    {
        // Get recent webhook events for this inbox
        $recentConversations = Conversation::where('channel_id', $inboxId)
            ->orderBy('last_activity_at', 'desc')
            ->limit(5)
            ->get();

        $events = [];
        foreach ($recentConversations as $conversation) {
            $events[] = [
                'type' => 'conversation_updated',
                'time' => $conversation->last_activity_at,
                'description' => "Conversation #{$conversation->display_id} updated"
            ];
        }

        return $events;
    }

    public function getConversationsForInbox($inboxId, $status = 'open')
    {
        $query = Conversation::where('channel_id', $inboxId);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $conversations = $query->with(['client', 'latestMessage', 'user'])
            ->orderBy('last_activity_at', 'desc')
            ->get();

        return $conversations->map(function ($conversation) {
            return [
                'id' => $conversation->chatwoot_id ?? $conversation->id,
                'display_id' => $conversation->display_id,
                'chatwoot_id' => $conversation->chatwoot_id,
                'status' => $conversation->status,
                'priority' => $conversation->priority,
                'contact_name' => $conversation->client?->display_name ?? 'Unknown Contact',
                'contact_email' => $conversation->client?->email,
                'contact_phone' => $conversation->client?->phone,
                'contact_avatar_url' => $conversation->client?->avatar_url,
                'assigned_agent_name' => $conversation->user?->name,
                'assigned_agent_email' => $conversation->user?->email,
                'last_activity_at' => $conversation->last_activity_at,
                'chatwoot_created_at' => $conversation->chatwoot_created_at,
                'chatwoot_updated_at' => $conversation->chatwoot_updated_at,
                'message_count' => $conversation->message_count,
                'unread_count' => $conversation->unread_count,
                'is_active' => $conversation->is_active,
                'status_badge' => $conversation->status_badge,
                'priority_badge' => $conversation->priority_badge,
                'meta' => [
                    'sender' => [
                        'name' => $conversation->client?->display_name ?? 'Unknown Contact',
                        'email' => $conversation->client?->email,
                        'phone_number' => $conversation->client?->phone,
                        'avatar_url' => $conversation->client?->avatar_url
                    ],
                    'assignee' => [
                        'name' => $conversation->user?->name,
                        'email' => $conversation->user?->email
                    ]
                ]
            ];
        })->toArray();
    }

    private function getMessagesForConversation($conversationId)
    {
        $messages = Message::where('chatwoot_conversation_id', $conversationId)
            ->with('messageAttachments') // Load attachment relationships
            ->orderBy('chatwoot_created_at', 'asc')
            ->get();

        return $messages->map(function ($message) {
            // Get uploaded attachments from the database
            $uploadedAttachments = $message->messageAttachments->map(function ($attachment) {
                return [
                    'id' => $attachment->id,
                    'filename' => $attachment->original_filename,
                    'file_type' => $attachment->file_type,
                    'file_size' => $attachment->file_size,
                    'file_size_formatted' => $attachment->file_size_formatted,
                    'mime_type' => $attachment->mime_type,
                    'is_image' => $attachment->is_image,
                    'preview_url' => $attachment->preview_url,
                    'download_url' => $attachment->download_url,
                ];
            })->toArray();

            return [
                'id' => $message->chatwoot_id,
                'content' => $message->content,
                'content_type' => $message->content_type,
                'message_type' => $message->message_type,
                'sender_type' => $message->sender_type,
                'sender_name' => $message->sender_name,
                'sender_email' => $message->sender_email,
                'sender_avatar_url' => $message->sender_avatar_url,
                'attachments' => $message->attachments, // Legacy JSON attachments
                'uploaded_attachments' => $uploadedAttachments, // New database attachments
                'metadata' => $message->metadata,
                'status' => $message->status,
                'chatwoot_created_at' => $message->chatwoot_created_at,
                'chatwoot_updated_at' => $message->chatwoot_updated_at,
                'parent_message_id' => $message->parent_message_id,
                'quoted_message_payload' => $message->quoted_message_payload,
            ];
        })->toArray();
    }

    private function authenticateWithChatwoot()
    {
        // Check cache first
        if (Cache::has('chatwoot_auth')) {
            return Cache::get('chatwoot_auth');
        }

        try {
            // Get dynamic configuration
            $config = ChatwootConfiguration::getActiveConfig();
            if (!$config) {
                Log::error('No active Chatwoot configuration found for authentication');
                return null;
            }

            $response = Http::post($config->chatwoot_api_host . '/auth/sign_in', [
                'email' => $config->chatwoot_email,
                'password' => $config->chatwoot_password
            ]);

            if ($response->successful()) {
                $authorization = $response->header('Authorization');
                $uid = $response->header('uid');
                $data = $response->json('data', []);
                $apiAccessToken = $data['access_token'] ?? null;

                if ($authorization && $apiAccessToken) {
                    $authData = [
                        'authorization' => $authorization,
                        'uid' => $uid,
                        'api_access_token' => $apiAccessToken
                    ];

                    // Cache for 50 minutes (Chatwoot tokens typically expire in 1 hour)
                    Cache::put('chatwoot_auth', $authData, 3000);

                    Log::info('Successfully authenticated with Chatwoot');
                    return $authData;
                }
            }

            Log::error('Failed to authenticate with Chatwoot', [
                'status' => $response->status(),
                'response' => $response->body()
            ]);
            return null;
        } catch (\Exception $e) {
            Log::error('Exception during Chatwoot authentication', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function buildApiUrl($endpoint)
    {
        $config = ChatwootConfiguration::getActiveConfig();
        if (!$config) {
            return null;
        }

        return $config->getApiBaseUrl() . '/' . $endpoint;
    }

    public function extractChannelName($inbox)
    {
        if (isset($inbox['channel']['name'])) {
            return $inbox['channel']['name'];
        }

        if (isset($inbox['channel_type'])) {
            $channelType = $inbox['channel_type'];
            if (str_contains($channelType, 'Whatsapp'))
                return 'WhatsApp';
            if (str_contains($channelType, 'Telegram'))
                return 'Telegram';
            if (str_contains($channelType, 'Facebook') || str_contains($channelType, 'Messenger'))
                return 'Facebook';
            if (str_contains($channelType, 'Website') || str_contains($channelType, 'Web'))
                return 'Website';
            if (str_contains($channelType, 'Email'))
                return 'Email';
            if (str_contains($channelType, 'Instagram'))
                return 'Instagram';
            if (str_contains($channelType, 'Twitter'))
                return 'Twitter';
            if (str_contains($channelType, 'Line'))
                return 'Line';
            if (str_contains($channelType, 'Viber'))
                return 'Viber';
        }

        return 'Unknown Channel';
    }

    private function getApiConfig()
    {
        $config = $this->getChatwootConfig();

        if (!$config) {
            return [
                'error' => 'No valid Chatwoot configuration found'
            ];
        }

        return [
            'host' => $config->chatwoot_host,
            'api_host' => $config->chatwoot_api_host,
            'api_version' => $config->chatwoot_api_version,
            'account_id' => $config->chatwoot_account_id,
            'webhook_urls' => [
                'conversation' => url('/api/webhook/conversation'),
                'contact' => url('/api/webhook/contact')
            ]
        ];
    }

    // Static helper methods for UI display
    public static function getChannelIcon($channelType)
    {
        if (str_contains($channelType, 'Whatsapp'))
            return 'mdi-whatsapp';
        if (str_contains($channelType, 'Telegram'))
            return 'mdi-send'; // Paper plane icon for Telegram
        if (str_contains($channelType, 'Facebook') || str_contains($channelType, 'Messenger'))
            return 'mdi-facebook-messenger';
        if (str_contains($channelType, 'Website') || str_contains($channelType, 'Web'))
            return 'mdi-web';
        if (str_contains($channelType, 'Email'))
            return 'mdi-email';
        if (str_contains($channelType, 'Instagram'))
            return 'mdi-instagram';
        if (str_contains($channelType, 'Twitter'))
            return 'mdi-twitter';
        if (str_contains($channelType, 'Line'))
            return 'mdi-chat';
        if (str_contains($channelType, 'Viber'))
            return 'mdi-message-text';
        return 'mdi-message-text';
    }

    public static function getChannelColor($channelType)
    {
        if (str_contains($channelType, 'Whatsapp'))
            return '#25D366';
        if (str_contains($channelType, 'Telegram'))
            return '#0088cc';
        if (str_contains($channelType, 'Facebook') || str_contains($channelType, 'Messenger'))
            return '#0084ff';
        if (str_contains($channelType, 'Website') || str_contains($channelType, 'Web'))
            return '#6c757d';
        if (str_contains($channelType, 'Email'))
            return '#dc3545';
        if (str_contains($channelType, 'Instagram'))
            return '#E4405F';
        if (str_contains($channelType, 'Twitter'))
            return '#1DA1F2';
        if (str_contains($channelType, 'Line'))
            return '#00B900';
        if (str_contains($channelType, 'Viber'))
            return '#7360F2';
        return '#6c757d';
    }

    public static function getChannelName($channelType)
    {
        if (str_contains($channelType, 'Whatsapp'))
            return 'WhatsApp';
        if (str_contains($channelType, 'Telegram'))
            return 'Telegram';
        if (str_contains($channelType, 'Facebook') || str_contains($channelType, 'Messenger'))
            return 'Facebook';
        if (str_contains($channelType, 'Website') || str_contains($channelType, 'Web'))
            return 'Website';
        if (str_contains($channelType, 'Email'))
            return 'Email';
        if (str_contains($channelType, 'Instagram'))
            return 'Instagram';
        if (str_contains($channelType, 'Twitter'))
            return 'Twitter';
        if (str_contains($channelType, 'Line'))
            return 'Line';
        if (str_contains($channelType, 'Viber'))
            return 'Viber';
        return 'Unknown Channel';
    }

    /**
     * Sync conversations from Chatwoot API (Optimized with bulk inserts)
     */
    public function sync(Request $request)
    {
        try {
            Log::info('Starting optimized conversation sync from Chatwoot API');

            // NEW: Use system-level authentication
            // Get authentication headers from system-level ChatwootService
            $chatwootService = ChatwootService::withActiveConfig();
            $authHeaders = $chatwootService->getAuthHeaders();

            if (!$authHeaders) {
                return response()->json([
                    'success' => false,
                    'error' => 'System authentication not configured. Please run: php artisan chatwoot:init-system-auth'
                ], 401);
            }

            // Get sync mode: update_existing = true means sync all messages (slower but complete)
            // update_existing = false means only new messages (faster)
            $updateExisting = $request->input('update_existing', true); // Default to true for complete sync
            $syncClients = $request->input('sync_clients', true); // Default to true - sync clients first

            // Use the optimized sync service
            $syncService = new ConversationSyncService($authHeaders, $updateExisting);
            $result = $syncService->syncConversations(
                maxPages: $request->input('max_pages', 50),
                perPage: $request->input('per_page', 25),
                syncClients: $syncClients
            );

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'error' => $result['error'] ?? 'Sync failed',
                    'stats' => $result['stats'] ?? []
                ], 500);
            }

            $stats = $result['stats'];

            return response()->json([
                'success' => true,
                'message' => $result['message'] ?? 'Conversations synced successfully',
                'mode' => $updateExisting ? 'complete_sync' : 'fast_sync',
                'time_taken' => $result['time_taken'] ?? 0,
                'conversations_imported' => $stats['conversations_imported'],
                'conversations_updated' => $stats['conversations_updated'],
                'messages_imported' => $stats['messages_imported'],
                'messages_updated' => $stats['messages_updated'] ?? 0,
                'messages_skipped' => $stats['messages_skipped'],
                'clients_from_api' => ($stats['clients_imported'] ?? 0) + ($stats['clients_updated'] ?? 0),
                'clients_from_conversations' => ($stats['clients_created_from_conversations'] ?? 0) + ($stats['clients_updated_from_conversations'] ?? 0),
                'total_clients' => ($stats['clients_imported'] ?? 0) + ($stats['clients_updated'] ?? 0) + ($stats['clients_created_from_conversations'] ?? 0) + ($stats['clients_updated_from_conversations'] ?? 0),
                'errors' => $stats['errors'],
                'total_conversations' => $stats['conversations_imported'] + $stats['conversations_updated']
            ]);

        } catch (\Exception $e) {
            Log::error('Error syncing conversations', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Sync failed: ' . $e->getMessage()
            ], 500);
        }
    }


    /**
     * Get Bearer token for Chatwoot API (same as ContactController)
     */
    private function getChatwootBearerToken()
    {
        try {
            // Check if we have a cached token
            $cacheKey = 'chatwoot_bearer_token';
            $cachedToken = Cache::get($cacheKey);

            if ($cachedToken) {
                Log::info('Using cached Chatwoot bearer token for conversations');
                return $cachedToken;
            }

            Log::info('Attempting Chatwoot authentication for conversations');

            // Retry logic for rate limiting
            $maxRetries = 3;
            $retryDelay = 2;

            // Get dynamic configuration
            $config = ChatwootConfiguration::getActiveConfig();
            if (!$config) {
                Log::error('No active Chatwoot configuration found for authentication');
                return null;
            }

            for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
                $response = Http::post($config->chatwoot_api_host . '/auth/sign_in', [
                    'email' => $config->chatwoot_email,
                    'password' => $config->chatwoot_password,
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $accessToken = $data['data']['access_token'] ?? null;

                    if ($accessToken) {
                        // Cache the token for 30 minutes
                        Cache::put($cacheKey, $accessToken, now()->addMinutes(30));

                        Log::info('Bearer token cached successfully for conversations');
                        return $accessToken;
                    }
                }

                // Handle rate limiting (429 status)
                if ($response->status() === 429) {
                    if ($attempt < $maxRetries) {
                        Log::warning('Rate limited, retrying in ' . $retryDelay . ' seconds');
                        sleep($retryDelay);
                        $retryDelay *= 2;
                        continue;
                    }
                }

                Log::error('Chatwoot authentication failed', [
                    'attempt' => $attempt,
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);

                if ($attempt < $maxRetries) {
                    sleep(1);
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Chatwoot authentication error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Show the new chat interface
     *
     * NEW BEHAVIOR: No per-user authentication check required
     * System-level authentication is used automatically
     */
    public function chat(Request $request)
    {
        // NEW: Use system-level authentication
        // Get system auth for display purposes (show system account info)
        $systemAuth = ChatwootAuth::getValidSystemAuth();

        if ($request->has('conversation')) {
            $conversationId = $request->input('conversation');
            // Try to find by chatwoot_id or standard id
            $conversation = Conversation::where('chatwoot_id', $conversationId)->first();
            if (!$conversation) {
                $conversation = Conversation::find($conversationId);
            }

            if ($conversation) {
                $permissionService = app(ConversationPermissionService::class);
                if (!$permissionService->canView(Auth::user(), $conversation)) {
                    abort(403, 'You do not have permission to view this conversation.');
                }
            }
        }

        return view('conversations.chat', [
            'chatwootAuth' => $systemAuth // Pass system auth for display
        ]);
    }
    /**
     * Get channels data for API - respects user access permissions
     */
    public function getChannels()
    {
        try {
            $user = Auth::user();
            $channels = [];

            // Get channels based on user role and permissions
            if ($user->isSuperAdmin()) {
                // Super admin sees all channels from database
                $localChannels = \App\Models\Channel::active()->with(['conversations'])->get();
            } elseif ($user->isAdmin()) {
                // Admin sees only channels they have access to
                $localChannels = $user->accessibleChannels()->where('is_active', true)->with(['conversations'])->get();
            } else {
                // For agents and custom roles: direct channels OVERRIDE department channels
                $directChannels = $user->accessibleChannels()->where('is_active', true)->with(['conversations'])->get();

                if ($directChannels->isNotEmpty()) {
                    $localChannels = $directChannels;
                } else {
                    $localChannels = $user->departmentChannels()->where('is_active', true)->with(['conversations'])->get();
                }
            }
            // Fetch Chatwoot inboxes to get additional data
            $chatwootInboxes = $this->fetchInboxes();
            $chatwootInboxesById = collect($chatwootInboxes)->keyBy('id');

            // Note: "All" channel tab is rendered by frontend JavaScript, not from API

            foreach ($localChannels as $channel) {
                $chatwootInbox = null;
                if ($channel->chatwoot_inbox_id) {
                    $chatwootInbox = $chatwootInboxesById->get($channel->chatwoot_inbox_id);
                }

                $channelType = $channel->type ?? ($chatwootInbox['channel_type'] ?? 'unknown');
                $channelLabel = $chatwootInbox['name'] ?? $channel->name;
                $conversationStats = $this->getInboxStats($channel->id, $user);
                $configuration = is_array($channel->configuration) ? $channel->configuration : ($channel->configuration ?? []);

                // Determine icon and color based on channel type
                $icon = 'mdi-message-text';
                $color = 'primary';

                if (stripos($channelType, 'whatsapp') !== false || stripos($channelLabel, 'WhatsApp') !== false) {
                    $icon = 'mdi-whatsapp';
                    $color = 'success';
                } elseif (stripos($channelType, 'facebook') !== false) {
                    $icon = 'mdi-facebook';
                    $color = 'primary';
                } elseif (stripos($channelType, 'telegram') !== false) {
                    $icon = 'mdi-send'; // Paper plane icon for Telegram
                    $color = 'info';
                } elseif (stripos($channelType, 'email') !== false) {
                    $icon = 'mdi-email';
                    $color = 'danger';
                } elseif (stripos($channelType, 'website') !== false || stripos($channelType, 'widget') !== false) {
                    $icon = 'mdi-web';
                    $color = 'secondary';
                }

                $channels[] = [
                    'id' => $channel->id,
                    'local_id' => $channel->id,
                    'name' => $channelLabel,
                    'short_code' => $channel->short_code,
                    'channel_type' => $channelType,
                    'channel_name' => $channelLabel,
                    'type' => $channelType,
                    'icon' => $icon,
                    'color' => $color,
                    'count' => $conversationStats['count'],
                    'description' => $channel->description ?? '',
                    'instance_name' => $configuration['instance_name'] ?? null,
                    'configuration' => $configuration,
                    'has_access' => true // User has access since we filtered by permissions
                ];
            }

            return response()->json([
                'success' => true,
                'channels' => $channels
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching channels: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch channels'
            ], 500);
        }
    }

    /**
     * Get conversations for a specific channel - respects user access permissions
     *
     * FILTERING STRATEGY:
     * - ALL filtering is done on FRONTEND (see chat.blade.php -> applyFilter() method)
     * - Backend returns ALL accessible conversations (no filtering)
     * - Frontend filters in memory for instant switching
     * - This reduces API calls by ~80% and provides instant filter switching
     *
     * NOTE: The $filter parameter is ignored and kept only for API backward compatibility.
     *       If you need server-side filtering in the future, see applyCfilteronversationFilter() helper.
     */
    // public function getChannelConversations($channelId, Request $request)
    // {
    //     try {
    //         $user = Auth::user();

    //         Log::info('Loading conversations for channel', [
    //             'channel_id' => $channelId,
    //             'user_id' => $user->id,
    //             'user_role' => $user->roles->pluck('name')->first()
    //         ]);

    //         // Filter parameter is accepted but ignored (frontend handles filtering)
    //         // $filter = $request->get('filter', 'all');

    //         // Check channel access (DRY method)
    //         if (!$this->checkChannelAccess($user, $channelId)) {
    //             Log::warning('User does not have access to channel', [
    //                 'channel_id' => $channelId,
    //                 'user_id' => $user->id
    //             ]);
    //             return response()->json([
    //                 'success' => false,
    //                 'error' => 'You do not have access to this channel'
    //             ], 403);
    //         }

    //         // Build base query - returns ALL accessible conversations
    //         $query = $this->buildConversationQuery($user, $channelId);

    //         // NO backend filtering - frontend handles all filtering for performance
    //         // If you need server-side filtering, uncomment below:
    //         // $filter = $request->get('filter', 'all');
    //         // $this->applyConversationFilter($query, $filter, $user);

    //         // ✅ FIX: Load conversations WITHOUT messages first to avoid MySQL memory error
    //         // UPDATED: Load owner and assistants for multiple agent assignment
    //         $conversations = $query->with(['client.countryCode', 'channel', 'tags' => function ($query) {
    //                 $query->select('tags.id', 'tags.name', 'tags.color');
    //             }, 'labels' => function ($query) use ($user) {
    //                 // Load labels based on user role
    //                 $query->select('labels.id', 'labels.name', 'labels.color', 'labels.is_global', 'labels.created_by');

    //                 // Super Admin sees all labels, others see only accessible labels
    //                 if (!$user->hasRole('super_admin')) {
    //                     $query->where(function ($q) use ($user) {
    //                         $q->where('is_global', true)
    //                           ->orWhere('created_by', $user->id);
    //                     });
    //                 }
    //             }, 'pinnedByUser', 'owner:id,name,email', 'assistants:id,name,email'])
    //             ->orderByPinned()
    //             ->get();

    //         // ✅ FIX: Load latest messages separately using efficient query (avoids window functions)
    //         $conversationIds = $conversations->pluck('id')->toArray();
    //         $latestMessages = collect();

    //         if (!empty($conversationIds)) {
    //             // Get latest message per conversation using grouped query (exclude soft-deleted messages)
    //             $latestMessages = \App\Models\Message::whereIn('conversation_id', $conversationIds)
    //                 ->whereNull('deleted_at')
    //                 ->select('id', 'conversation_id', 'content', 'message_type', 'sender_type', 'chatwoot_created_at', 'created_at', 'deleted_at')
    //                 ->get()
    //                 ->groupBy('conversation_id')
    //                 ->map(function ($messages) {
    //                     // Sort and get the latest message
    //                     return $messages->sortByDesc(function ($message) {
    //                         return $message->chatwoot_created_at ?? $message->created_at;
    //                     })->first();
    //                 });
    //         }

    //         // Attach latest messages to conversations
    //         foreach ($conversations as $conversation) {
    //             $latestMessage = $latestMessages->get($conversation->id);
    //             $conversation->setRelation('messages', $latestMessage ? collect([$latestMessage]) : collect());
    //         }

    //         // ✅ FIX: Pre-load incoming and outgoing messages to avoid N+1 queries
    //         $lastIncomingMessages = collect();
    //         $lastOutgoingMessages = collect();

    //         if (!empty($conversationIds)) {
    //             // Load all incoming messages (exclude soft-deleted messages)
    //             $lastIncomingMessages = \App\Models\Message::whereIn('conversation_id', $conversationIds)
    //                 ->where('message_type', 'incoming')
    //                 ->whereNull('deleted_at')
    //                 ->select('id', 'conversation_id', 'content', 'message_type', 'sender_type', 'chatwoot_created_at', 'created_at', 'deleted_at')
    //                 ->get()
    //                 ->groupBy('conversation_id')
    //                 ->map(function ($messages) {
    //                     return $messages->sortByDesc(function ($message) {
    //                         return $message->chatwoot_created_at ?? $message->created_at;
    //                     })->first();
    //                 });

    //             // Load all outgoing messages (exclude soft-deleted messages)
    //             $lastOutgoingMessages = \App\Models\Message::whereIn('conversation_id', $conversationIds)
    //                 ->where('message_type', 'outgoing')
    //                 ->whereNull('deleted_at')
    //                 ->select('id', 'conversation_id', 'content', 'message_type', 'sender_type', 'chatwoot_created_at', 'created_at', 'deleted_at')
    //                 ->get()
    //                 ->groupBy('conversation_id')
    //                 ->map(function ($messages) {
    //                     return $messages->sortByDesc(function ($message) {
    //                         return $message->chatwoot_created_at ?? $message->created_at;
    //                     })->first();
    //                 });
    //         }

    //         $formattedConversations = $conversations->map(function ($conversation) use ($user, $lastIncomingMessages, $lastOutgoingMessages) {
    //             $lastMessage = $conversation->messages->first();

    //             // ✅ FIX: Get pre-loaded messages instead of querying
    //             $lastIncomingMessage = $lastIncomingMessages->get($conversation->id);
    //             $lastOutgoingMessage = $lastOutgoingMessages->get($conversation->id);

    //             return [
    //                 'id' => $conversation->id,
    //                 'chatwoot_id' => $conversation->chatwoot_id,
    //                 'display_id' => $conversation->display_id ?? $conversation->chatwoot_id,
    //                 'contact' => [
    //                     'id' => $conversation->client?->id,
    //                     'name' => $this->sanitizeUtf8($conversation->client?->display_name ?: 'Unknown Contact'),
    //                     'email' => $this->sanitizeUtf8($conversation->client?->email),
    //                     'phone' => $this->sanitizeUtf8($conversation->client?->formatted_phone ?? $conversation->client?->phone),
    //                     'avatar' => $this->sanitizeUtf8($conversation->client?->avatar_url),
    //                     'client_id' => $conversation->client?->client_id,
    //                     'lead_id' => $conversation->client?->lead_id,
    //                     'is_ai_active' => $conversation->client?->is_ai_active ?? false,
    //                     'ai_followup' => $conversation->client?->ai_followup ?? false
    //                 ],
    //                 'status' => $conversation->status,
    //                 'priority' => $conversation->priority,
    //                 'is_pinned' => $conversation->is_pinned,
    //                 'pinned_at' => $conversation->pinned_at?->toISOString(),
    //                 'pinned_by' => $conversation->pinned_by,
    //                 'pinned_by_name' => $this->sanitizeUtf8($conversation->pinnedByUser?->name),
    //                 // UPDATED: Multiple Agent Assignment
    //                 'assigned_agent_id' => $conversation->user_id, // Keep for backward compatibility
    //                 'assigned_agent_name' => $this->sanitizeUtf8($conversation->user?->name), // Keep for backward compatibility
    //                 'assigned_agent_email' => $this->sanitizeUtf8($conversation->user?->email), // Keep for backward compatibility
    //                 'owner_id' => $conversation->owner_id,
    //                 'owner' => $conversation->owner ? [
    //                     'id' => $conversation->owner->id,
    //                     'name' => $this->sanitizeUtf8($conversation->owner->name),
    //                     'email' => $this->sanitizeUtf8($conversation->owner->email),
    //                 ] : null,
    //                 'assistants' => $conversation->assistants->map(function ($assistant) {
    //                     return [
    //                         'id' => $assistant->id,
    //                         'name' => $this->sanitizeUtf8($assistant->name),
    //                         'email' => $this->sanitizeUtf8($assistant->email),
    //                     ];
    //                 }),
    //                 'is_user_owner' => $conversation->owner_id == $user->id,
    //                 'is_user_assistant' => $conversation->assistants->contains('id', $user->id),
    //                 'last_activity_human_differ' => Conversation::getLastActivityAtHumanDiffer($conversation),
    //                 'last_activity' => $conversation->last_activity_at?->toISOString(),
    //                 'created_at' => $conversation->chatwoot_created_at?->toISOString() ?? $conversation->created_at?->toISOString(), // Conversation creation date
    //                 'last_message_at' => $lastMessage?->created_at?->toISOString() ?? $conversation->last_activity_at?->toISOString(),
    //                 'last_message_type' => $lastMessage?->message_type, // 'incoming' or 'outgoing'
    //                 'last_incoming_message_at' => $lastIncomingMessage?->created_at?->toISOString(), // For 24-hour window calculation
    //                 'last_outgoing_message_at' => $lastOutgoingMessage?->created_at?->toISOString(), // Last agent message
    //                 'preview' => $this->sanitizeUtf8($lastMessage ?
    //                     substr(strip_tags(SummaryFormatter::formatSummary($lastMessage->content) ?? ''), 0, 50) :
    //                     'No messages yet'),
    //                 'unread_count' => $conversation->getUnreadCount(), // Show ALL unread messages
    //                 'channel_id' => $conversation->channel_id, // Add channel_id for template loading
    //                 'channel' => [
    //                     'id' => $conversation->channel_id,
    //                     'name' => $this->sanitizeUtf8($conversation->channel?->name ?? 'Unknown Channel'),
    //                     'type' => $conversation->channel?->type
    //                 ],
    //                 'tags' => $conversation->tags->map(function ($tag) {
    //                     return [
    //                         'id' => $tag->id,
    //                         'name' => $this->sanitizeUtf8($tag->name),
    //                         'color' => $this->sanitizeUtf8($tag->color)
    //                     ];
    //                 }),
    //                 'labels' => $conversation->labels->map(function ($label) {
    //                     return [
    //                         'id' => $label->id,
    //                         'name' => $this->sanitizeUtf8($label->name),
    //                         'color' => $this->sanitizeUtf8($label->color),
    //                         'is_global' => $label->is_global,
    //                         'created_by' => $label->created_by
    //                     ];
    //                 })
    //             ];
    //         });

    //         return response()->json([
    //             'success' => true,
    //             'conversations' => $formattedConversations
    //         ]);
    //     } catch (\Exception $e) {
    //         Log::error('Error fetching channel conversations', [
    //             'message' => $e->getMessage(),
    //             'file' => $e->getFile(),
    //             'line' => $e->getLine(),
    //             'trace' => $e->getTraceAsString(),
    //             'channel_id' => $channelId,
    //             'user_id' => Auth::id()
    //         ]);
    //         return response()->json([
    //             'success' => false,
    //             'error' => 'Failed to fetch conversations: ' . $e->getMessage()
    //         ], 500);
    //     }
    // }


    public function getChannelConversations($channelId, Request $request)
    {
        try {
            DB::enableQueryLog();
            $user = Auth::user();

            Log::info('Loading conversations for channel', [
                'channel_id' => $channelId,
                'user_id' => $user->id,
                'user_role' => $user->roles->pluck('name')->first()
            ]);

            // Check channel access
            if (!$this->checkChannelAccess($user, $channelId)) {
                Log::warning('User does not have access to channel', [
                    'channel_id' => $channelId,
                    'user_id' => $user->id
                ]);
                return response()->json([
                    'success' => false,
                    'error' => 'You do not have access to this channel'
                ], 403);
            }

            // 1. Build and run the base conversation query (Lightweight)
            $query = $this->buildConversationQuery($user, $channelId);

            // Apply pagination if requested
            $limit = $request->input('limit');
            $skip = $request->input('skip');

            if ($limit) {
                $query->limit((int) $limit);
            }
            if ($skip) {
                // MySQL requires a LIMIT to be present if OFFSET is used
                if (!$limit) {
                    $query->limit(1000000); // Large enough to get everything else
                }
                $query->offset((int) $skip);
            }

            $conversations = $query->with([
                'client.countryCode',
                'channel' => function ($query) {
                    $query->select('channels.id', 'channels.name', 'channels.type');
                },
                'tags' => function ($query) {
                    $query->select('tags.id', 'tags.name', 'tags.color');
                },
                'labels' => function ($query) use ($user) {
                    $query->select('labels.id', 'labels.name', 'labels.color', 'labels.is_global', 'labels.created_by');
                    if (!$user->hasRole('super_admin')) {
                        $query->where(function ($q) use ($user) {
                            $q->where('is_global', true)
                                ->orWhere('created_by', $user->id);
                        });
                    }
                },
                'groupParticipants' => function ($query) {
                    $query->where('is_active', true);
                },
                'pinnedByUser',
                'owner:id,name,email',
                'assistants:id,name,email',
                'user:id,name,email'
            ])
                ->withCount([
                    'groupParticipants as active_participants_count' => function ($query) {
                        $query->where('is_active', true)
                            ->where('status', 'active')
                            ->where('participant_phone', 'not like', '%@g.us');
                    }
                ])
                ->orderByPinned()
                ->get();

            if ($conversations->isEmpty()) {
                return response()->json(['success' => true, 'conversations' => []]);
            }

            $conversationIds = $conversations->pluck('id')->toArray();

            // 2. CONSOLIDATED OPTIMIZATION: Fetch ALL message metadata in one single query
            // Instead of correlated subqueries in the main loop or separate unread count queries,
            // we do one GROUP BY query with conditional aggregation.
            $messageStats = \App\Models\Message::whereIn('conversation_id', $conversationIds)
                ->whereNull('deleted_at')
                ->groupBy('conversation_id')
                ->selectRaw('
                    conversation_id,
                    MAX(id) as latest_message_id,
                    MAX(CASE WHEN message_type = "incoming" THEN id END) as last_incoming_id,
                    MAX(CASE WHEN message_type = "outgoing" THEN id END) as last_outgoing_id,
                    SUM(CASE WHEN message_type = "incoming" AND sender_type = "contact" AND mark_as_read = 0 THEN 1 ELSE 0 END) as unread_count
                ')
                ->get()
                ->keyBy('conversation_id');

            // 3. Batch load the actual message content for the IDs identified
            $allMessageIds = $messageStats->pluck('latest_message_id')
                ->merge($messageStats->pluck('last_incoming_id'))
                ->merge($messageStats->pluck('last_outgoing_id'))
                ->filter()
                ->unique()
                ->toArray();

            $messages = !empty($allMessageIds)
                ? \App\Models\Message::whereIn('id', $allMessageIds)
                    ->select('id', 'content', 'message_type', 'sender_type', 'created_at', 'chatwoot_created_at', 'conversation_id')
                    ->get()
                    ->keyBy('id')
                : collect();

            // 4. Transform and map the data
            $formattedConversations = $conversations->map(function ($conversation) use ($user, $messages, $messageStats) {
                $stats = $messageStats->get($conversation->id);

                $lastMessage = $stats ? $messages->get($stats->latest_message_id) : null;
                $lastIncomingMessage = $stats ? $messages->get($stats->last_incoming_id) : null;
                $lastOutgoingMessage = $stats ? $messages->get($stats->last_outgoing_id) : null;
                $unreadCount = $stats ? (int) $stats->unread_count : 0;
                $conversationMetadata = $conversation->metadata ?? [];
                $telegramDeletedFromApp = (bool) data_get($conversationMetadata, 'telegram_deleted_from_app', false);
                $telegramDeletedNotice = $telegramDeletedFromApp
                    ? (string) data_get($conversationMetadata, 'telegram_deleted_notice', 'This group was deleted from the Telegram app.')
                    : null;

                $displayName = $this->resolveConversationDisplayName($conversation);

                return [
                    'id' => $conversation->id,
                    'chatwoot_id' => $conversation->chatwoot_id,
                    'display_id' => $conversation->display_id ?? $conversation->chatwoot_id,
                    'contact' => [
                        'id' => $conversation->client?->id,
                        'name' => $this->sanitizeUtf8($displayName),
                        'email' => $this->sanitizeUtf8($conversation->client?->email),
                        'phone' => $this->sanitizeUtf8($conversation->client?->formatted_phone ?? $conversation->client?->phone),
                        'avatar' => $this->sanitizeUtf8($conversation->client?->avatar_url),
                        'client_id' => $conversation->client?->client_id,
                        'lead_id' => $conversation->client?->lead_id,
                        'is_ai_active' => $conversation->client?->is_ai_active ?? false,
                        'ai_followup' => $conversation->client?->ai_followup ?? false
                    ],
                    'is_group_chat' => $conversation->is_group_chat ?? false,
                    'group_name' => $conversation->is_group_chat ? $this->sanitizeUtf8($conversation->group_name ?? $conversation->contact_display_name) : null,
                    'group_id' => $conversation->is_group_chat ? $conversation->group_id : null,
                    'participants_count' => $this->resolveParticipantsCount($conversation),
                    'telegram_deleted_from_app' => $telegramDeletedFromApp,
                    'telegram_deleted_notice' => $telegramDeletedNotice,
                    'status' => $conversation->status,
                    'priority' => $conversation->priority,
                    'is_pinned' => $conversation->is_pinned,
                    'is_favorite' => $conversation->is_favorite,
                    'pinned_at' => $conversation->pinned_at?->toISOString(),
                    'pinned_by' => $conversation->pinned_by,
                    'pinned_by_name' => $this->sanitizeUtf8($conversation->pinnedByUser?->name),
                    'assigned_agent_id' => $conversation->user_id ?? $conversation->owner_id,
                    'assigned_agent_name' => $this->sanitizeUtf8($conversation->user?->name),
                    'assigned_agent_email' => $this->sanitizeUtf8($conversation->user?->email),
                    'owner_id' => $conversation->owner_id,
                    'owner' => $conversation->owner ? [
                        'id' => $conversation->owner->id,
                        'name' => $this->sanitizeUtf8($conversation->owner->name),
                        'email' => $this->sanitizeUtf8($conversation->owner->email),
                    ] : null,
                    'assistants' => $conversation->assistants->map(function ($assistant) {
                        return [
                            'id' => $assistant->id,
                            'name' => $this->sanitizeUtf8($assistant->name),
                            'email' => $this->sanitizeUtf8($assistant->email),
                        ];
                    }),
                    'is_user_owner' => $conversation->owner_id == $user->id,
                    'is_user_assistant' => $conversation->assistants->contains('id', $user->id),
                    'last_activity_human_differ' => Conversation::getLastActivityAtHumanDiffer($conversation),
                    'last_activity' => $conversation->last_activity_at?->toISOString(),
                    'created_at' => $conversation->chatwoot_created_at?->toISOString() ?? $conversation->created_at?->toISOString(),
                    'last_message_at' => $lastMessage?->created_at?->toISOString() ?? $conversation->last_activity_at?->toISOString(),
                    'last_message_type' => $lastMessage?->message_type,
                    'last_incoming_message_at' => $lastIncomingMessage?->created_at?->toISOString(),
                    'last_outgoing_message_at' => $lastOutgoingMessage?->created_at?->toISOString(),
                    'preview' => $this->sanitizeUtf8($lastMessage ?
                        substr(strip_tags(SummaryFormatter::formatSummary($lastMessage->content) ?? ''), 0, 50) :
                        'No messages yet'),
                    'unread_count' => $unreadCount,
                    'channel_id' => $conversation->channel_id,
                    'channel' => [
                        'id' => $conversation->channel_id,
                        'name' => $this->sanitizeUtf8($conversation->channel?->name ?? 'Unknown Channel'),
                        'type' => $conversation->channel?->type
                    ],
                    'tags' => $conversation->tags->map(function ($tag) {
                        return [
                            'id' => $tag->id,
                            'name' => $this->sanitizeUtf8($tag->name),
                            'color' => $this->sanitizeUtf8($tag->color)
                        ];
                    }),
                    'labels' => $conversation->labels->map(function ($label) {
                        return [
                            'id' => $label->id,
                            'name' => $this->sanitizeUtf8($label->name),
                            'color' => $this->sanitizeUtf8($label->color),
                            'is_global' => $label->is_global,
                            'created_by' => $label->created_by
                        ];
                    })
                ];
            });

            // dd(DB::getQueryLog());
            return response()->json([
                'success' => true,
                'conversations' => $formattedConversations
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching channel conversations', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'channel_id' => $channelId,
                'user_id' => Auth::id()
            ]);
            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch conversations: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get messages for a specific conversation
     */
    public function getConversationMessages($conversationId)
    {
        try {
            Log::info('getConversationMessages called', [
                'conversation_id' => $conversationId,
                'user_id' => Auth::id(),
                'url' => request()->url()
            ]);

            $conversation = Conversation::with([
                'user',
                'client',
                'channel',
                'groupParticipants' => function ($query) {
                    $query->where('is_active', true)
                        ->where('participant_phone', 'not like', '%@g.us');
                }
            ])->withCount([
                        'groupParticipants as active_participants_count' => function ($query) {
                            $query->where('is_active', true)
                                ->where('status', 'active')
                                ->where('participant_phone', 'not like', '%@g.us');
                        }
                    ])->findOrFail($conversationId);

            // Permission check
            $permissionService = app(ConversationPermissionService::class);
            if (!$permissionService->canView(Auth::user(), $conversation)) {
                return response()->json([
                    'success' => false,
                    'error' => 'You do not have permission to view this conversation.'
                ], 403);
            }

            // Ensure the conversation is assigned to the current user if not already assigned
            // if (Auth::check() && !$conversation->user_id) {
            //     $conversation->update([
            //         'user_id' => Auth::id(),
            //     ]);
            // }

            $beforeId = request()->query('before_id');
            $limit = request()->query('limit', 50);

            $query = Message::where('conversation_id', $conversation->id)
                ->with([
                    'messageAttachments', // Load attachment relationships
                    'senderClient', // Load sender client for contact messages
                    'senderUser', // Load sender user for agent messages
                    'actualSenderUser', // Load the CRM user who actually sent the message (for multi-user attribution)
                    'deletedBy', // Load user who deleted the message
                ]);

            if ($beforeId) {
                $query->where('id', '<', $beforeId);
            }

            $messages = $query->orderBy('created_at', 'desc')
                ->limit($limit)
                ->get()
                ->reverse()
                ->values();

            // Check if there are more messages
            $hasMore = false;
            if ($messages->isNotEmpty()) {
                $firstMessageId = $messages->first()->id;
                $hasMore = Message::where('conversation_id', $conversation->id)
                    ->where('id', '<', $firstMessageId)
                    ->exists();
            }

            // For group chats, build a participant lookup map (phone → name)
            // so we can resolve sender names for each message efficiently
            $groupParticipantMap = [];
            $conversationOrgPhone = null;
            if ($conversation->is_group_chat) {
                $allParticipants = \App\Models\GroupParticipant::where('conversation_id', $conversation->id)->get();
                foreach ($allParticipants as $participant) {
                    $groupParticipantMap[$participant->participant_phone] = [
                        'name' => $participant->participant_name,
                        'is_admin' => $participant->is_admin,
                        'is_internal' => $participant->is_internal,
                        'is_active' => $participant->is_active,
                    ];
                }
                // Get org_phone from channel configuration or first internal participant
                $channelConfig = $conversation->channel?->configuration ?? [];
                $conversationOrgPhone = $channelConfig['periskope_identifier']
                    ?? $channelConfig['periskope_account_id']
                    ?? null;
                // Also try to find from internal participants
                if (!$conversationOrgPhone) {
                    $internalParticipant = $allParticipants->where('is_internal', true)->first();
                    if ($internalParticipant) {
                        $conversationOrgPhone = $internalParticipant->participant_phone;
                    }
                }

                // Check if org phone is still an active member of the group
                // (handles cases where the number was removed or left the group)
                $orgIsActiveMember = $allParticipants
                    ->where('is_internal', true)
                    ->where('is_active', true)
                    ->isNotEmpty();

                // If no internal participant found at all, assume we're still a member
                // (participants may not have been synced yet)
                if ($allParticipants->where('is_internal', true)->isEmpty()) {
                    $orgIsActiveMember = true;
                }
            }

            $formattedMessages = $messages->map(function ($message) use ($conversation, $groupParticipantMap, $conversationOrgPhone) {
                try {
                    // Get uploaded attachments from the database with null safety
                    $uploadedAttachments = [];
                    if ($message->relationLoaded('messageAttachments') && $message->messageAttachments) {
                        $uploadedAttachments = $message->messageAttachments->map(function ($attachment) {
                            try {
                                return [
                                    'id' => $attachment->id ?? null,
                                    'filename' => $attachment->original_filename ?? 'unknown',
                                    'file_type' => $attachment->file_type ?? 'file',
                                    'file_size' => $attachment->file_size ?? 0,
                                    'file_size_formatted' => $attachment->file_size_formatted ?? '0 B',
                                    'mime_type' => $attachment->mime_type ?? 'application/octet-stream',
                                    'is_image' => $attachment->is_image ?? false,
                                    'is_video' => $attachment->is_video ?? false,
                                    'is_document' => $attachment->is_document ?? false,
                                    'preview_url' => $attachment->preview_url ?? null,
                                    'download_url' => $attachment->download_url ?? null,
                                ];
                            } catch (\Exception $e) {
                                Log::error('Error formatting attachment: ' . $e->getMessage());
                                return null;
                            }
                        })->filter()->values()->toArray();
                    }

                    // Merge with JSON attachments for backward compatibility
                    // If we have database attachments, prioritize them; otherwise use JSON attachments
                    $jsonAttachments = [];
                    if (empty($uploadedAttachments) && !empty($message->attachments)) {
                        $jsonAttachments = is_array($message->attachments) ? $message->attachments : [];
                    }

                    // Combine both sources
                    $allAttachments = !empty($uploadedAttachments) ? $uploadedAttachments : $jsonAttachments;

                    // Determine content to display based on formatting
                    $content = $message->content ?? ''; // Original markdown/plain text
                    $formattedContent = null; // HTML formatted content
                    $metadata = $message->metadata ?? [];
                    $hasAttachments = !empty($allAttachments);

                    $channelType = $conversation->channel?->type ?? $conversation->integration_source;


                    // Check if message has Quill formatting AND has actual content
                    if (isset($metadata['has_formatting']) && $metadata['has_formatting'] && !empty(trim($content))) {
                        // Use formatted HTML content if available
                        $formattedContent = $metadata['formatted_content'] ?? $metadata['original_html'] ?? null;
                        if (!$formattedContent && $content) {
                            $formattedContent = SummaryFormatter::formatSummary($content, $channelType);
                        }
                    } elseif ($hasAttachments && $content && filter_var($content, FILTER_VALIDATE_URL)) {
                        // Image / media messages often have the media URL as content.
                        // In the UI we already render attachments separately, so hide the raw URL text.
                        $content = '';
                    } elseif (
                        $content && (
                            $message->sender_type === 'AI Assistant' ||
                            preg_match('/(\*\*|\*|__|_|~~|~|\[.+?\]\(.+?\)|https?:\/\/[^\s]+)/', $content)
                        )
                    ) {
                        // Apply SummaryFormatter for AI messages or any markdown / WhatsApp-style formatting
                        $formattedContent = SummaryFormatter::formatSummary($content, $channelType);
                    }
                    // else: keep original content as-is

                    // For group chats, resolve sender name from group_participants table
                    $senderName = $message->sender_name ?: 'Unknown';
                    $fromNumber = $message->from_number;
                    $groupSenderName = null;
                    $groupSenderPhone = null;

                    if ($conversation->is_group_chat && $fromNumber) {
                        $groupSenderPhone = $fromNumber;
                        // Look up participant name from our pre-built map
                        if (isset($groupParticipantMap[$fromNumber])) {
                            $groupSenderName = $groupParticipantMap[$fromNumber]['name'];
                        }
                        // Also try without @c.us suffix or with it
                        if (!$groupSenderName) {
                            $phoneWithSuffix = str_contains($fromNumber, '@') ? $fromNumber : $fromNumber . '@c.us';
                            $phoneWithoutSuffix = str_replace(['@c.us', '@s.whatsapp.net'], '', $fromNumber);
                            if (isset($groupParticipantMap[$phoneWithSuffix])) {
                                $groupSenderName = $groupParticipantMap[$phoneWithSuffix]['name'];
                            } elseif (isset($groupParticipantMap[$phoneWithoutSuffix])) {
                                $groupSenderName = $groupParticipantMap[$phoneWithoutSuffix]['name'];
                            }
                        }
                        // Also check metadata for sender name
                        if (!$groupSenderName && isset($metadata['sender_phone_number'])) {
                            $metaPhone = $metadata['sender_phone_number'];
                            if (isset($groupParticipantMap[$metaPhone])) {
                                $groupSenderName = $groupParticipantMap[$metaPhone]['name'];
                            }
                        }
                        // Fallback: try raw_payload for sender name
                        if (!$groupSenderName) {
                            $rawPayload = $message->raw_payload ?? [];
                            $groupSenderName = $rawPayload['data']['sender_name']
                                ?? $rawPayload['data']['contact_name']
                                ?? null;
                        }
                        // Final fallback: clean phone number for display
                        if (!$groupSenderName) {
                            $groupSenderName = str_replace(['@c.us', '@s.whatsapp.net'], '', $fromNumber);
                        }
                        // Use the resolved group sender name as the main sender name
                        $senderName = $groupSenderName;
                    }

                    return [
                        'id' => $message->id,
                        'chatwoot_id' => $message->chatwoot_id,
                        'content' => $content, // Original markdown/plain text
                        'formatted_content' => $formattedContent, // HTML formatted (for UI display with clickable links)
                        'content_type' => $message->content_type,
                        'message_type' => $message->message_type,
                        'sender' => [
                            'name' => $senderName,
                            'email' => $message->sender_email,
                            'type' => $message->sender_type,
                            'avatar' => $message->sender_avatar_url
                        ],
                        'sender_type' => $message->sender_type,
                        'sender_user_id' => $message->sender_user_id,
                        'actual_sender_user_id' => $message->actual_sender_user_id, // ✅ For delete permissions
                        'actual_sender_user_name' => $message->actualSenderUser?->name, // CRM user who actually sent this message
                        'from_number' => $fromNumber, // Sender phone for group chats
                        'group_sender_name' => $groupSenderName, // Resolved name from group_participants
                        'group_sender_phone' => $groupSenderPhone ? str_replace(['@c.us', '@s.whatsapp.net'], '', $groupSenderPhone) : null,
                        // ✅ FIX: Map uploaded_attachments to BOTH keys for compatibility
                        'attachments' => $allAttachments, // ✅ Primary key (Chatwoot standard)
                        'uploaded_attachments' => $allAttachments, // ✅ Backup key (our system)
                        'status' => $message->status,
                        'created_at' => $message->chatwoot_created_at?->toISOString() ?? $message->created_at->toISOString(),
                        'metadata' => $message->metadata,
                        'has_formatting' => isset($metadata['has_formatting']) ? $metadata['has_formatting'] : false,
                        'parent_message_id' => $message->parent_message_id,
                        'quoted_message_payload' => $message->quoted_message_payload,
                        // Soft delete fields
                        'deleted_at' => $message->deleted_at?->toISOString(),
                        'deleted_by' => $message->deleted_by,
                        'deleted_by_name' => $message->deletedBy?->name,
                        'parent_message_id' => $message->parent_message_id,
                        'quoted_message_payload' => $message->quoted_message_payload,
                    ];
                } catch (\Exception $e) {
                    Log::error('Error formatting message: ' . $e->getMessage(), [
                        'message_id' => $message->id ?? 'unknown',
                        'trace' => $e->getTraceAsString()
                    ]);

                    // Return a minimal message object to prevent breaking the entire list
                    return [
                        'id' => $message->id ?? null,
                        'chatwoot_id' => $message->chatwoot_id ?? null,
                        'content' => $message->content ?? '',
                        'content_type' => 'text',
                        'message_type' => $message->message_type ?? 'incoming',
                        'sender' => [
                            'name' => 'Unknown',
                            'email' => null,
                            'type' => 'contact',
                            'avatar' => null
                        ],
                        'sender_type' => $message->sender_type ?? 'contact',
                        'sender_user_id' => $message->sender_user_id ?? null,
                        'actual_sender_user_id' => $message->actual_sender_user_id ?? null,
                        'actual_sender_user_name' => $message->actualSenderUser?->name ?? null,
                        'attachments' => [],
                        'uploaded_attachments' => [],
                        'status' => 'sent',
                        'created_at' => $message->created_at?->toISOString() ?? now()->toISOString(),
                        'metadata' => [],
                        'has_formatting' => false,
                        'deleted_at' => $message->deleted_at?->toISOString() ?? null,
                        'deleted_by' => $message->deleted_by ?? null,
                        'deleted_by_name' => null,
                    ];
                }
            })->filter();

            // Mark messages as read when conversation is opened
            if (Auth::check()) {
                $conversation->markAsReadForUser(Auth::id());
            }

            $participantsCount = $this->resolveParticipantsCount($conversation, true);
            $conversationMetadata = $conversation->metadata ?? [];
            $telegramDeletedFromApp = (bool) data_get($conversationMetadata, 'telegram_deleted_from_app', false);
            $telegramDeletedNotice = $telegramDeletedFromApp
                ? (string) data_get($conversationMetadata, 'telegram_deleted_notice', 'This group was deleted from the Telegram app.')
                : null;

            return response()->json([
                'success' => true,
                'conversation' => [
                    'id' => $conversation->id,
                    'chatwoot_id' => $conversation->chatwoot_id,
                    'display_id' => $conversation->display_id ?? $conversation->chatwoot_id,
                    'status' => $conversation->status,
                    'user_id' => $conversation->user_id,
                    'assigned_agent_name' => $conversation->user?->name,
                    'assigned_agent_email' => $conversation->user?->email,
                    'contact' => [
                        'id' => $conversation->client?->id,
                        'name' => $this->resolveConversationDisplayName($conversation),
                        'email' => $conversation->client?->email,
                        'phone' => $conversation->client?->formatted_phone ?? $conversation->client?->phone,
                        'avatar' => $conversation->client?->avatar_url,
                        'client_id' => $conversation->client?->client_id,
                        'lead_id' => $conversation->client?->lead_id,
                        'is_ai_active' => $conversation->client?->is_ai_active,
                        'ai_followup' => $conversation->client?->ai_followup,
                    ],
                    'is_group_chat' => $conversation->is_group_chat ?? false,
                    'group_name' => $conversation->is_group_chat ? ($conversation->group_name ?? $conversation->contact_display_name) : null,
                    'group_id' => $conversation->is_group_chat ? $conversation->group_id : null,
                    'participants_count' => $participantsCount,
                    'telegram_deleted_from_app' => $telegramDeletedFromApp,
                    'telegram_deleted_notice' => $telegramDeletedNotice,
                    'org_phone' => $conversation->is_group_chat ? $conversationOrgPhone : null,
                    'org_is_member' => $conversation->is_group_chat ? ($orgIsActiveMember ?? true) : true,
                    'channel' => [
                        'name' => $conversation->channel?->name ?? 'Unknown Channel',
                        'short_code' => $conversation->channel?->short_code,
                        'type' => $conversation->channel?->type
                    ]
                ],
                'messages' => $formattedMessages,
                'has_more' => $hasMore
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching conversation messages: ' . $e->getMessage(), [
                'conversation_id' => $conversationId,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch messages',
                'message' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    private function resolveParticipantsCount(Conversation $conversation, bool $refreshTelegram = false): ?int
    {
        if (!$conversation->is_group_chat) {
            return null;
        }

        if ($this->isTelegramGroupConversation($conversation)) {
            $storedCount = (int) data_get($conversation->metadata ?? [], 'telegram_member_count', 0);

            if ($refreshTelegram || $storedCount <= 0) {
                $liveCount = $this->refreshTelegramMemberCount($conversation);
                if ($liveCount !== null) {
                    return $liveCount;
                }
            }

            return $storedCount > 0 ? $storedCount : (int) ($conversation->active_participants_count ?? 0);
        }

        return (int) ($conversation->active_participants_count ?? 0);
    }

    private function isTelegramGroupConversation(Conversation $conversation): bool
    {
        return $conversation->is_group_chat
            && (($conversation->integration_source === 'telegram')
                || str_contains(strtolower((string) ($conversation->channel?->type ?? '')), 'telegram'));
    }

    private function refreshTelegramMemberCount(Conversation $conversation): ?int
    {
        try {
            $channel = $conversation->channel;
            $chatId = $conversation->integration_id;

            if (!$channel || !$chatId) {
                return null;
            }

            $count = app(TelegramService::class)->getChatMemberCount($channel, $chatId);

            if (!is_int($count) || $count < 0) {
                return null;
            }

            $metadata = $conversation->metadata ?? [];
            $metadata['telegram_member_count'] = $count;
            $metadata['telegram_member_count_synced_at'] = now()->toIso8601String();
            $conversation->metadata = $metadata;
            $conversation->saveQuietly();

            return $count;
        } catch (\Throwable $e) {
            Log::warning('Failed to refresh Telegram member count', [
                'conversation_id' => $conversation->id,
                'integration_id' => $conversation->integration_id,
                'error' => $e->getMessage(),
            ]);

            return null;
        }

    }
    private function resolveConversationDisplayName($conversation)
    {
        $isGroup = (bool) ($conversation->is_group_chat ?? false);
        $candidates = $isGroup
            ? [
                $conversation->group_name ?? null,
                $conversation->contact_display_name ?? null,
                $conversation->contact_name ?? null,
                $conversation->client?->display_name ?? null,
            ]
            : [
                $conversation->contact_name ?? null,
                $conversation->client?->display_name ?? null,
                $conversation->contact_display_name ?? null,
            ];

        foreach ($candidates as $candidate) {
            if ($candidate && !$this->isLikelyNumericName($candidate)) {
                return $candidate;
            }
        }

        return $isGroup ? 'Group Chat' : 'Unknown Contact';
    }

    private function isLikelyNumericName($name): bool
    {
        if (!$name)
            return true;
        $trimmed = trim((string) $name);
        if ($trimmed === '')
            return true;

        $compact = preg_replace('/[\s()+-]/', '', $trimmed);
        if (preg_match('/^\d+$/', $trimmed))
            return true;
        if ($compact && preg_match('/^\d+$/', $compact) && strlen($compact) >= 6)
            return true;
        if (preg_match('/^\+?\d[\d\s()+-]+$/', $trimmed) && strlen($compact ?? '') >= 6)
            return true;

        return false;
    }

    /**
     * Search messages for a specific conversation
     */
    public function searchMessages(Request $request, $conversationId)
    {
        try {
            $conversation = Conversation::findOrFail($conversationId);

            $queryTerm = $request->query('query', '');

            if (empty($queryTerm)) {
                return response()->json(['success' => true, 'messages' => []]);
            }

            $messagesQuery = Message::where('conversation_id', '=', $conversation->id)
                ->where('content', 'LIKE', '%' . $queryTerm . '%')
                ->with(['senderUser', 'senderClient'])
                ->orderBy('created_at', 'asc');

            $messages = $messagesQuery->get();

            $formattedMessages = $messages->map(function ($message) {
                return [
                    'id' => $message->id,
                    'chatwoot_id' => $message->chatwoot_id,
                    'content' => $message->content,
                    'created_at' => $message->created_at ? $message->created_at->toISOString() : null,
                    'client_msg_id' => $message->metadata['client_msg_id'] ?? null,
                    'sender_name' => collect([
                        $message->senderUser?->name,
                        $message->senderClient?->display_name,
                        $message->sender_name,
                        'Unknown'
                    ])->filter()->first(),
                    'message_type' => $message->message_type
                ];
            });

            return response()->json([
                'success' => true,
                'messages' => $formattedMessages
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error searching conversation messages', [
                'conversation_id' => $conversationId,
                'error' => $e->getMessage()
            ]);
            return response()->json([
                'success' => false,
                'error' => 'Failed to search messages'
            ], 500);
        }
    }

    /**
     * Send a message to a conversation
     */
    public function sendMessage(Request $request, $conversationId, MessageSendingService $messageSendingService)
    {
        try {
            // ✅ DEBUG: Log what's being received
            // Log::info('📥 Received message request', [
            //     'has_content' => !empty($request->content),
            //     'content_length' => strlen($request->content ?? ''),
            //     'has_attachments_field' => $request->has('attachments'),
            //     'has_file_attachments' => $request->hasFile('attachments'),
            //     'all_files' => $request->allFiles(),
            //     'request_keys' => array_keys($request->all())
            // ]);

            // ✅ FIX: Validate input with 2000 character limit (matching frontend)
            // This ensures whitespace is counted in the limit
            $validatedData = $request->validate([
                'content' => 'nullable|string|max:15000',
                'content_type' => 'sometimes|string|in:text,image,file,audio,video',
                'client_msg_id' => 'sometimes|nullable|string|max:100',
                'has_formatting' => 'sometimes|in:true,false,1,0', // Accept string or boolean
                'formatted_content' => 'sometimes|nullable|string|max:15000',
                'channel_type' => 'sometimes|string',
                'attachments' => 'nullable|array|max:100',
                'attachments.*' => 'file|max:102400', // Max 100MB per file
                'parent_message_id' => 'nullable|exists:messages,id',
            ]);

            // Log what was actually received from frontend
            // Log::info('📥 Received send message request', [
            //     'conversation_id' => $conversationId,
            //     'all_input' => $request->all(),
            //     'parent_message_id_from_validation' => $validatedData['parent_message_id'] ?? null,
            //     'has_parent_in_request' => $request->has('parent_message_id'),
            //     'parent_value' => $request->input('parent_message_id'),
            // ]);

            $conversation = Conversation::findOrFail($conversationId);

            // Block sending if the channel's org phone has left/been removed from the group
            if ($conversation->is_group_chat) {
                $conversation->loadMissing('channel');
                $channelConfig = $conversation->channel?->configuration ?? [];
                $periskopeConfig = $channelConfig['periskope'] ?? [];
                $orgPhone = $periskopeConfig['phone']
                    ?? $channelConfig['periskope_phone_number']
                    ?? $channelConfig['periskope_number']
                    ?? $channelConfig['periskope_identifier']
                    ?? $channelConfig['periskope_account_id']
                    ?? null;

                $isOrgBlocked = false;

                if ($orgPhone) {
                    // Check if the channel's specific org phone is an active member
                    $cleanPhone = str_replace(['@c.us', '@s.whatsapp.net'], '', $orgPhone);
                    $orgParticipant = \App\Models\GroupParticipant::where('conversation_id', $conversation->id)
                        ->where(function ($q) use ($orgPhone, $cleanPhone) {
                            $q->where('participant_phone', $orgPhone)
                                ->orWhere('participant_phone', $cleanPhone)
                                ->orWhere('participant_phone', $cleanPhone . '@c.us');
                        })
                        ->first();

                    if ($orgParticipant && !$orgParticipant->is_active) {
                        $isOrgBlocked = true;
                    }
                } else {
                    // Fallback: block only if ALL internal participants are inactive
                    $hasAnyInternal = \App\Models\GroupParticipant::where('conversation_id', $conversation->id)
                        ->where('is_internal', true)
                        ->exists();
                    $hasActiveInternal = \App\Models\GroupParticipant::where('conversation_id', $conversation->id)
                        ->where('is_internal', true)
                        ->where('is_active', true)
                        ->exists();

                    if ($hasAnyInternal && !$hasActiveInternal) {
                        $isOrgBlocked = true;
                    }
                }

                if ($isOrgBlocked) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Cannot send messages — your number is no longer a member of this group.',
                        'org_left_group' => true,
                    ], 403);
                }
            }

            // Ensure either content or attachments are provided
            if (empty($request->content) && !$request->hasFile('attachments')) {
                Log::warning('⚠️ No content or attachments provided', [
                    'content' => $request->content,
                    'has_file' => $request->hasFile('attachments'),
                    'all_input' => $request->all()
                ]);

                return response()->json([
                    'success' => false,
                    'error' => 'Please provide a message or attachment'
                ], 422);
            }

            if ($conversation->integration_source === 'whatsapp_direct') {
                if ($request->hasFile('attachments')) {
                    return $this->sendWhatsappDirectAttachments($request, $conversation);
                }

                return $this->sendWhatsappDirectTextMessage($conversation, $request->content);
            }

            // IMPORTANT: Use ConversationPermissionService for proper permission checks
            // Role permission is FIRST PRIORITY - even owners need "chat discuss" permission
            if (Auth::check()) {
                $currentUser = Auth::user();
                $permissionService = app(ConversationPermissionService::class);

                // Check if user has permission to send messages (includes discuss permission check)
                if (!$permissionService->canSendMessage($currentUser, $conversation)) {
                    // Check specifically if it's a permission issue vs assignment issue
                    if (!$permissionService->hasDiscussPermission($currentUser)) {
                        return response()->json([
                            'success' => false,
                            'error' => 'You do not have permission to send messages. The "Discuss (Chat & Self-assign)" permission is required.',
                            'permission_denied' => true
                        ], 403);
                    }

                    // Otherwise it's an assignment issue
                    return response()->json([
                        'success' => false,
                        'error' => 'You are not assigned to this conversation. Only assigned users can send messages.',
                        'requires_assignment' => true
                    ], 403);
                }
            }

            // Determine message attribution
            // If conversation is assigned, attribute to assigned agent
            // If unassigned, attribute to current user (who is sending)
            $attributedUserId = $conversation->user_id ?? Auth::id();
            $actualSenderId = Auth::id(); // Track who actually sent it

            // Determine message options
            $options = [
                'content_type' => $request->content_type ?? 'text',
                'sender_type' => 'agent',
                'sender_id' => Auth::check() ? Auth::id() : null,
                'sender_user_id' => $attributedUserId,  // Who message is attributed to
                'actual_sender_user_id' => $actualSenderId,  // Who actually sent it (for audit)
                'client_msg_id' => $validatedData['client_msg_id'] ?? $request->client_msg_id,
                'channel_type' => $conversation->channel?->type, // ✅ Pass channel type for formatting
                'parent_message_id' => $validatedData['parent_message_id'] ?? $request->parent_message_id,
            ];

            // Log reply information for debugging
            if (!empty($options['parent_message_id'])) {
                Log::info('💬 Reply detected - sending message with parent_message_id', [
                    'conversation_id' => $conversation->id,
                    'parent_message_id' => $options['parent_message_id'],
                    'integration_source' => $conversation->integration_source,
                    'source' => 'from_validated_data',
                ]);
            } else {
                Log::warning('⚠️ NO parent_message_id in options - reply will NOT work', [
                    'conversation_id' => $conversation->id,
                    'options_keys' => array_keys($options),
                    'request_has_parent' => $request->has('parent_message_id'),
                    'validated_has_parent' => isset($validatedData['parent_message_id']),
                ]);
            }

            // Add formatting info to metadata if present
            // Convert string 'true'/'false' to boolean (from FormData)
            $hasFormatting = filter_var($request->has_formatting, FILTER_VALIDATE_BOOLEAN);

            if ($request->has('has_formatting') && $hasFormatting) {
                $options['metadata'] = [
                    'has_formatting' => true,
                    'formatted_content' => $request->formatted_content ?? $request->content,
                    'formatting_version' => '2.0', // v2.0: HTML for web, plain text for WhatsApp
                    'channel_type' => $request->channel_type ?? 'unknown',
                    'original_html' => $request->formatted_content, // Store original HTML
                ];
            }

            // ✅ STEP 1: Upload attachments FIRST (before sending to Chatwoot)
            $preparedAttachments = [];
            $seenAttachments = []; // Track attachments by filename+size+hash to prevent duplicates

            if ($request->hasFile('attachments')) {
                // Log::info('📎 Preparing attachments BEFORE sending to Chatwoot', [
                //     'files_count' => count($request->file('attachments'))
                // ]);

                $attachments = $request->file('attachments');

                foreach ($attachments as $file) {
                    try {
                        // Generate unique filename
                        $originalName = $file->getClientOriginalName();
                        $extension = $file->getClientOriginalExtension();
                        $fileSize = $file->getSize();

                        // Calculate file hash for deduplication
                        $fileHash = hash_file('md5', $file->getRealPath());

                        // Create unique identifier for this attachment (filename + size + hash)
                        $attachmentKey = md5($originalName . '_' . $fileSize . '_' . $fileHash);

                        // Check for duplicate attachment
                        if (isset($seenAttachments[$attachmentKey])) {
                            Log::warning('📎 Duplicate attachment detected and skipped', [
                                'filename' => $originalName,
                                'file_size' => $fileSize,
                                'file_hash' => $fileHash,
                                'attachment_key' => $attachmentKey,
                                'duplicate_of_index' => $seenAttachments[$attachmentKey]
                            ]);
                            continue; // Skip this duplicate attachment
                        }

                        // Mark this attachment as seen
                        $seenAttachments[$attachmentKey] = count($preparedAttachments);

                        $filename = time() . '_' . uniqid() . '.' . $extension;

                        // Store file in storage/app/public/chat_attachments
                        $filePath = $file->storeAs('chat_attachments', $filename, 'public');

                        // Determine file type
                        $mimeType = $file->getMimeType();
                        $fileType = 'file';
                        $isImage = false;

                        if (str_starts_with($mimeType, 'image/')) {
                            $fileType = 'image';
                            $isImage = true;
                        } elseif ($mimeType === 'application/pdf') {
                            $fileType = 'pdf';
                        }

                        // Generate full URLs (for web UI)
                        $previewUrl = asset('storage/' . $filePath);

                        // ✅ Format for Chatwoot API with ACTUAL file path (for multipart upload)
                        $preparedAttachments[] = [
                            'filename' => $originalName,
                            'file_type' => $fileType,
                            'file_size' => $fileSize,
                            'mime_type' => $mimeType,
                            'is_image' => $isImage,
                            'preview_url' => $previewUrl,
                            'download_url' => $previewUrl,
                            // ✅ CRITICAL: File path for Chatwoot multipart upload
                            'file_path' => $filePath,  // Relative path: chat_attachments/xxx.jpg
                            // Temp data for DB creation later
                            '_temp_filename' => $filename,
                            '_temp_filepath' => $filePath,
                            '_temp_original_name' => $originalName,
                            // Deduplication tracking
                            '_attachment_key' => $attachmentKey,
                            '_file_hash' => $fileHash,
                        ];

                        // Log::info('📎 Attachment prepared for Chatwoot', [
                        //     'filename' => $originalName,
                        //     'file_size' => $fileSize,
                        //     'file_hash' => $fileHash,
                        //     'attachment_key' => $attachmentKey,
                        //     'preview_url' => $previewUrl
                        // ]);
                    } catch (\Exception $e) {
                        Log::error('Error preparing attachment: ' . $e->getMessage(), [
                            'filename' => $originalName ?? 'unknown'
                        ]);
                    }
                }

                // Log final attachment count after deduplication
                // Log::info('📎 Attachments prepared (after deduplication)', [
                //     'original_count' => count($attachments),
                //     'prepared_count' => count($preparedAttachments),
                //     'duplicates_skipped' => count($attachments) - count($preparedAttachments)
                // ]);

                // ✅ Add attachments to options BEFORE sending
                $options['attachments'] = $preparedAttachments;
                $options['suppress_event'] = true;  // We'll fire event after DB records are created
            }

            // ✅ Log what content we're about to send
            // Log::info('📤 About to send message to Chatwoot', [
            //     'conversation_id' => $conversation->id,
            //     'channel_type' => $conversation->channel?->type,
            //     'content_from_request' => $request->content,
            //     'formatted_content_from_request' => $request->formatted_content,
            //     'has_formatting' => $request->has_formatting,
            //     'content_length' => strlen($request->content ?? ''),
            //     'formatted_content_length' => strlen($request->formatted_content ?? ''),
            //     'has_html_tags_in_content' => preg_match('/<[^>]+>/', $request->content ?? '') ? 'YES' : 'NO',
            //     'has_html_tags_in_formatted' => preg_match('/<[^>]+>/', $request->formatted_content ?? '') ? 'YES' : 'NO',
            // ]);

            // ✅ STEP 2: Send message to Chatwoot WITH attachments
            $result = $messageSendingService->sendUserMessage($conversation, $request->content ?? '', $options);

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'error' => $result['error']
                ], 500);
            }

            // Get the created message
            $message = $result['message'];
            $messageId = is_array($message) ? $message['id'] : $message->id;
            $messageModel = \App\Models\Message::find($messageId);

            // ✅ STEP 3: Create attachment records in DB (if any)
            // Note: For WhatsApp with multiple attachments, each attachment is sent as a separate message
            // In that case, the webhook will handle creating attachment records for each message
            $uploadedAttachments = [];
            $isWhatsAppMultiMessage = isset($result['whatsapp_multi_message']) && $result['whatsapp_multi_message'];
            $isPeriskopeMultiMessage = isset($result['periskope_multi_message']) && $result['periskope_multi_message'];
            $isMultiMessage = $isWhatsAppMultiMessage || $isPeriskopeMultiMessage;

            if (!empty($preparedAttachments) && !$isMultiMessage) {
                // Regular attachment handling (non-WhatsApp or single attachment)
                foreach ($preparedAttachments as $preparedAttachment) {
                    try {
                        // Double check if attachment already exists for this message to prevent duplication
                        $existingAttachment = \App\Models\Attachment::where('attachable_type', \App\Models\Message::class)
                            ->where('attachable_id', $messageId)
                            ->where('original_filename', $preparedAttachment['_temp_original_name'])
                            ->where('file_size', $preparedAttachment['file_size'])
                            ->first();

                        if ($existingAttachment) {
                            Log::info('✅ Attachment already exists for message, skipping duplicate', [
                                'attachment_id' => $existingAttachment->id,
                                'message_id' => $messageId,
                                'filename' => $preparedAttachment['_temp_original_name'],
                            ]);

                            $uploadedAttachments[] = [
                                'id' => $existingAttachment->id,
                                'filename' => $existingAttachment->original_filename,
                                'file_type' => $existingAttachment->file_type,
                                'file_size' => $existingAttachment->file_size_formatted,
                                'url' => $existingAttachment->preview_url ?? $existingAttachment->download_url,
                            ];
                            continue;
                        }

                        // Create attachment record in database
                        $attachment = \App\Models\Attachment::create([
                            'filename' => $preparedAttachment['_temp_filename'],
                            'original_filename' => $preparedAttachment['_temp_original_name'],
                            'file_path' => $preparedAttachment['_temp_filepath'],
                            'file_type' => $preparedAttachment['file_type'],
                            'file_size' => $preparedAttachment['file_size'],
                            'mime_type' => $preparedAttachment['mime_type'],
                            'attachable_type' => \App\Models\Message::class,
                            'attachable_id' => $messageId,
                            'uploaded_by' => Auth::id(),
                            'is_public' => false,
                        ]);

                        $uploadedAttachments[] = [
                            'id' => $attachment->id,
                            'filename' => $attachment->original_filename,
                            'file_type' => $attachment->file_type,
                            'file_size' => $attachment->file_size_formatted,
                            'url' => $attachment->preview_url ?? $attachment->download_url,
                        ];

                        // Log::info('✅ Attachment record created in DB', [
                        //     'attachment_id' => $attachment->id,
                        //     'message_id' => $messageId,
                        //     'filename' => $preparedAttachment['_temp_original_name'],
                        // ]);
                    } catch (\Exception $e) {
                        Log::error('Error creating attachment record: ' . $e->getMessage(), [
                            'filename' => $preparedAttachment['_temp_original_name'] ?? 'unknown',
                            'message_id' => $messageId,
                        ]);
                    }
                }
            } elseif ($isPeriskopeMultiMessage) {
                Log::info('📦 Periskope multi-message: Consolidated into single record by service', [
                    'message_id' => $messageId,
                    'attachments_count' => count($preparedAttachments)
                ]);
            } elseif ($isWhatsAppMultiMessage) {

                Log::info('📱 WhatsApp multi-message mode: Webhook will create attachment records', [
                    'attachments_count' => count($preparedAttachments),
                    'first_message_id' => $messageId
                ]);
            }

            // Reload message with attachments for complete data
            if ($messageModel) {
                $messageModel->refresh();
                $messageModel->load('messageAttachments');
            }

            $formattedAttachments = $messageModel ? $messageModel->messageAttachments->map(function ($attachment) {
                return [
                    'id' => $attachment->id,
                    'filename' => $attachment->original_filename,
                    'file_type' => $attachment->file_type,
                    'file_size' => $attachment->file_size,
                    'file_size_formatted' => $attachment->file_size_formatted,
                    'mime_type' => $attachment->mime_type,
                    'is_image' => $attachment->is_image,
                    'preview_url' => $attachment->preview_url,
                    'download_url' => $attachment->download_url,
                ];
            })->toArray() : [];

            // Fire real-time event NOW (after attachments are uploaded)
            // This ensures both sender and receiver get the complete message with attachments
            // For WhatsApp multi-message: Webhook will fire events for each message
            // Skip firing event if conversation is archived OR if it's a Periskope message (already handled or suppressed)
            if ($request->hasFile('attachments') && !$isMultiMessage) {
                if ($conversation->status === 'archived') {
                    Log::info('Skipping event firing - conversation is archived', [
                        'message_id' => $messageModel->id,
                        'conversation_id' => $conversation->id,
                        'conversation_status' => $conversation->status
                    ]);
                } else {
                    event(new \App\Events\ConversationMessageSent($messageModel));
                }
            }

            // Determine content to display based on formatting (same logic as getConversationMessages)
            $content = $messageModel->content ?? '';
            $formattedContent = null;
            $metadata = $messageModel->metadata ?? [];
            $hasAttachments = !empty($formattedAttachments);

            $channelType = $conversation->channel?->type ?? $conversation->integration_source;

            // Apply same formatting logic as getConversationMessages
            if (isset($metadata['has_formatting']) && $metadata['has_formatting'] && !empty(trim($content))) {
                // Use formatted HTML content if available
                $formattedContent = $metadata['formatted_content'] ?? $metadata['original_html'] ?? null;
                if (!$formattedContent && $content) {
                    $formattedContent = SummaryFormatter::formatSummary($content, $channelType);
                }
            } elseif ($hasAttachments && $content && filter_var($content, FILTER_VALIDATE_URL)) {
                // Image / media messages often have the media URL as content.
                $content = '';
            } elseif (
                $content && (
                    $messageModel->sender_type === 'AI Assistant' ||
                    preg_match('/(\*\*|\*|__|_|~~|~|\[.+?\]\(.+?\)|https?:\/\/[^\s]+)/', $content)
                )
            ) {
                // Apply SummaryFormatter for AI messages or any markdown / WhatsApp-style formatting
                $formattedContent = SummaryFormatter::formatSummary($content, $channelType);
            }

            // Return complete message data matching getConversationMessages format
            $completeMessageData = [
                'id' => $messageModel->id,
                'chatwoot_id' => $messageModel->chatwoot_id,
                'client_msg_id' => $messageModel->metadata['client_msg_id'] ?? null,
                'content' => $content, // Original markdown/plain text
                'formatted_content' => $formattedContent, // HTML formatted (for UI display with clickable links)
                'content_type' => $messageModel->content_type,
                'message_type' => $messageModel->message_type,
                'sender' => [
                    'name' => Auth::user()->name ?? 'Unknown',
                    'email' => Auth::user()->email ?? null,
                    'type' => 'agent',
                    'avatar' => null
                ],
                'sender_user_id' => $messageModel->sender_user_id, // ✅ Required for canDeleteMessage() check
                'actual_sender_user_id' => $messageModel->actual_sender_user_id,
                'actual_sender_user_name' => Auth::user()->name ?? null, // CRM user who sent this message
                // ✅ FIX: Map uploaded_attachments to BOTH keys for compatibility
                'attachments' => $formattedAttachments, // ✅ Primary key (Chatwoot standard)
                'uploaded_attachments' => $formattedAttachments, // ✅ Backup key (our system)
                'status' => $messageModel->status,
                'created_at' => $messageModel->chatwoot_created_at?->toISOString() ?? $messageModel->created_at->toISOString(),
                'metadata' => $messageModel->metadata,
                'has_formatting' => isset($metadata['has_formatting']) ? $metadata['has_formatting'] : false,
                'parent_message_id' => $messageModel->parent_message_id,
                'quoted_message_payload' => $messageModel->quoted_message_payload,
            ];

            return response()->json([
                'success' => true,
                'message' => $completeMessageData,
                'attachments' => $uploadedAttachments,
                'attachment_count' => count($uploadedAttachments),
                'chatwoot_sent' => $result['chatwoot_sent'] ?? false,
                'sender_type' => $result['sender_type'] ?? 'agent',
                'channel' => [
                    'name' => $conversation->channel?->name ?? 'Unknown Channel',
                    'type' => $conversation->channel?->type
                ],
                // ✅ Indicate if multiple messages were sent (WhatsApp multi-attachment)
                'whatsapp_multi_message' => $isWhatsAppMultiMessage,
                'periskope_multi_message' => false,
                'multi_message_info' => $isWhatsAppMultiMessage ?
                    'Multiple WhatsApp messages sent (one per attachment). Updates will arrive via websocket.' : null
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error sending message: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'error' => 'Failed to send message: ' . $e->getMessage()
            ], 500);
        }
    }

    private function sendWhatsappDirectTextMessage(Conversation $conversation, ?string $content)
    {
        $message = trim($content ?? '');

        if ($message === '') {
            return response()->json([
                'success' => false,
                'error' => 'Message text is required for WhatsApp Direct conversations.'
            ], 422);
        }

        $phone = $conversation->contact_phone ?? $conversation->remote_jid;
        if (!$phone) {
            return response()->json([
                'success' => false,
                'error' => 'Unable to determine the contact phone number for this conversation.'
            ], 422);
        }

        // ✅ FIX: Clean phone number (remove @lid, @s.whatsapp.net, @g.us suffixes)
        // For LID contacts, we need to extract the actual phone number
        $phone = $this->cleanWhatsAppPhoneNumber($phone);

        /** @var EvolutionApiService $evolution */
        $evolution = app(EvolutionApiService::class);
        $instanceKey = $this->getWhatsappInstanceKey($conversation);

        $result = $evolution->sendTextMessage(
            $phone,
            $message,
            $instanceKey
        );

        if (!$result) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to send WhatsApp message via Evolution API. Please verify the instance is online.'
            ], 500);
        }

        $messageId = $result['key']['id'] ?? $result['data']['id'] ?? $result['messageId'] ?? uniqid('wa_out_', true);

        $messageModel = Message::createOrUpdateFromWebhook([
            'integration_source' => 'whatsapp_direct',
            'integration_id' => $messageId,
            'instance_name' => $instanceKey,
            'content' => $message,
            'content_type' => 'text',
            'message_type' => 'outgoing',
            'sender' => [
                'id' => Auth::id(),
                'name' => Auth::user()->name ?? 'Agent',
                'type' => 'agent',
            ],
            'status' => 'sent',
            'from_number' => 'me',
            'to_number' => $conversation->contact_phone ?? $phone,
            'raw_payload' => $result,
        ], $conversation);

        $conversation->update(['last_activity_at' => now()]);

        if ($messageModel) {
            $messageModel->refresh();
            $messageModel->load('messageAttachments');
            event(new \App\Events\ConversationMessageSent($messageModel));
        }

        return response()->json([
            'success' => true,
            'message' => $this->formatSimpleMessageResponse($messageModel),
            'evolution_response' => $result
        ]);
    }

    private function sendWhatsappDirectAttachments(Request $request, Conversation $conversation)
    {
        $attachments = $request->file('attachments', []);
        if (empty($attachments)) {
            return response()->json([
                'success' => false,
                'error' => 'No attachments provided.'
            ], 422);
        }

        $results = [];
        $failures = [];
        $caption = $request->input('content');
        $formattedMessages = [];
        $instanceKey = $this->getWhatsappInstanceKey($conversation);
        $phone = $this->resolveWhatsappRecipient($conversation);

        /** @var EvolutionApiService $evolution */
        $evolution = app(EvolutionApiService::class);

        foreach ($attachments as $index => $file) {
            try {
                $mediaMeta = $this->storeWhatsappMedia($file);
                $mediaType = $mediaMeta['media_type'];
                $mediaUrl = $mediaMeta['url'];
                $mediaPath = $mediaMeta['path'];
                $mimeType = $mediaMeta['mime_type'];
                $fileName = $mediaMeta['original_name'];
                $captionForMedia = $index === 0 ? ($caption ?? '') : '';

                $response = $evolution->sendMediaMessage(
                    $phone,
                    $mediaUrl,
                    $captionForMedia,
                    $mediaType,
                    $mediaType === 'video' ? null : $fileName,
                    $mimeType,
                    $instanceKey
                );

                if (!$response) {
                    throw new \RuntimeException('Evolution API rejected the media payload.');
                }

                $messageId = $response['key']['id'] ?? $response['data']['id'] ?? $response['messageId'] ?? uniqid('wa_media_', true);
                $messageModel = Message::createOrUpdateFromWebhook([
                    'integration_source' => 'whatsapp_direct',
                    'integration_id' => $messageId,
                    'instance_name' => $conversation->instance_name,
                    'content' => $captionForMedia ?: '[' . Str::title($mediaType) . ']',
                    'content_type' => $this->mapUnifiedContentType($mediaType),
                    'message_type' => 'outgoing',
                    'sender' => [
                        'id' => Auth::id(),
                        'name' => Auth::user()->name ?? 'Agent',
                        'type' => 'agent',
                    ],
                    'status' => 'sent',
                    'from_number' => 'me',
                    'to_number' => $phone,
                    'attachments' => [$this->buildWhatsappAttachmentPayload($mediaUrl, $fileName, $mimeType, $mediaType, $mediaPath, $file->getSize())],
                    'media_url' => $mediaUrl,
                    'media_path' => $mediaPath,
                    'media_mime_type' => $mimeType,
                    'media_filename' => $fileName,
                    'raw_payload' => $response,
                ], $conversation);

                if ($messageModel) {
                    $messageModel->refresh();
                    $messageModel->load('messageAttachments');
                    event(new \App\Events\ConversationMessageSent($messageModel));
                    $formatted = $this->formatSimpleMessageResponse($messageModel);
                    if ($formatted) {
                        $formattedMessages[] = $formatted;
                    }
                }

                $results[] = [
                    'id' => $messageModel?->id,
                    'integration_id' => $messageId,
                    'file' => $fileName,
                    'media_type' => $mediaType,
                    'status' => 'sent',
                ];
            } catch (\Throwable $exception) {
                Log::error('Failed to send WhatsApp media attachment', [
                    'conversation_id' => $conversation->id,
                    'error' => $exception->getMessage(),
                ]);

                $failures[] = [
                    'file' => $file->getClientOriginalName(),
                    'error' => $exception->getMessage(),
                ];
            }
        }

        $conversation->update(['last_activity_at' => now()]);

        if (empty($results)) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to send attachments.',
                'details' => $failures,
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => $formattedMessages[0] ?? null,
            'messages' => $formattedMessages,
            'results' => $results,
            'failed' => $failures,
        ]);
    }

    private function storeWhatsappMedia(\Illuminate\Http\UploadedFile $file): array
    {
        $mimeType = $file->getClientMimeType();
        $mediaType = $this->detectWhatsappMediaType($mimeType);
        $folder = 'whatsapp/uploads/' . now()->format('Y/m');
        $filename = Str::uuid()->toString() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs($folder, $filename, 'public');

        return [
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
            'mime_type' => $mimeType,
            'media_type' => $mediaType,
            'original_name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
        ];
    }

    private function detectWhatsappMediaType(?string $mimeType): string
    {
        if (!$mimeType) {
            return 'document';
        }

        if (str_starts_with($mimeType, 'image/')) {
            return 'image';
        }

        if (str_starts_with($mimeType, 'video/')) {
            return 'video';
        }

        if (str_starts_with($mimeType, 'audio/')) {
            return 'audio';
        }

        return 'document';
    }

    private function buildWhatsappAttachmentPayload(string $url, string $name, ?string $mime, string $mediaType, string $path, int $size): array
    {
        return [
            'id' => Str::uuid()->toString(),
            'name' => $name,
            'filename' => $name,
            'file_type' => $mediaType,
            'mime_type' => $mime,
            'size' => $size,
            'file_size' => $size,
            'file_size_formatted' => $this->formatFileSize($size),
            'url' => $url,
            'download_url' => $url,
            'preview_url' => $url,
            'storage_path' => $path,
            'is_image' => $mediaType === 'image',
            'is_video' => $mediaType === 'video',
            'is_audio' => $mediaType === 'audio',
            'is_document' => $mediaType === 'document',
        ];
    }

    private function formatFileSize(?int $bytes): ?string
    {
        if ($bytes === null) {
            return null;
        }

        if ($bytes === 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int) floor(log($bytes, 1024));
        $power = min($power, count($units) - 1);

        $value = $bytes / (1024 ** $power);

        return number_format($value, $power === 0 ? 0 : 2) . ' ' . $units[$power];
    }

    private function resolveWhatsappRecipient(Conversation $conversation): string
    {
        if (!empty($conversation->contact_phone)) {
            return $this->cleanWhatsAppPhoneNumber($conversation->contact_phone);
        }

        if (!empty($conversation->remote_jid)) {
            return $this->cleanWhatsAppPhoneNumber($conversation->remote_jid);
        }

        if (!empty($conversation->display_id)) {
            return $this->cleanWhatsAppPhoneNumber($conversation->display_id);
        }

        throw new \RuntimeException('Unable to determine WhatsApp recipient.');
    }

    private function getWhatsappInstanceKey(Conversation $conversation): string
    {
        return $conversation->instance_name ?: config('services.evolution_api.instance');
    }

    /**
     * Clean WhatsApp phone number by removing JID suffixes
     * Handles LID (@lid), normal contacts (@s.whatsapp.net), and groups (@g.us)
     */
    private function cleanWhatsAppPhoneNumber(string $phone): string
    {
        $trimmed = trim($phone);

        // Preserve full JID for linked-device identifiers so Evolution can route by remoteJid
        if (str_contains($trimmed, '@lid')) {
            return $trimmed;
        }

        // Remove WhatsApp JID suffixes for standard contacts/groups
        return str_replace(['@s.whatsapp.net', '@g.us'], '', $trimmed);
    }

    private function formatSimpleMessageResponse(?Message $message): ?array
    {
        if (!$message) {
            return null;
        }

        return [
            'id' => $message->id,
            'conversation_id' => $message->conversation_id,
            'content' => $message->content,
            'message_type' => $message->message_type,
            'status' => $message->status,
            'integration_source' => $message->integration_source,
            'created_at' => $message->created_at?->toISOString(),
            'sender' => [
                'id' => $message->sender_id,
                'name' => $message->sender_name,
                'type' => $message->sender_type,
            ],
            'sender_user_id' => $message->sender_user_id, // ✅ Required for canDeleteMessage() check
            'attachments' => $this->mapMessageAttachmentsForResponse($message),
            'uploaded_attachments' => $this->mapMessageAttachmentsForResponse($message), // ✅ For compatibility
            'has_formatting' => !empty($message->metadata['has_formatting']),
        ];
    }

    private function mapMessageAttachmentsForResponse(Message $message): array
    {
        $attachments = [];

        if ($message->relationLoaded('messageAttachments') && $message->messageAttachments) {
            $attachments = $message->messageAttachments->map(function ($attachment) {
                return [
                    'id' => $attachment->id,
                    'filename' => $attachment->original_filename,
                    'file_type' => $attachment->file_type,
                    'mime_type' => $attachment->mime_type,
                    'is_image' => $attachment->is_image,
                    'is_video' => $attachment->is_video,
                    'url' => $attachment->preview_url ?? $attachment->download_url,
                    'download_url' => $attachment->download_url,
                    'preview_url' => $attachment->preview_url,
                    'file_size' => $attachment->file_size,
                    'file_size_formatted' => $attachment->file_size_formatted,
                ];
            })->toArray();
        }

        if (empty($attachments) && $message->attachments) {
            $attachments = is_array($message->attachments) ? $message->attachments : [];
        }

        return $attachments;
    }

    private function mapUnifiedContentType(string $messageType): string
    {
        return match (strtolower($messageType)) {
            'image' => 'image',
            'video' => 'video',
            'audio' => 'audio',
            'document', 'sticker', 'location', 'contact', 'file' => 'file',
            default => 'text',
        };
    }

    /**
     * Send WhatsApp template to conversation
     */
    public function sendTemplate(Request $request, $conversationId)
    {
        try {
            $request->validate([
                'template_id' => 'required|exists:whatsapp_templates,id',
                'template_params' => 'nullable|array',
            ]);

            $conversation = Conversation::findOrFail($conversationId);
            $template = \App\Models\WhatsappTemplate::findOrFail($request->template_id);
            $user = auth()->user();
            $isSuperAdmin = $user->hasRole('super_admin');
            $isAdmin = $user->hasRole('admin');
            $isAgent = $user->hasRole('agent');

            // Permission check: Agents must be assigned, Admin/Super Admin can send without assignment
            if ($isAgent) {
                if (!$conversation->user_id || $conversation->user_id !== $user->id) {
                    return response()->json([
                        'success' => false,
                        'error' => 'You are not assigned to this conversation. Only Super Admin or Admin can send templates to unassigned conversations.'
                    ], 403);
                }
            }

            // Verify conversation channel matches template channel
            if ($conversation->channel->chatwoot_inbox_id != $template->inbox_id) {
                return response()->json([
                    'success' => false,
                    'error' => 'Template does not belong to this conversation\'s channel'
                ], 400);
            }

            // Process template parameters
            $templateParams = $request->template_params ?? [];
            $processedParams = [];

            if (!empty($templateParams)) {
                foreach ($templateParams as $index => $value) {
                    $processedParams[] = [
                        'type' => 'text',
                        'text' => $value
                    ];
                }
            }

            // Extract namespace from template
            $namespace = $this->extractTemplateNamespace($template);

            // Determine message attribution (same logic as sendMessage)
            $attributedUserId = $conversation->user_id ?? Auth::id();
            $actualSenderId = Auth::id();

            // Send template via Chatwoot API
            $chatwootService = \App\Services\ChatwootService::withActiveConfig();
            $result = $chatwootService->sendWhatsAppTemplate(
                $conversation->chatwoot_id,
                $template->name,
                $namespace,
                $template->language,
                $template->category,
                $processedParams
            );

            if (!$result || isset($result['error'])) {
                Log::error('Failed to send WhatsApp template via Chatwoot', [
                    'conversation_id' => $conversationId,
                    'template_id' => $template->id,
                    'error' => $result['error'] ?? 'Unknown error'
                ]);

                return response()->json([
                    'success' => false,
                    'error' => $result['error'] ?? 'Failed to send template to Chatwoot'
                ], 500);
            }

            // Store message in local database
            $messageContent = $template->body_text;

            // Replace parameters in content for display
            if (!empty($templateParams)) {
                $paramIndex = 1;
                foreach ($templateParams as $value) {
                    $messageContent = str_replace("{{{$paramIndex}}}", $value, $messageContent);
                    $paramIndex++;
                }
            }

            $metadata = [
                'template_params' => $processedParams,
                'is_template_message' => true,
                'template_name' => $template->name,
                'template_language' => $template->language,
                'template_category' => $template->category
            ];

            $messageModel = Message::create([
                'conversation_id' => $conversation->id,
                'chatwoot_conversation_id' => $conversation->chatwoot_id,
                'chatwoot_id' => $result['message_id'] ?? $result['message']['id'] ?? null,
                'content' => $messageContent,
                'message_type' => 'outgoing',
                'sender_type' => 'agent',
                'sender_name' => $user->name,
                'sender_email' => $user->email,
                'sender_user_id' => $attributedUserId,
                'actual_sender_user_id' => $actualSenderId,
                'status' => 'sent',
                'content_type' => 'text',
                'metadata' => $metadata,
                'chatwoot_created_at' => isset($result['message']['created_at']) ? \Carbon\Carbon::parse($result['message']['created_at']) : now(),
            ]);

            Log::info('WhatsApp template sent successfully', [
                'conversation_id' => $conversationId,
                'template_id' => $template->id,
                'template_name' => $template->name,
                'message_id' => $messageModel->id,
                'chatwoot_message_id' => $result['message_id'] ?? $result['message']['id'] ?? null,
                'attributed_user_id' => $attributedUserId,
                'actual_sender_id' => $actualSenderId
            ]);

            return response()->json([
                'success' => true,
                'message' => [
                    'id' => $messageModel->id,
                    'chatwoot_id' => $messageModel->chatwoot_id,
                    'content' => $messageModel->content,
                    'message_type' => $messageModel->message_type,
                    'sender' => [
                        'name' => $user->name,
                        'email' => $user->email,
                        'type' => 'agent'
                    ],
                    'status' => $messageModel->status,
                    'created_at' => $messageModel->created_at->toISOString(),
                    'metadata' => $metadata
                ]
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error sending WhatsApp template: ' . $e->getMessage(), [
                'conversation_id' => $conversationId,
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'error' => 'Failed to send template: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Extract template namespace from WhatsApp template
     */
    private function extractTemplateNamespace(\App\Models\WhatsappTemplate $template): string
    {
        // 1. Try to get namespace from components metadata (preferred)
        if (is_array($template->components)) {
            foreach ($template->components as $component) {
                if (isset($component['namespace'])) {
                    return $component['namespace'];
                }
            }
        }

        // 2. Try to extract from additional_attributes (if it exists)
        if (isset($template->additional_attributes) && is_array($template->additional_attributes)) {
            if (isset($template->additional_attributes['namespace'])) {
                return $template->additional_attributes['namespace'];
            }
        }

        // 3. Fallback: Use template_id as namespace (common for WhatsApp Cloud API)
        if (!empty($template->template_id)) {
            return $template->template_id;
        }

        // 4. Ultimate fallback to .env or 'default'
        return env('WHATSAPP_TEMPLATE_NAMESPACE', 'default');
    }

    /**
     * Sync WhatsApp message statuses from Chatwoot
     * This is called automatically when opening a conversation
     *
     * @param int $conversationId - Local conversation ID
     * @param bool $onlyPending - If true, only sync messages not yet 'read' (default: true for performance)
     * @return \Illuminate\Http\JsonResponse
     */
    public function syncMessageStatuses($conversationId, Request $request)
    {
        try {
            $conversation = Conversation::findOrFail($conversationId);
            $onlyPending = $request->input('only_pending', true);

            // Build query for messages to check
            $query = Message::where('conversation_id', $conversation->id)
                ->where('message_type', 'outgoing');

            // Optionally filter to only pending messages (not yet read)
            if ($onlyPending) {
                $query->whereIn('status', ['sent', 'delivered']);
            }

            $localMessages = $query->get();

            // If no messages need checking, return early
            if ($localMessages->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'message' => 'No messages need status updates',
                    'updated_count' => 0
                ]);
            }

            // Check if chatwoot_id exists
            if (!$conversation->chatwoot_id) {
                return response()->json([
                    'success' => false,
                    'error' => 'Conversation does not have a Chatwoot ID'
                ], 400);
            }

            // Fetch latest message statuses from Chatwoot
            $chatwootService = ChatwootService::withActiveConfig();
            $chatwootMessages = $chatwootService->getMessages($conversation->chatwoot_id);

            if ($chatwootMessages === null) {
                return response()->json([
                    'success' => false,
                    'error' => 'Failed to fetch messages from Chatwoot'
                ], 500);
            }

            // Update message statuses
            $result = $this->updateMessageStatuses($localMessages, $chatwootMessages, $conversationId);

            Log::info('Synced message statuses for conversation', [
                'conversation_id' => $conversationId,
                'only_pending' => $onlyPending,
                'messages_checked' => $localMessages->count(),
                'updated_count' => $result['updated_count']
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Message statuses synchronized successfully',
                'updated_count' => $result['updated_count'],
                'status_updates' => $result['status_updates']
            ]);

        } catch (\Exception $e) {
            Log::error('Error syncing message statuses', [
                'conversation_id' => $conversationId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to sync message statuses: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update local message statuses based on Chatwoot data
     * Extracted for DRY principle
     *
     * @param \Illuminate\Database\Eloquent\Collection $localMessages
     * @param array $chatwootMessages
     * @param int $conversationId
     * @return array ['updated_count' => int, 'status_updates' => array]
     */
    private function updateMessageStatuses($localMessages, $chatwootMessages, $conversationId)
    {
        // Create a map of Chatwoot message IDs to their full data for O(1) lookup
        $messageMap = collect($chatwootMessages)->keyBy('id');

        $updatedCount = 0;
        $statusUpdates = [];

        // Update each local message with its current Chatwoot status
        foreach ($localMessages as $message) {
            if (!$message->chatwoot_id || !isset($messageMap[$message->chatwoot_id])) {
                continue;
            }

            $chatwootMessage = $messageMap[$message->chatwoot_id];
            $newStatus = $chatwootMessage['status'] ?? 'sent';

            // Only update if status has changed
            if ($message->status !== $newStatus) {
                $oldStatus = $message->status;

                // Prepare update data
                $updateData = ['status' => $newStatus];

                // If message failed, capture error details
                if ($newStatus === 'failed') {
                    $errorDetails = [];

                    // Check for external_error
                    if (isset($chatwootMessage['external_error'])) {
                        $errorDetails['external_error'] = $chatwootMessage['external_error'];
                    }

                    // Check for error in conversation
                    if (isset($chatwootMessage['conversation']['additional_attributes']['external_error'])) {
                        $errorDetails['conversation_error'] = $chatwootMessage['conversation']['additional_attributes']['external_error'];
                    }

                    // Check for error_code
                    if (isset($chatwootMessage['error_code'])) {
                        $errorDetails['error_code'] = $chatwootMessage['error_code'];
                    }

                    // Check for error_message
                    if (isset($chatwootMessage['error_message'])) {
                        $errorDetails['error_message'] = $chatwootMessage['error_message'];
                    }

                    // Store timestamp
                    $errorDetails['error_timestamp'] = now()->toIso8601String();

                    // If no specific error found, add generic message
                    if (empty($errorDetails) || count($errorDetails) === 1) {
                        $errorDetails['message'] = 'Message delivery failed. Check WhatsApp Business Manager for details.';
                    }

                    $updateData['error_details'] = $errorDetails;

                    Log::warning('Message failed with error details', [
                        'message_id' => $message->chatwoot_id,
                        'error_details' => $errorDetails
                    ]);
                }

                $message->update($updateData);

                $updatedCount++;
                $statusUpdates[] = [
                    'message_id' => $message->chatwoot_id,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus
                ];

                Log::info('Updated message status from Chatwoot', [
                    'message_id' => $message->chatwoot_id,
                    'conversation_id' => $conversationId,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus
                ]);
            }
        }

        return [
            'updated_count' => $updatedCount,
            'status_updates' => $statusUpdates
        ];
    }

    /**
     * Mark conversation messages as read
     */
    public function markAsRead(Request $request, $conversationId)
    {
        try {
            $conversation = Conversation::withCount([
                'messages as unread_count' => function ($query) {
                    $query->where('message_type', 'incoming')
                        ->where('sender_type', 'contact')
                        ->where('mark_as_read', false)
                        ->whereNull('deleted_at');
                }
            ])->findOrFail($conversationId);

            $userId = Auth::id();

            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            $markedCount = $conversation->markAsReadForUser($userId);

            // Update conversation last activity if any messages were marked as read
            if ($markedCount > 0) {
                $conversation->updateLastActivity();
            }

            return response()->json([
                'success' => true,
                'marked_read' => $markedCount,
                'conversation_id' => $conversationId,
                'unread_count' => 0 // After markAsReadForUser, unread_count is effectively 0 for this conversation
            ]);
        } catch (\Exception $e) {
            Log::error('Error marking messages as read: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to mark messages as read'
            ], 500);
        }
    }

    /**
     * Soft delete a message
     *
     * @param int $messageId
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteMessage($messageId)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            // Find the message
            $message = Message::with('conversation')->findOrFail($messageId);

            // Check if already deleted
            if ($message->isDeleted()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Message is already deleted'
                ], 400);
            }

            // Check permission using the model method
            if (!$message->canBeDeletedBy($user)) {
                Log::warning('Message deletion permission denied', [
                    'message_id' => $messageId,
                    'user_id' => $user->id,
                    'user_role' => $user->roles->pluck('name')->first(),
                    'sender_user_id' => $message->sender_user_id,
                    'actual_sender_user_id' => $message->actual_sender_user_id,
                    'message_type' => $message->message_type,
                    'sender_type' => $message->sender_type,
                    'is_deleted' => $message->isDeleted(),
                    'is_system_message' => $message->isSystemMessage(),
                ]);

                return response()->json([
                    'success' => false,
                    'error' => 'You do not have permission to delete this message'
                ], 403);
            }

            // Soft delete the message
            $message->softDeleteMessage($user);

            // Update conversation metrics after deletion
            $this->updateConversationMetricsAfterDelete($message->conversation);

            // Broadcast deletion event to all conversation participants
            broadcast(new \App\Events\MessageDeleted(
                $message->conversation_id,
                $message->id,
                $user->id,
                $user->name
            ))->toOthers();

            Log::info('Message soft deleted', [
                'message_id' => $messageId,
                'conversation_id' => $message->conversation_id,
                'deleted_by' => $user->id,
                'deleted_by_name' => $user->name,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Message deleted successfully',
                'message_id' => $message->id,
                'deleted_by' => $user->name,
                'deleted_at' => $message->deleted_at->toIso8601String()
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Message not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Message deletion failed', [
                'message_id' => $messageId,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to delete message: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update conversation metrics after message deletion
     *
     * @param Conversation $conversation
     * @return void
     */
    private function updateConversationMetricsAfterDelete(Conversation $conversation): void
    {
        // Recalculate unread count (exclude deleted messages)
        $unreadCount = Message::where('conversation_id', $conversation->id)
            ->where('message_type', 'incoming')
            ->where('sender_type', 'contact')
            ->where('mark_as_read', false)
            ->whereNull('deleted_at')
            ->count();

        // Update last message (get latest non-deleted message)
        $lastMessage = Message::where('conversation_id', $conversation->id)
            ->whereNull('deleted_at')
            ->orderBy('created_at', 'desc')
            ->first();

        // Prepare update data
        $updateData = ['unread_count' => $unreadCount];

        if ($lastMessage) {
            $updateData['last_message_at'] = $lastMessage->created_at;
        } else {
            // If no messages left, clear last message data
            $updateData['last_message_at'] = null;
        }

        $conversation->update($updateData);

        Log::info('Conversation metrics updated after message deletion', [
            'conversation_id' => $conversation->id,
            'new_unread_count' => $unreadCount,
            'last_message_at' => $updateData['last_message_at'],
        ]);
    }

    /**
     * Assign conversation to current user
     */
    public function assignToMe($conversationId)
    {
        try {
            $conversation = Conversation::findOrFail($conversationId);
            $user = Auth::check() ? Auth::user() : null;

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            // Check if user has permission to self-assign (requires "chat discuss" or higher)
            // Self-assign is part of "chat discuss" (Level 2) in the cumulative permission hierarchy
            $permissionService = app(\App\Services\ConversationPermissionService::class);
            if (!$permissionService->hasDiscussPermission($user)) {
                return response()->json([
                    'success' => false,
                    'error' => 'You do not have permission to assign conversations. Required: "Discuss (Chat & Self-assign)" permission.'
                ], 403);
            }

            // UPDATED: Update conversation assignment (both old and new fields)
            $conversation->update([
                'user_id' => $user->id,  // Keep for backward compatibility
                'owner_id' => $user->id, // NEW: Set owner for multiple agent system
            ]);

            // NEW: Check if user already has an assignment (to avoid unique constraint violation)
            $existingAssignment = \DB::table('conversation_assignments')
                ->where('conversation_id', $conversationId)
                ->where('user_id', $user->id)
                ->first();

            if ($existingAssignment) {
                // Update existing assignment to owner role
                \DB::table('conversation_assignments')
                    ->where('conversation_id', $conversationId)
                    ->where('user_id', $user->id)
                    ->update([
                        'role' => 'owner',
                        'assigned_by' => $user->id,
                        'updated_at' => now(),
                    ]);
            } else {
                // Remove any other existing owner assignment
                \DB::table('conversation_assignments')
                    ->where('conversation_id', $conversationId)
                    ->where('role', 'owner')
                    ->delete();

                // Create new owner assignment
                \DB::table('conversation_assignments')->insert([
                    'conversation_id' => $conversationId,
                    'user_id' => $user->id,
                    'role' => 'owner',
                    'assigned_by' => $user->id, // Self-assigned
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Update receiver_user_id for unread messages in this conversation
            Message::where('conversation_id', $conversationId)
                ->where('message_type', 'incoming')
                ->where('sender_type', 'contact')
                ->whereNull('receiver_user_id')
                ->update(['receiver_user_id' => $user->id]);

            // Fire event for real-time updates (wrapped in try-catch to prevent blocking)
            try {
                event(new \App\Events\ConversationUpdated($conversation));
            } catch (\Exception $eventError) {
                Log::warning('Error firing ConversationUpdated event (assignment)', [
                    'error' => $eventError->getMessage(),
                    'conversation_id' => $conversationId
                ]);
                // Continue execution even if event fails
            }

            // NEW: Fire ownership event for multiple agent system (wrapped in try-catch to prevent blocking)
            try {
                event(new ConversationOwnershipTransferred(
                    $conversation->fresh(),
                    null, // No old owner for self-assignments
                    $user,
                    $user, // Assigned by self
                    null // No old owner action
                ));
            } catch (\Exception $eventError) {
                Log::error('Error firing ConversationOwnershipTransferred event', [
                    'error' => $eventError->getMessage()
                ]);
                // Continue execution even if event fails
            }

            // Reload conversation with relationships
            $conversation->load(['owner', 'assistants']);

            return response()->json([
                'success' => true,
                'message' => 'Conversation assigned to you successfully',
                'conversation' => [
                    'id' => $conversation->id,
                    'assigned_agent_id' => $user->id,
                    'assigned_agent_name' => $user->name,
                    'assigned_agent_email' => $user->email,
                    // NEW: Add owner and assistants data
                    'owner_id' => $conversation->owner_id,
                    'owner' => $conversation->owner ? [
                        'id' => $conversation->owner->id,
                        'name' => $conversation->owner->name,
                        'email' => $conversation->owner->email,
                    ] : null,
                    'assistants' => $conversation->assistants->map(function ($assistant) {
                        return [
                            'id' => $assistant->id,
                            'name' => $assistant->name,
                            'email' => $assistant->email,
                        ];
                    }),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error assigning conversation: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to assign conversation'
            ], 500);
        }
    }

    /**
     * Check if current user can send messages to this conversation
     */
    public function checkAssignmentStatus($conversationId)
    {
        try {
            $conversation = Conversation::with('user:id,name')->findOrFail($conversationId);
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            $currentUserId = $user->id;

            // Use ConversationPermissionService for proper permission checks
            $permissionService = app(ConversationPermissionService::class);

            $isSuperAdmin = $user->hasRole('super_admin');
            $isAdmin = $user->hasRole('admin');
            $isAdminOrSuperAdmin = $isSuperAdmin || $isAdmin;

            // Use new assignment system: self-assign only for truly unassigned conversations
            $isUnassigned = $conversation->isUnassigned();
            $isAssignedToCurrentUser = $conversation->isAssignedTo($currentUserId);

            // IMPORTANT: Role permission is FIRST PRIORITY
            // Even if user is owner/assigned, they need "chat discuss" permission to send messages
            // Use the permission service which properly checks for discuss permission
            $canSendMessages = $permissionService->canSendMessage($user, $conversation);

            // For requires_assignment: only show "Assign to Me" if user CAN self-assign
            // This also respects the discuss permission check
            $canSelfAssign = $permissionService->canSelfAssign($user, $conversation);
            $requiresAssignment = $isUnassigned && !$isAssignedToCurrentUser && $canSelfAssign;

            return response()->json([
                'success' => true,
                'can_send_messages' => (bool) $canSendMessages,
                'requires_assignment' => (bool) $requiresAssignment,
                'is_assigned_to_current_user' => (bool) $isAssignedToCurrentUser,
                'current_user_role' => $isAssignedToCurrentUser ? $conversation->getUserRole($currentUserId) : null,
                'assigned_agent_id' => $conversation->user_id,
                'assigned_agent_name' => $conversation->user?->name,
                'current_user_id' => $currentUserId
            ]);
        } catch (\Exception $e) {
            Log::error('Error checking assignment status: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to check assignment status'
            ], 500);
        }
    }

    /**
     * Get agents list for current admin with hierarchical structure
     */
    public function getFilteredAgentsList()
    {
        try {
            $user = Auth::user();
            $result = [];

            if ($user->isSuperAdmin()) {
                // Super admin sees all admins and their agents in hierarchical format
                $admins = User::role('admin')->where('status', 'active')->with([
                    'agents' => function ($query) {
                        $query->where('status', 'active');
                    }
                ])->get();

                foreach ($admins as $admin) {
                    $adminData = [
                        'id' => $admin->id,
                        'name' => $admin->name,
                        'email' => $admin->email,
                        'role' => 'admin',
                        'is_group_header' => true,
                        'agents' => []
                    ];

                    // Add admin's agents
                    foreach ($admin->agents as $agent) {
                        $adminData['agents'][] = [
                            'id' => $agent->id,
                            'name' => $agent->name,
                            'email' => $agent->email,
                            'role' => 'agent',
                            'admin_name' => $admin->name,
                            'is_group_header' => false,
                        ];
                    }

                    $result[] = $adminData;
                }
            } elseif ($user->isAdmin() || $user->isAgent()) {

                // access channels from user
                $userChannels = $user->getAccessibleChannels();

                // get admins who have access to the same channels as the user
                $admins = User::role('admin')->where('status', 'active')->whereHas('accessibleChannels', function ($query) use ($userChannels) {
                    $query->whereIn('channels.id', $userChannels->pluck('id'));
                })->with([
                            'agents' => function ($query) {
                                $query->where('status', 'active');
                            }
                        ])->get();

                foreach ($admins as $admin) {
                    $adminData = [
                        'id' => $admin->id,
                        'name' => $admin->name,
                        'email' => $admin->email,
                        'role' => 'admin',
                        'is_group_header' => true,
                        'agents' => []
                    ];

                    // Add admin's agents
                    foreach ($admin->agents as $agent) {
                        $adminData['agents'][] = [
                            'id' => $agent->id,
                            'name' => $agent->name,
                            'email' => $agent->email,
                            'role' => 'agent',
                            'admin_name' => $admin->name,
                            'is_group_header' => false,
                        ];
                    }

                    $result[] = $adminData;
                }
            }
            // For agents, we don't return any list (they can't assign)

            return response()->json([
                'success' => true,
                'agents' => $result,
                'user_role' => $user->getRoleNames()->first()
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting agents list: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to get agents list'
            ], 500);
        }
    }

    public function getAgentsList()
    {
        try {
            $user = Auth::user();
            $result = [];

            if ($user->isSuperAdmin()) {
                // Super admin sees all admins and their agents in hierarchical format
                $admins = User::role('admin')->where('status', 'active')->with([
                    'agents' => function ($query) {
                        $query->where('status', 'active');
                    }
                ])->get();

                foreach ($admins as $admin) {
                    $adminData = [
                        'id' => $admin->id,
                        'name' => $admin->name,
                        'email' => $admin->email,
                        'role' => 'admin',
                        'is_group_header' => true,
                        'agents' => []
                    ];

                    // Add admin's agents
                    foreach ($admin->agents as $agent) {
                        $adminData['agents'][] = [
                            'id' => $agent->id,
                            'name' => $agent->name,
                            'email' => $agent->email,
                            'role' => 'agent',
                            'admin_name' => $admin->name,
                            'is_group_header' => false,
                        ];
                    }

                    $result[] = $adminData;
                }
            } elseif ($user->isAdmin()) {
                // Admin sees only their agents (not including themselves in assignment)
                $agents = $user->agents()->where('status', 'active')->get();

                foreach ($agents as $agent) {
                    $result[] = [
                        'id' => $agent->id,
                        'name' => $agent->name,
                        'email' => $agent->email,
                        'role' => 'agent',
                        'is_group_header' => false,
                    ];
                }
            }
            // For agents, we don't return any list (they can't assign)

            return response()->json([
                'success' => true,
                'agents' => $result,
                'user_role' => $user->getRoleNames()->first()
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting agents list: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to get agents list'
            ], 500);
        }
    }

    /**
     * Assign conversation to a specific agent
     */
    public function assignToAgent(Request $request, $conversationId)
    {
        try {
            $request->validate([
                'agent_id' => 'required|exists:users,id'
            ]);

            $conversation = Conversation::findOrFail($conversationId);
            $user = Auth::user();
            $agentId = $request->agent_id;

            // Verify the current user has permission to assign
            if (!$user->isSuperAdmin() && !$user->isAdmin()) {
                // If user is an agent, they can only assign to themselves
                if ($agentId != $user->id) {
                    return response()->json([
                        'success' => false,
                        'error' => 'You do not have permission to assign to other agents'
                    ], 403);
                }
            }

            // Verify the agent belongs to the current admin
            $targetAgent = User::find($agentId);
            if (!$targetAgent) {
                return response()->json([
                    'success' => false,
                    'error' => 'Agent not found'
                ], 404);
            }

            // Check if admin is trying to assign to their own agents
            if ($user->isAdmin() && $targetAgent->id !== $user->id && $targetAgent->admin_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'error' => 'You can only assign to your own agents'
                ], 403);
            }

            // Use assignment service for consistent multi-agent behavior
            /** @var \App\Services\ConversationAssignmentService $assignmentService */
            $assignmentService = app(\App\Services\ConversationAssignmentService::class);

            if ($conversation->owner_id) {
                // If there is already an owner, treat this as a transfer and keep the old owner as assistant
                $serviceResult = $assignmentService->transferOwnership(
                    $conversation,
                    $targetAgent,
                    $user,
                    'keep_as_assistant'
                );
            } else {
                // No owner yet - simple owner assignment
                $serviceResult = $assignmentService->assignOwner(
                    $conversation,
                    $targetAgent,
                    $user
                );
            }

            /** @var \App\Models\Conversation $updatedConversation */
            $updatedConversation = $serviceResult['conversation']->load(['owner', 'assistants']);
            return response()->json([
                'success' => true,
                'message' => 'Conversation assigned successfully',
                'conversation' => [
                    'id' => $updatedConversation->id,
                    'assigned_agent_id' => $targetAgent->id,
                    'assigned_agent_name' => $targetAgent->name,
                    'assigned_agent_email' => $targetAgent->email,
                    // NEW: Add owner and assistants data
                    'owner_id' => $updatedConversation->owner_id,
                    'owner' => $updatedConversation->owner ? [
                        'id' => $updatedConversation->owner->id,
                        'name' => $updatedConversation->owner->name,
                        'email' => $updatedConversation->owner->email,
                    ] : null,
                    'assistants' => $updatedConversation->assistants ? $updatedConversation->assistants->map(function ($assistant) {
                        return [
                            'id' => $assistant->id,
                            'name' => $assistant->name,
                            'email' => $assistant->email,
                        ];
                    }) : [],
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error assigning conversation to agent', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'conversation_id' => $conversationId,
                'agent_id' => $request->agent_id ?? null
            ]);
            return response()->json([
                'success' => false,
                'error' => 'Failed to assign conversation'
            ], 500);
        }
    }

    /**
     * Update conversation priority
     */
    public function updatePriority(Request $request, $conversationId)
    {
        try {
            $request->validate([
                'priority' => 'required|in:urgent,high,medium,low,none'
            ]);

            $conversation = Conversation::findOrFail($conversationId);

            // Update priority
            $conversation->update([
                'priority' => $request->priority,
            ]);

            // Fire event for real-time updates
            event(new \App\Events\ConversationUpdated($conversation));

            return response()->json([
                'success' => true,
                'message' => 'Priority updated successfully',
                'conversation' => [
                    'id' => $conversation->id,
                    'priority' => $conversation->priority,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating conversation priority: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to update priority'
            ], 500);
        }
    }

    /**
     * Toggle pin status for a conversation
     */
    public function togglePin(Request $request, $conversationId)
    {
        try {
            $conversation = Conversation::findOrFail($conversationId);

            // Toggle pin status
            $wasPinned = $conversation->is_pinned;
            $conversation->togglePin(auth()->id());

            // Reload to get updated values
            $conversation->refresh();

            // Try to fire event for real-time updates (don't fail if broadcasting is down)
            try {
                event(new \App\Events\ConversationUpdated($conversation));
            } catch (\Exception $eventError) {
                Log::warning('Failed to broadcast ConversationUpdated event: ' . $eventError->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => $conversation->is_pinned ? 'Conversation pinned successfully' : 'Conversation unpinned successfully',
                'conversation' => [
                    'id' => $conversation->id,
                    'is_pinned' => $conversation->is_pinned,
                    'pinned_at' => $conversation->pinned_at,
                    'pinned_by' => $conversation->pinned_by,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error toggling conversation pin: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to toggle pin status'
            ], 500);
        }
    }

    /**
     * Toggle favorite status for a conversation
     */
    public function toggleFavorite(Request $request, $conversationId)
    {
        try {
            $conversation = Conversation::findOrFail($conversationId);

            // Toggle favorite status
            $conversation->toggleFavorite();

            // Reload to get updated values
            $conversation->refresh();

            // Try to fire event for real-time updates
            try {
                event(new \App\Events\ConversationUpdated($conversation));
            } catch (\Exception $eventError) {
                Log::warning('Failed to broadcast ConversationUpdated event: ' . $eventError->getMessage());
            }

            return response()->json([
                'success' => true,
                'message' => $conversation->is_favorite ? 'Conversation added to favorites' : 'Conversation removed from favorites',
                'conversation' => [
                    'id' => $conversation->id,
                    'is_favorite' => $conversation->is_favorite,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error toggling conversation favorite: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to toggle favorite status'
            ], 500);
        }
    }

    /**
     * Get updated conversation data (for real-time updates)
     */
    public function getConversationUpdate($conversationId)
    {
        try {
            $conversation = Conversation::findOrFail($conversationId);

            return response()->json([
                'success' => true,
                'conversation' => [
                    'id' => $conversation->id,
                    'unread_count' => Message::getUnreadCountForConversation($conversation->id, Auth::check() ? Auth::id() : null),
                    'last_activity' => $conversation->last_activity_at?->toISOString(),
                    'status' => $conversation->status,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting conversation update: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to get conversation update'
            ], 500);
        }
    }

    /**
     * Sync channels from Chatwoot to local database
     */
    public function syncChannels()
    {
        try {
            $user = Auth::user();

            // Only super admins can sync channels
            if (!$user->isSuperAdmin()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Only super admins can sync channels'
                ], 403);
            }

            $imported = 0;
            $updated = 0;

            // Fetch inboxes from Chatwoot
            $inboxes = $this->fetchInboxes();

            if (empty($inboxes)) {
                return response()->json([
                    'success' => false,
                    'error' => 'No inboxes found in Chatwoot'
                ], 404);
            }

            foreach ($inboxes as $inbox) {
                try {
                    // Create or update local channel record
                    $channel = \App\Models\Channel::updateOrCreate(
                        [
                            'chatwoot_inbox_id' => $inbox['id'],
                        ],
                        [
                            'name' => $inbox['name'],
                            'type' => $this->mapChannelType($inbox['channel_type'] ?? 'unknown'),
                            'description' => $inbox['description'] ?? 'Chatwoot channel: ' . $inbox['name'],
                            'configuration' => [
                                'chatwoot_inbox_id' => $inbox['id'],
                                'channel_type' => $inbox['channel_type'] ?? 'unknown',
                                'avatar_url' => $inbox['avatar_url'] ?? null,
                                'greeting_enabled' => $inbox['greeting_enabled'] ?? false,
                                'greeting_message' => $inbox['greeting_message'] ?? null,
                            ],
                            'is_active' => true,
                            'created_by' => $user->id,
                        ]
                    );

                    if ($channel->wasRecentlyCreated) {
                        $imported++;
                        Log::info('Created new channel: ' . $channel->name);
                    } else {
                        $updated++;
                        Log::info('Updated channel: ' . $channel->name);
                    }

                } catch (\Exception $e) {
                    Log::error('Error processing inbox: ' . $e->getMessage(), [
                        'inbox_id' => $inbox['id'] ?? 'unknown',
                        'inbox_name' => $inbox['name'] ?? 'unknown'
                    ]);
                    continue;
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Channels synced successfully',
                'imported' => $imported,
                'updated' => $updated,
                'total' => $imported + $updated
            ]);

        } catch (\Exception $e) {
            Log::error('Error syncing channels: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to sync channels: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Map Chatwoot channel type to local channel type
     */
    private function mapChannelType(string $chatwootType): string
    {
        return match (strtolower($chatwootType)) {
            'channel::whatsapp' => 'whatsapp',
            'channel::whatsapp_direct' => 'whatsapp_direct',
            'channel::facebookpage' => 'facebook',
            'channel::telegram' => 'telegram',
            'channel::email' => 'email',
            'channel::sms' => 'sms',
            'channel::webwidget' => 'website',
            default => 'unknown',
        };
    }

    /**
     * Get all available tags for assignment
     */
    /**
     * Get tags filtered by user's department access
     */
    public function getTags()
    {
        try {
            $user = Auth::user();

            $query = Tag::active()
                ->select('id', 'name', 'description', 'color', 'department_id');

            // Filter tags by user's accessible departments (unless super_admin)
            if (!$user->hasRole('super_admin')) {
                $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
                $query->where(function ($q) use ($userDepartmentIds) {
                    $q->whereIn('department_id', $userDepartmentIds)
                        ->orWhereNull('department_id'); // Include tags without department
                });
            }

            $tags = $query->orderBy('name')->get();

            return response()->json([
                'success' => true,
                'tags' => $tags
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching tags: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch tags'
            ], 500);
        }
    }

    /**
     * Get tags assigned to a conversation
     */
    public function getConversationTags($conversationId)
    {
        try {
            $conversation = Conversation::findOrFail($conversationId);
            $tags = $conversation->tags()
                ->select('tags.id', 'tags.name', 'tags.color')
                ->withPivot('assigned_by', 'notes', 'created_at')
                ->get();

            return response()->json([
                'success' => true,
                'tags' => $tags
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching conversation tags: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch conversation tags'
            ], 500);
        }
    }

    /**
     * Get labels assigned to a conversation
     */
    public function getConversationLabels($conversationId)
    {
        try {
            $user = Auth::user();
            $conversation = Conversation::findOrFail($conversationId);

            // Get labels that are visible to this user
            $labels = $conversation->labels()
                ->where(function ($query) use ($user) {
                    $query->where('is_global', true)
                        ->orWhere('created_by', $user->id);
                })
                ->select('labels.id', 'labels.name', 'labels.color', 'labels.is_global', 'labels.created_by')
                ->withPivot('assigned_by', 'assigned_at')
                ->get();

            return response()->json([
                'success' => true,
                'labels' => $labels
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching conversation labels: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch conversation labels'
            ], 500);
        }
    }

    /**
     * Assign tags to a conversation (Only one tag allowed at a time)
     */
    /**
     * Assign tag to conversation with department access validation
     */
    public function assignTags(Request $request, $conversationId)
    {
        try {
            $request->validate([
                'tag_ids' => 'required|array|size:1', // Only allow one tag
                'tag_ids.*' => 'exists:tags,id',
                'notes' => 'sometimes|string|max:500'
            ]);

            $user = Auth::user();
            $tagId = $request->tag_ids[0];

            // Get the tag and check department access
            $tag = Tag::findOrFail($tagId);

            if (!$user->hasRole('super_admin') && $tag->department_id) {
                $userDepartmentIds = $user->departments()->pluck('departments.id')->toArray();
                if (!in_array($tag->department_id, $userDepartmentIds)) {
                    return response()->json([
                        'success' => false,
                        'error' => 'You do not have access to this tag.'
                    ], 403);
                }
            }

            $conversation = Conversation::findOrFail($conversationId);

            // Remove all existing tags first (since only one tag is allowed)
            $conversation->tags()->detach();

            // Assign the new tag
            $conversation->tags()->attach($tagId, [
                'assigned_by' => Auth::id(),
                'notes' => $request->notes ?? null,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Get the assigned tag
            $assignedTag = $conversation->tags()
                ->select('tags.id', 'tags.name', 'tags.color')
                ->first();

            Log::info('Tag assigned to conversation (replaced existing)', [
                'conversation_id' => $conversationId,
                'tag_id' => $tagId,
                'assigned_by' => $user->name
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Tag assigned successfully',
                'tags' => $assignedTag ? [$assignedTag] : []
            ]);
        } catch (\Exception $e) {
            Log::error('Error assigning tag: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to assign tag'
            ], 500);
        }
    }

    /**
     * Remove a tag from a conversation
     */
    public function removeTag(Request $request, $conversationId, $tagId)
    {
        try {
            $conversation = Conversation::findOrFail($conversationId);
            $tag = Tag::findOrFail($tagId);

            $conversation->tags()->detach($tagId);

            Log::info('Tag removed from conversation', [
                'conversation_id' => $conversationId,
                'tag_id' => $tagId,
                'tag_name' => $tag->name,
                'removed_by' => Auth::user()->name
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Tag removed successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Error removing tag: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to remove tag'
            ], 500);
        }
    }

    /**
     * Generate AI summary for a conversation
     */
    public function aiSummary(Request $request, $conversationId)
    {
        try {

            $conversation = Conversation::findOrFail($conversationId);

            // find last summary for this conversation
            $lastSummary = ConversationSummary::where('conversation_id', $conversationId)->latest()->first();
            if ($lastSummary && $lastSummary->created_at > now()->subHours(1)) {
                return response()->json([
                    'success' => true,
                    'summary' => $lastSummary->formatted_summary,
                ], 200);
            }
            $summary = Conversation::generateAllTimeSummaryForConversation($conversation);
            if (empty($summary['messages'])) {
                return response()->json([
                    'success' => false,
                    'error' => 'No summary found'
                ], 404);
            }
            // Send to N8N for AI summary generation
            $response = $this->sendConversationToN8n($summary);

            // store the summary in the database conversation_summaries
            ConversationSummary::create([
                'conversation_id' => $conversationId,
                'summary' => $response['summary'],
                'client_id' => $conversation->clients_id,
                'user_id' => Auth::id(),
            ]);

            // Process summaries and send to Chatwoot as private messages
            // if (isset($response['success']) && $response['success']) {
            //     $messageSendingService = app(\App\Services\MessageSendingService::class);
            //     $messageSendingService->sendPrivateMessage(
            //         $conversation['conversation_id'],
            //         "📊 **AI Summary**\n\n" . $conversation['messages']
            //     );
            // }

            return response()->json([
                'success' => true,
                'summary' => SummaryFormatter::formatSummary($response['summary']),
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error generating last 24 hours summary: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to generate last 24 hours summary'
            ], 500);
        }
    }

    /**
     * Send conversation to n8n for summary
     */
    public function sendConversationToN8n($conversation)
    {
        try {
            $n8nService = new N8nWebhookService();
            $response = $n8nService->sendConversationToN8n($conversation);
            return $response;
        } catch (\Exception $e) {
            Log::error('Error sending conversation to n8n: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to send conversation to n8n'
            ]);
        }
    }

    // ============================================================================
    // DRY HELPER METHODS FOR CONVERSATION FILTERING
    // ============================================================================

    /**
     * Check if user has access to a specific channel (DRY method)
     *
     * @param User $user
     * @param int $channelId
     * @return bool
     */
    private function checkChannelAccess($user, $channelId)
    {
        // Super admin has access to all channels
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Channel 0 (All channels) - check if user has any channel access
        if ($channelId == 0) {
            return true;
        }

        // Find the channel
        $localChannel = \App\Models\Channel::where('id', $channelId)->first();

        if (!$localChannel) {
            return false;
        }

        // Check admin access
        if ($user->isAdmin()) {
            return $localChannel->hasAdminAccess($user->id);
        }

        // For agents and custom roles: direct channels OVERRIDE department channels
        // If user has ANY direct channel assignments, only check direct access
        $hasAnyDirectChannels = $user->accessibleChannels()->exists();

        if ($hasAnyDirectChannels) {
            // User has direct channels - ONLY check direct access
            return $user->accessibleChannels()->where('channels.id', $channelId)->exists();
        }

        // No direct channels - check department-based access
        return $user->departmentChannels()->where('channels.id', $channelId)->exists();
    }

    /**
     * Build base conversation query based on user role and channel (DRY method)
     *
     * @param User $user
     * @param int $channelId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private function buildConversationQuery($user, $channelId)
    {
        /** @var \App\Services\ConversationPermissionService $permissionService */
        $permissionService = app(\App\Services\ConversationPermissionService::class);
        $canViewUnassigned = $permissionService->hasViewUnassignedPermission($user);

        // Build base channel query
        if ($channelId == 0) {
            // For "All Channels"
            $localChannels = $this->getUserAccessibleChannels($user);
            $query = Conversation::whereIn('channel_id', $localChannels->pluck('id'));
        } else {
            // For specific channel
            $query = Conversation::where('channel_id', $channelId);
        }

        if ($user->hasAdminPrivileges()) {
            if (!$canViewUnassigned) {
                $query->where(function ($q) {
                    $q->whereNotNull('owner_id')
                        ->orWhereNotNull('user_id')
                        ->orWhereHas('assignedAgents');
                });
            }
        } else {
            $query->where(function ($q) use ($user) {
                // Agent can see conversations where they are:
                // 1. Owner (owner_id = their ID)
                $q->where('owner_id', $user->id)
                    // Support legacy ownership field too
                    ->orWhere('user_id', $user->id)
                    // 2. OR Assistant (exists in conversation_assignments)
                    ->orWhereHas('assignedAgents', function ($q) use ($user) {
                        $q->where('user_id', $user->id);
                    });
            });

            if ($canViewUnassigned) {
                $query->orWhere(function ($q) use ($channelId, $user) {
                    if ($channelId == 0) {
                        $localChannels = $this->getUserAccessibleChannels($user);
                        $q->whereIn('channel_id', $localChannels->pluck('id'));
                    } else {
                        $q->where('channel_id', $channelId);
                    }

                    $q->whereNull('owner_id')
                        ->whereNull('user_id')
                        ->whereDoesntHave('assignedAgents');
                });
            }
        }

        // SuperAdmin and admin-level users see all conversations in accessible channels,
        // except truly unassigned conversations when they lack the dedicated permission.

        return $query;
    }

    /**
     * Get channels accessible by user based on their role (DRY method)
     *
     * @param User $user
     * @return \Illuminate\Support\Collection
     */
    private function getUserAccessibleChannels($user)
    {
        if ($user->isSuperAdmin()) {
            // Super admin sees all active channels
            return \App\Models\Channel::active()->get();
        }

        if ($user->isAdmin()) {
            // Admin sees only channels they have access to
            return $user->accessibleChannels()->where('is_active', true)->get();
        }

        // For agents and custom roles: direct channels OVERRIDE department channels
        $directChannels = $user->accessibleChannels()->where('is_active', true)->get();

        if ($directChannels->isNotEmpty()) {
            // User has direct channels - use ONLY those
            return $directChannels;
        }

        // No direct channels - fall back to department-based channels
        return $user->departmentChannels()->where('is_active', true)->get();
    }

    /**
     * Apply conversation filter to query (DRY helper - CURRENTLY NOT USED)
     *
     * CURRENT STATUS: Frontend handles ALL filtering (see chat.blade.php -> applyFilter())
     *
     * This method is AVAILABLE but NOT USED in current implementation because:
     * ✅ Frontend filtering is 98% faster (5ms vs 250ms)
     * ✅ Reduces API calls by 85%
     * ✅ Better user experience (instant filter switching)
     *
     * USE THIS METHOD IF:
     * - Dataset becomes too large (1000+ conversations) for frontend filtering
     * - Mobile app or external API needs server-side filtering
     * - You need to filter before loading data (memory optimization)
     *
     * TO ENABLE: Uncomment lines in getChannelConversations() method
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $filter (mine|unassigned|unread|all)
     * @param User $user
     * @return void
     */
    private function applyConversationFilter($query, $filter, $user)
    {
        switch ($filter) {
            case 'mine':
                // Show only conversations assigned to current user
                $query->where('user_id', $user->id);
                break;

            case 'unassigned':
                // Show only unassigned conversations
                $query->whereNull('user_id');
                break;

            case 'unread':
                // Show conversations with unread messages
                $query->withUnreadMessages();
                break;

            case 'all':
            default:
                // No additional filter - show all accessible conversations
                // This is the default for frontend filtering approach
                break;
        }
    }

    /**
     * Toggle AI conversation globally for all clients
     *
     * Logic:
     * - When Global AI is turned OFF: All clients' is_ai_active = FALSE
     * - When Global AI is turned ON: All clients' is_ai_active = TRUE
     * - Updates the 'general' table with the new status
     * - Tracks which user made the change
     */
    public function toggleGlobalAI(Request $request)
    {
        try {
            $request->validate([
                'is_ai_active' => 'required|boolean'
            ]);

            $isAiActive = $request->input('is_ai_active');
            $userId = Auth::id();

            // Update the global AI status in the 'general' table
            General::setGlobalAIStatus($isAiActive, $userId);

            // Update ONLY active clients' is_ai_active status to match global setting
            // Inactive/archived clients remain with is_ai_active = false
            $updatedCount = DB::table('clients')
                ->where('status', 'active')
                ->update(['is_ai_active' => $isAiActive]);

            // Count inactive clients (not updated)
            $inactiveCount = DB::table('clients')
                ->where('status', 'inactive')
                ->count();

            Log::info('Global AI toggle:', [
                'status' => $isAiActive ? 'enabled' : 'disabled',
                'active_clients_updated' => $updatedCount,
                'inactive_clients_skipped' => $inactiveCount,
                'user_id' => $userId
            ]);

            $message = 'Global AI conversation ' . ($isAiActive ? 'enabled' : 'disabled') . ' successfully';
            if ($inactiveCount > 0) {
                $message .= " for {$updatedCount} active clients. {$inactiveCount} inactive clients remain with AI disabled.";
            } else {
                $message .= " for {$updatedCount} clients.";
            }

            return response()->json([
                'success' => true,
                'is_ai_active' => $isAiActive,
                'updated_count' => $updatedCount,
                'inactive_count' => $inactiveCount,
                'message' => $message
            ]);
        } catch (\Exception $e) {
            Log::error('Error toggling global AI: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to toggle global AI: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get global AI state from the 'general' table
     *
     * Returns the global AI status stored in the database,
     * along with information about who last updated it
     */
    // public function getGlobalAIState()
    // {
    //     try {
    //         // Get the global AI status from the 'general' table
    //         $general = General::with('updatedByUser')->first();

    //         if (!$general) {
    //             // If no record exists, create one with default value (false)
    //             General::setGlobalAIStatus(false, null);
    //             $general = General::first();
    //         }

    //         // Count clients for informational purposes
    //         $enabledCount = DB::table('clients')->where('is_ai_active', true)->count();
    //         $disabledCount = DB::table('clients')->where('is_ai_active', false)->count();
    //         $totalCount = $enabledCount + $disabledCount;

    //         return response()->json([
    //             'success' => true,
    //             'is_ai_active' => $general->global_ai_enabled,
    //             'enabled_count' => $enabledCount,
    //             'disabled_count' => $disabledCount,
    //             'total_count' => $totalCount,
    //             'updated_by' => $general->updatedByUser ? [
    //                 'id' => $general->updatedByUser->id,
    //                 'name' => $general->updatedByUser->name,
    //             ] : null,
    //             'updated_at' => $general->updated_at->toISOString()
    //         ]);
    //     } catch (\Exception $e) {
    //         Log::error('Error getting global AI state: ' . $e->getMessage());
    //         return response()->json([
    //             'success' => false,
    //             'error' => 'Failed to get global AI state: ' . $e->getMessage()
    //         ], 500);
    //     }
    // }


    public function getGlobalAIState()
    {
        try {
            // Get the global AI status from the 'general' table
            $general = General::with('updatedByUser')->first();

            if (!$general) {
                // If no record exists, create one with default value (false)
                General::setGlobalAIStatus(false, null);
                $general = General::first();
            }

            return response()->json([
                'success' => true,
                'is_ai_active' => $general->global_ai_enabled,
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting global AI state: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to get global AI state: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Global search - Search through conversation messages
     * Hybrid search Tier 2: Deep message search
     */
    public function globalSearch(Request $request)
    {
        try {
            $query = $request->input('q');
            $channelId = $request->input('channel_id');
            $page = $request->input('page', 1);
            $perPage = $request->input('per_page', 20); // Default 20 results per page

            // Validate query length
            if (!$query || strlen($query) < 3) {
                return response()->json([
                    'success' => false,
                    'message' => 'Search query must be at least 3 characters'
                ]);
            }

            $user = Auth::user();

            // CACHING: Create cache key based on user, query, channel, and page
            $cacheKey = sprintf(
                'search:%s:%s:%s:page%s',
                $user->id,
                $channelId ?? 'all',
                md5(strtolower($query)),
                $page
            );

            // Try to get from cache (5 minutes TTL)
            // $cachedResult = Cache::remember($cacheKey, 300, function () use ($query, $channelId, $user, $page, $perPage) {
            //     return $this->performSearch($query, $channelId, $user, $page, $perPage);
            // });

            $cachedResult = $this->performSearch($query, $channelId, $user, $page, $perPage);

            return response()->json($cachedResult);

        } catch (\Exception $e) {
            Log::error('Global search error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Search failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Perform the actual search (extracted for caching)
     */
    private function performSearch($query, $channelId, $user, $page, $perPage)
    {
        try {
            // Build base query for conversations
            $conversationsQuery = Conversation::query()
                ->with(['client', 'user', 'channel', 'tags', 'labels']);

            // Filter by channel if specified
            if ($channelId && $channelId != 0) {
                $conversationsQuery->where('channel_id', $channelId);
            }

            // Apply access restrictions based on user role
            if ($user->hasRole('agent')) {
                // Agents can ONLY search in conversations that are:
                // 1. Assigned to them specifically
                // 2. From channels their admin has access to
                // $conversationsQuery->where('user_id', $user->id);

                // If agent has an admin, filter by admin's accessible channels
                if ($user->admin_id) {
                    $conversationsQuery->whereHas('channel', function ($q) use ($user) {
                        $q->whereHas('users', function ($q2) use ($user) {
                            $q2->where('users.id', $user->admin_id);
                        });
                    });
                }
            } elseif ($user->hasRole('admin')) {
                // Admins can search in conversations from channels they have access to
                $conversationsQuery->whereHas('channel', function ($q) use ($user) {
                    $q->whereHas('users', function ($q2) use ($user) {
                        $q2->where('users.id', $user->id);
                    });
                });
            }

            // super_admin has access to everything (no restriction)

            // Search in multiple fields: message content, client name, email, phone
            $conversationsQuery->where(function ($q) use ($query) {
                // Search in message content
                $q->whereHas('messages', function ($messageQuery) use ($query) {
                    $messageQuery->where('content', 'LIKE', "%{$query}%")
                        ->whereNull('deleted_at');
                })
                    // Search in client/contact name
                    ->orWhereHas('client', function ($clientQuery) use ($query) {
                        $clientQuery->where('name', 'LIKE', "%{$query}%")
                            ->orWhere('email', 'LIKE', "%{$query}%")
                            ->orWhere('phone', 'LIKE', "%{$query}%");
                    });
            });

            // Get conversations with matching messages and pagination
            $conversationsPaginated = $conversationsQuery
                ->orderBy('last_activity_at', 'desc')
                ->paginate($perPage, ['*'], 'page', $page);

            $conversations = collect($conversationsPaginated->items());

            // Format results with matched messages
            $results = $conversations->map(function ($conversation) use ($query) {
                // Get matching messages for this conversation using LIKE
                $matchedMessages = $conversation->messages()
                    ->where('content', 'LIKE', "%{$query}%")
                    ->whereNull('deleted_at')
                    ->orderBy('created_at', 'desc')
                    ->limit(3)
                    ->get();


                return [
                    'conversation_id' => $conversation->id,
                    'relevance_score' => 0,
                    'matched_messages' => $matchedMessages->map(function ($msg) use ($query) {
                        return [
                            'id' => $msg->id,
                            'content' => $this->sanitizeUtf8($msg->content),
                            'snippet' => $this->getHighlightedSnippet($msg->content, $query),
                            'created_at' => $msg->created_at->toISOString(),
                            'sender_name' => $this->sanitizeUtf8($msg->sender_name ?? 'Unknown'),
                            'message_type' => $msg->message_type,
                            'msg_relevance' => 0
                        ];
                    })
                ];
            });


            return [
                'success' => true,
                'query' => $this->sanitizeUtf8($query),
                'results' => $results,
                'count' => $results->count(),
                'pagination' => [
                    'current_page' => $conversationsPaginated->currentPage(),
                    'per_page' => $conversationsPaginated->perPage(),
                    'total' => $conversationsPaginated->total(),
                    'last_page' => $conversationsPaginated->lastPage(),
                    'has_more' => $conversationsPaginated->hasMorePages()
                ]
            ];

        } catch (\Exception $e) {
            Log::error('Search error in performSearch: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get highlighted snippet around matched text
     *
     * @param string $content Full message content
     * @param string $query Search query
     * @param int $contextLength Characters to show before/after match
     * @return string Highlighted snippet with ellipsis
     */
    // private function getHighlightedSnippet($content, $query, $contextLength = 50)
    // {
    //     if (!$content || !$query) {
    //         return substr($content, 0, 100);
    //     }

    //     // Find position of match (case-insensitive)
    //     $pos = stripos($content, $query);

    //     if ($pos === false) {
    //         // No match found, return beginning of content
    //         return substr($content, 0, 100);
    //     }

    //     // Calculate start and end positions for snippet
    //     $start = max(0, $pos - $contextLength);
    //     $length = strlen($query) + ($contextLength * 2);

    //     // Extract snippet
    //     $snippet = substr($content, $start, $length);

    //     // Add ellipsis if needed
    //     if ($start > 0) {
    //         $snippet = '...' . $snippet;
    //     }
    //     if ($start + $length < strlen($content)) {
    //         $snippet .= '...';
    //     }

    //     // Highlight the match with <mark> tags
    //     $snippet = preg_replace(
    //         '/(' . preg_quote($query, '/') . ')/i',
    //         '<mark>$1</mark>',
    //         $snippet
    //     );

    //     return $snippet;
    // }

    private function getHighlightedSnippet($content, $query, $contextLength = 50)
    {
        // Sanitize content first
        $content = $this->sanitizeUtf8($content);

        if (!$content || !$query) {
            return mb_substr($content, 0, 100);
        }

        // Find position of match (case-insensitive)
        $pos = mb_stripos($content, $query);

        if ($pos === false) {
            // No match found, return beginning of content
            return mb_substr($content, 0, 100);
        }

        // Calculate start and end positions for snippet
        $start = max(0, $pos - $contextLength);
        $length = mb_strlen($query) + ($contextLength * 2);

        // Extract snippet using multibyte functions
        $snippet = mb_substr($content, $start, $length);

        // Add ellipsis if needed
        if ($start > 0) {
            $snippet = '...' . $snippet;
        }
        if ($start + $length < mb_strlen($content)) {
            $snippet .= '...';
        }

        // Highlight the match with <mark> tags
        $snippet = preg_replace(
            '/(' . preg_quote($query, '/') . ')/iu',
            '<mark>$1</mark>',
            $snippet
        );

        return $snippet;
    }

    /**
     * Archive a conversation
     */
    public function archive(Request $request, $conversationId)
    {
        try {
            $conversation = Conversation::where('id', $conversationId)->where('status', 'open')->first();
            if (!$conversation) {
                return response()->json([
                    'success' => false,
                    'message' => 'Conversation not found'
                ], 404);
            }
            $conversation->status = 'archived';
            $conversation->save();
            return response()->json([
                'success' => true,
                'message' => 'Conversation archived successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to archive conversation'
            ], 500);
        }
    }

    /**
     * Unarchive a conversation
     */
    public function unarchive(Request $request, $conversationId)
    {
        try {
            $conversation = Conversation::where('id', $conversationId)->where('status', 'archived')->first();
            if (!$conversation) {
                return response()->json([
                    'success' => false,
                    'message' => 'Conversation not found'
                ], 404);
            }
            $conversation->status = 'open';
            $conversation->save();
            return response()->json([
                'success' => true,
                'message' => 'Conversation unarchived successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to unarchive conversation'
            ], 500);
        }
    }

    /**
     * Get user's channel visibility preferences
     */
    public function getChannelPreferences()
    {
        try {
            $user = Auth::user();

            $preference = UserChannelPreference::where('user_id', $user->id)->first();

            // If no preference exists, return empty (meaning all channels visible by default)
            if (!$preference) {
                return response()->json([
                    'success' => true,
                    'visible_channel_ids' => null // null means all visible
                ]);
            }

            return response()->json([
                'success' => true,
                'visible_channel_ids' => $preference->visible_channel_ids
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching channel preferences: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch channel preferences'
            ], 500);
        }
    }

    /**
     * Save user's channel visibility preferences
     */
    public function saveChannelPreferences(Request $request)
    {
        try {
            $user = Auth::user();

            $request->validate([
                'visible_channel_ids' => 'required|array',
                'visible_channel_ids.*' => 'integer'
            ]);

            // Filter to only include valid channel IDs that exist in the database
            $validChannelIds = Channel::whereIn('id', $request->visible_channel_ids)
                ->pluck('id')
                ->toArray();

            // If no valid channels found, log a warning but don't fail
            if (empty($validChannelIds)) {
                Log::warning('No valid channel IDs found in preferences', [
                    'user_id' => $user->id,
                    'requested_ids' => $request->visible_channel_ids
                ]);

                // Default to all available channels
                $validChannelIds = Channel::pluck('id')->toArray();
            }

            UserChannelPreference::updateOrCreate(
                ['user_id' => $user->id],
                ['visible_channel_ids' => $validChannelIds]
            );

            return response()->json([
                'success' => true,
                'message' => 'Channel preferences saved successfully',
                'visible_channel_ids' => $validChannelIds
            ]);
        } catch (\Exception $e) {
            Log::error('Error saving channel preferences: ' . $e->getMessage(), [
                'user_id' => Auth::id(),
                'requested_ids' => $request->input('visible_channel_ids', [])
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to save channel preferences'
            ], 500);
        }
    }

    /**
     * Get companies with their channels (for filter dropdown)
     */
    public function getCompaniesWithChannels()
    {
        try {
            $user = Auth::user();

            // Get accessible channels based on user role
            if ($user->isSuperAdmin()) {
                $accessibleChannels = \App\Models\Channel::active()->get();
            } elseif ($user->isAdmin()) {
                $accessibleChannels = $user->accessibleChannels()->where('is_active', true)->get();
            } else {
                // For agents and custom roles: direct channels OVERRIDE department channels
                $directChannels = $user->accessibleChannels()->where('is_active', true)->get();

                if ($directChannels->isNotEmpty()) {
                    $accessibleChannels = $directChannels;
                } else {
                    $accessibleChannels = $user->departmentChannels()->where('is_active', true)->get();
                }
            }

            // Group channels by company
            $companies = \App\Models\Company::orderBy('company_name')->get()->map(function ($company) use ($accessibleChannels) {
                $companyChannels = $accessibleChannels->where('company_id', $company->id)->map(function ($channel) {
                    return [
                        'id' => $channel->id,
                        'name' => $channel->name,
                        'short_code' => $channel->short_code,
                        'type' => $channel->type,
                    ];
                })->values();

                return [
                    'id' => $company->id,
                    'name' => $company->company_name,
                    'channels' => $companyChannels
                ];
            })->filter(function ($company) {
                // Only include companies that have accessible channels
                return $company['channels']->count() > 0;
            })->values();

            // Add channels without company (company_id = null)
            $orphanChannels = $accessibleChannels->whereNull('company_id')->map(function ($channel) {
                return [
                    'id' => $channel->id,
                    'name' => $channel->name,
                    'short_code' => $channel->short_code,
                    'type' => $channel->type,
                ];
            })->values();

            return response()->json([
                'success' => true,
                'companies' => $companies,
                'orphan_channels' => $orphanChannels
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching companies with channels: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch companies'
            ], 500);
        }
    }

    /**
     * ==================================================================
     * MULTIPLE AGENT ASSIGNMENT METHODS
     * ==================================================================
     */

    /**
     * NEW: Assign owner to unassigned conversation
     */
    public function assignOwner(Request $request, $conversationId)
    {
        try {
            $request->validate([
                'agent_id' => 'required|exists:users,id'
            ]);

            $conversation = Conversation::findOrFail($conversationId);
            $user = Auth::user();
            $targetUserId = $request->agent_id;

            // Permission check via ConversationPermissionService (respects custom roles)
            $permissionService = app(\App\Services\ConversationPermissionService::class);
            if (!$permissionService->canAssignOwner($user, $conversation, $targetUserId)) {
                return response()->json([
                    'success' => false,
                    'error' => 'You do not have permission to assign an owner to this conversation'
                ], 403);
            }

            // Conversation must be unassigned
            if ($conversation->owner_id) {
                return response()->json([
                    'success' => false,
                    'error' => 'Conversation already has an owner. Use transfer ownership instead.'
                ], 400);
            }

            $targetAgent = User::findOrFail($targetUserId);

            // Use the ConversationAssignmentService for consistent assignment handling
            $assignmentService = app(\App\Services\ConversationAssignmentService::class);
            $result = $assignmentService->assignOwner($conversation, $targetAgent, $user);

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'error' => $result['message'] ?? 'Failed to assign owner'
                ], 500);
            }

            $conversation->load(['owner', 'assistants']);

            return response()->json([
                'success' => true,
                'message' => 'Owner assigned successfully',
                'conversation' => [
                    'id' => $conversation->id,
                    'owner_id' => $conversation->owner_id,
                    'owner' => $conversation->owner ? [
                        'id' => $conversation->owner->id,
                        'name' => $conversation->owner->name,
                        'email' => $conversation->owner->email,
                    ] : null,
                    'assistants' => $conversation->assistants->map(function ($assistant) {
                        return [
                            'id' => $assistant->id,
                            'name' => $assistant->name,
                            'email' => $assistant->email,
                        ];
                    }),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error assigning owner', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => 'Failed to assign owner: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * NEW: Add assistant to conversation
     */
    public function addAssistant(Request $request, $conversationId)
    {
        try {
            $request->validate([
                'agent_id' => 'required|exists:users,id'
            ]);

            $conversation = Conversation::findOrFail($conversationId);
            $user = Auth::user();
            $assistantId = $request->agent_id;

            // Permission check via ConversationPermissionService (respects custom roles)
            $permissionService = app(\App\Services\ConversationPermissionService::class);
            if (!$permissionService->canAddAssistant($user, $conversation)) {
                return response()->json([
                    'success' => false,
                    'error' => 'You do not have permission to add assistants to this conversation'
                ], 403);
            }

            // Conversation must have an owner
            if (!$conversation->owner_id) {
                return response()->json([
                    'success' => false,
                    'error' => 'Cannot add assistant to unassigned conversation'
                ], 400);
            }

            // Cannot add owner as assistant
            if ($conversation->owner_id == $assistantId) {
                return response()->json([
                    'success' => false,
                    'error' => 'Owner cannot be added as assistant'
                ], 400);
            }

            // Check if already assigned
            $existingAssignment = \DB::table('conversation_assignments')
                ->where('conversation_id', $conversationId)
                ->where('user_id', $assistantId)
                ->first();

            if ($existingAssignment) {
                return response()->json([
                    'success' => false,
                    'error' => 'User is already assigned to this conversation'
                ], 400);
            }

            $assistant = User::findOrFail($assistantId);

            // Create assistant assignment
            \DB::table('conversation_assignments')->insert([
                'conversation_id' => $conversationId,
                'user_id' => $assistantId,
                'role' => 'assistant',
                'assigned_by' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            event(new \App\Events\ConversationUpdated($conversation));

            $conversation->load(['owner', 'assistants']);

            return response()->json([
                'success' => true,
                'message' => 'Assistant added successfully',
                'conversation' => [
                    'id' => $conversation->id,
                    'owner_id' => $conversation->owner_id,
                    'owner' => $conversation->owner ? [
                        'id' => $conversation->owner->id,
                        'name' => $conversation->owner->name,
                        'email' => $conversation->owner->email,
                    ] : null,
                    'assistants' => $conversation->assistants->map(function ($assistant) {
                        return [
                            'id' => $assistant->id,
                            'name' => $assistant->name,
                            'email' => $assistant->email,
                        ];
                    }),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error adding assistant', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => 'Failed to add assistant: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * NEW: Get conversation assignments
     */
    public function getConversationAssignments($conversationId)
    {
        try {
            $conversation = Conversation::with(['owner', 'assistants'])->findOrFail($conversationId);

            return response()->json([
                'success' => true,
                'owner' => $conversation->owner ? [
                    'id' => $conversation->owner->id,
                    'name' => $conversation->owner->name,
                    'email' => $conversation->owner->email,
                ] : null,
                'assistants' => $conversation->assistants->map(function ($assistant) {
                    return [
                        'id' => $assistant->id,
                        'name' => $assistant->name,
                        'email' => $assistant->email,
                    ];
                }),
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting assignments', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'error' => 'Failed to get assignments'
            ], 500);
        }
    }

    /**
     * Transfer conversation ownership from one agent to another
     * NEW: Multiple agent assignment system
     */
    public function transferOwnership(Request $request, $conversationId)
    {
        try {
            $request->validate([
                'new_owner_id' => 'required|exists:users,id',
                'old_owner_action' => 'required|in:remove,keep_as_assistant'
            ]);

            $conversation = Conversation::findOrFail($conversationId);
            $user = Auth::user();
            $newOwnerId = $request->new_owner_id;
            $oldOwnerAction = $request->old_owner_action;

            // Permission check using service
            $permissionService = app(\App\Services\ConversationPermissionService::class);
            if (!$permissionService->canTransferOwnership($user, $conversation)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Only admins can transfer ownership'
                ], 403);
            }

            // Get new owner
            $newOwner = User::findOrFail($newOwnerId);

            // Use service to transfer ownership
            $assignmentService = app(\App\Services\ConversationAssignmentService::class);
            $result = $assignmentService->transferOwnership(
                $conversation,
                $newOwner,
                $user,
                $oldOwnerAction
            );

            return response()->json($result);

        } catch (\Exception $e) {
            Log::error('Error transferring ownership: ' . $e->getMessage(), [
                'conversation_id' => $conversationId,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add assistant to conversation
     * NEW: Multiple agent assignment system
     */
    public function assignAssistant(Request $request, $conversationId)
    {
        try {
            $request->validate([
                'agent_id' => 'required|exists:users,id'
            ]);

            $conversation = Conversation::findOrFail($conversationId);
            $user = Auth::user();
            $agentId = $request->agent_id;

            // Permission check
            $permissionService = app(\App\Services\ConversationPermissionService::class);
            if (!$permissionService->canAddAssistant($user, $conversation)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Only owner or admin can assign assistants'
                ], 403);
            }

            // Get assistant
            $assistant = User::findOrFail($agentId);

            // Validate assistant is an agent
            if (!$assistant->isAgent()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Can only assign agents as assistants'
                ], 422);
            }

            // Use service to add assistant
            $assignmentService = app(\App\Services\ConversationAssignmentService::class);
            $result = $assignmentService->addAssistant(
                $conversation,
                $assistant,
                $user
            );

            return response()->json($result);

        } catch (\Exception $e) {
            Log::error('Error adding assistant: ' . $e->getMessage(), [
                'conversation_id' => $conversationId,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove assistant from conversation
     * NEW: Multiple agent assignment system
     */
    public function removeAssistant(Request $request, $conversationId)
    {
        try {
            $request->validate([
                'agent_id' => 'required|exists:users,id'
            ]);

            $conversation = Conversation::findOrFail($conversationId);
            $user = Auth::user();
            $agentId = $request->agent_id;

            // Permission check
            $permissionService = app(\App\Services\ConversationPermissionService::class);
            if (!$permissionService->canRemoveAssistant($user, $conversation, $agentId)) {
                return response()->json([
                    'success' => false,
                    'error' => 'You do not have permission to remove this assistant'
                ], 403);
            }

            // Get assistant
            $assistant = User::findOrFail($agentId);

            // Use service to remove assistant
            $assignmentService = app(\App\Services\ConversationAssignmentService::class);
            $result = $assignmentService->removeAssistant(
                $conversation,
                $assistant,
                $user
            );

            return response()->json($result);

        } catch (\Exception $e) {
            Log::error('Error removing assistant: ' . $e->getMessage(), [
                'conversation_id' => $conversationId,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all assigned agents for a conversation
     * NEW: Multiple agent assignment system
     */
    public function getAssignments($conversationId)
    {
        try {
            $conversation = Conversation::with(['owner', 'assistants'])->findOrFail($conversationId);
            $user = Auth::user();

            // Permission check - must be able to view conversation
            $permissionService = app(\App\Services\ConversationPermissionService::class);
            if (!$permissionService->canView($user, $conversation)) {
                return response()->json([
                    'success' => false,
                    'error' => 'You do not have access to this conversation'
                ], 403);
            }

            // Build owner data
            $ownerData = null;
            if ($conversation->owner) {
                $ownerAssignment = $conversation->assignedAgents()
                    ->where('user_id', $conversation->owner_id)
                    ->first();

                $ownerData = [
                    'id' => $conversation->owner->id,
                    'name' => $conversation->owner->name,
                    'email' => $conversation->owner->email,
                    'assigned_at' => $ownerAssignment->pivot->assigned_at ?? null,
                    'assigned_by' => [
                        'id' => $ownerAssignment->pivot->assigned_by ?? null,
                        'name' => $ownerAssignment->pivot->assigned_by ? User::find($ownerAssignment->pivot->assigned_by)->name : null,
                    ]
                ];
            }

            // Build assistants data
            $assistantsData = $conversation->assistants->map(function ($assistant) {
                return [
                    'id' => $assistant->id,
                    'name' => $assistant->name,
                    'email' => $assistant->email,
                    'assigned_at' => $assistant->pivot->assigned_at,
                    'assigned_by' => [
                        'id' => $assistant->pivot->assigned_by,
                        'name' => $assistant->pivot->assigned_by ? User::find($assistant->pivot->assigned_by)->name : null,
                    ]
                ];
            });

            // Get user's role in this conversation
            $myRole = $conversation->getUserRole($user->id);

            // Determine permissions for current user
            $permissions = [
                'can_add_assistant' => $permissionService->canAddAssistant($user, $conversation),
                'can_remove_assistant' => $permissionService->canRemoveAssistant($user, $conversation, $user->id),
                'can_transfer_ownership' => $permissionService->canTransferOwnership($user, $conversation),
                'can_send_message' => $permissionService->canSendMessage($user, $conversation),
            ];

            return response()->json([
                'success' => true,
                'conversation_id' => $conversation->id,
                'owner' => $ownerData,
                'assistants' => $assistantsData,
                'total_assigned' => $conversation->assigned_agents_count,
                'my_role' => $myRole,
                'permissions' => $permissions
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching assignments: ' . $e->getMessage(), [
                'conversation_id' => $conversationId,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch assignments'
            ], 500);
        }
    }

    /**
     * Get list of agents that can be assigned to conversation
     * NEW: Multiple agent assignment system
     */
    public function getAssignableAgents($conversationId)
    {
        try {
            $conversation = Conversation::findOrFail($conversationId);
            $user = Auth::user();

            // Permission check
            $permissionService = app(\App\Services\ConversationPermissionService::class);
            $assignableAgents = $permissionService->getAssignableAgents($user, $conversation);

            // Get already assigned agent IDs
            $assignedIds = $conversation->getAssignedUserIds();

            // Filter out already assigned agents and add workload info
            $availableAgents = $assignableAgents->filter(function ($agent) use ($assignedIds) {
                return !in_array($agent->id, $assignedIds);
            })->map(function ($agent) {
                // Calculate current workload
                $ownedCount = $agent->ownedConversations()->count();
                $assistedCount = $agent->assistingConversations()->count();
                $weightedLoad = $ownedCount + ($assistedCount * 0.3); // Per requirement

                return [
                    'id' => $agent->id,
                    'name' => $agent->name,
                    'role' => $agent->getRoleNames()->first(),
                    'email' => $agent->email,
                    'is_online' => $agent->isActive(),
                    'current_workload' => [
                        'owned_conversations' => $ownedCount,
                        'assisted_conversations' => $assistedCount,
                        'weighted_load' => round($weightedLoad, 2)
                    ]
                ];
            })->values();

            return response()->json([
                'success' => true,
                'agents' => $availableAgents,
                'total' => $availableAgents->count()
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching assignable agents: ' . $e->getMessage(), [
                'conversation_id' => $conversationId,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch assignable agents'
            ], 500);
        }
    }

    /**
     * Get group participants for a conversation.
     * Returns all active (and optionally inactive) participants for a group chat.
     */
    public function getGroupParticipants($conversationId)
    {
        try {
            $conversation = Conversation::with(['channel'])->findOrFail($conversationId);

            if (!$conversation->is_group_chat) {
                return response()->json([
                    'success' => false,
                    'error' => 'This conversation is not a group chat'
                ], 400);
            }

            $includeInactive = request()->query('include_inactive', false);

            $query = $conversation->groupParticipants()
                ->where('participant_phone', 'not like', '%@g.us');
            if (!$includeInactive) {
                $query->where('is_active', true);
            }

            $participants = $query->orderByDesc('is_admin')
                ->orderBy('participant_name')
                ->orderBy('participant_phone')
                ->get()
                ->map(function ($participant) {
                    return [
                        'id' => $participant->id,
                        'phone' => $participant->participant_phone,
                        'name' => $this->sanitizeUtf8($participant->participant_name),
                        'participant_id' => $participant->participant_id,
                        'is_admin' => $participant->is_admin,
                        'is_internal' => $participant->is_internal,
                        'role' => $participant->role,
                        'status' => $participant->status,
                        'is_active' => $participant->is_active,
                        'joined_at' => $participant->joined_at?->toISOString(),
                        'left_at' => $participant->left_at?->toISOString(),
                    ];
                });

            $activeCount = $conversation->groupParticipants()
                ->where('is_active', true)
                ->where('status', 'active')
                ->where('participant_phone', 'not like', '%@g.us')
                ->count();
            $totalCount = $conversation->groupParticipants()
                ->where('participant_phone', 'not like', '%@g.us')
                ->count();

            return response()->json([
                'success' => true,
                'conversation_id' => $conversation->id,
                'group_name' => $this->sanitizeUtf8($conversation->group_name ?? $conversation->contact_display_name),
                'group_id' => $conversation->group_id,
                'active_count' => $activeCount,
                'total_count' => $totalCount,
                'participants' => $participants,
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Conversation not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error fetching group participants: ' . $e->getMessage(), [
                'conversation_id' => $conversationId,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch group participants'
            ], 500);
        }
    }

    /**
     * Lightweight endpoint: returns only org_is_member for a group conversation.
     * Used by the frontend polling loop while the "Cannot send messages" banner is visible.
     */
    public function getOrgMembership($conversationId)
    {
        try {
            $conversation = Conversation::with(['channel'])->findOrFail($conversationId);

            if (!$conversation->is_group_chat) {
                return response()->json(['success' => true, 'org_is_member' => true]);
            }

            $channelConfig = $conversation->channel?->configuration ?? [];
            $periskopeConfig = $channelConfig['periskope'] ?? [];
            $orgPhone = $periskopeConfig['phone']
                ?? $channelConfig['periskope_phone_number']
                ?? $channelConfig['periskope_number']
                ?? $channelConfig['periskope_identifier']
                ?? $channelConfig['periskope_account_id']
                ?? null;

            $orgIsMember = true; // default

            if ($orgPhone) {
                $cleanPhone = str_replace(['@c.us', '@s.whatsapp.net'], '', $orgPhone);
                $participant = \App\Models\GroupParticipant::where('conversation_id', $conversation->id)
                    ->where(function ($q) use ($orgPhone, $cleanPhone) {
                        $q->where('participant_phone', $orgPhone)
                            ->orWhere('participant_phone', $cleanPhone)
                            ->orWhere('participant_phone', $cleanPhone . '@c.us');
                    })
                    ->first();
                if ($participant) {
                    $orgIsMember = (bool) $participant->is_active;
                }
            } else {
                $internal = \App\Models\GroupParticipant::where('conversation_id', $conversation->id)
                    ->where('is_internal', true)->get();
                if ($internal->isNotEmpty()) {
                    $orgIsMember = $internal->where('is_active', true)->isNotEmpty();
                }
            }

            return response()->json(['success' => true, 'org_is_member' => $orgIsMember]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'org_is_member' => true], 500);
        }
    }

    /**
     * Add a participant to a group via Periskope API.
     */
    public function addGroupParticipant($conversationId)
    {
        try {
            $conversation = Conversation::with(['channel'])->findOrFail($conversationId);

            if (!$conversation->is_group_chat) {
                return response()->json([
                    'success' => false,
                    'error' => 'This conversation is not a group chat'
                ], 400);
            }

            $request = request();
            $participantPhone = $request->input('participant_phone');

            if (empty($participantPhone)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Participant phone number is required'
                ], 400);
            }

            // Initialize GroupManagementService
            $groupManagementService = app(GroupManagementService::class);

            $result = $groupManagementService->addParticipantToGroup($conversation, $participantPhone);

            return response()->json($result, $result['success'] ? 200 : 400);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Conversation not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error adding group participant: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Failed to add participant: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Validate a participant phone number and fetch name if available.
     */
    public function validateGroupParticipant($conversationId)
    {
        try {
            $conversation = Conversation::with(['channel'])->findOrFail($conversationId);
            $participantPhone = request()->input('participant_phone');

            if (empty($participantPhone)) {
                return response()->json(['success' => false, 'error' => 'Phone number is required'], 400);
            }

            $groupManagementService = app(GroupManagementService::class);

            // 1. Validate format
            if (!$groupManagementService->validatePhoneNumber($participantPhone)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Invalid phone number format. Please use international format (e.g., +1234567890).'
                ], 400);
            }

            // 2. Format phone number
            $formattedPhone = $groupManagementService->formatPhoneNumber($participantPhone);
            $cleanPhone = str_replace(['@c.us', '@s.whatsapp.net'], '', $formattedPhone);

            // 3. Try to fetch name from Periskope (optional)
            $name = $groupManagementService->fetchPeriskopeContactName($formattedPhone, $conversation->channel);

            // If name is not found, try to find in existing clients
            if (!$name) {
                $client = \App\Models\Client::where('phone', 'like', '%' . $cleanPhone)->first();
                if ($client) {
                    $name = $client->name ?: ($client->first_name . ' ' . $client->last_name);
                }
            }

            return response()->json([
                'success' => true,
                'name' => $name ?: null,
                'phone' => $cleanPhone
            ]);

        } catch (\Exception $e) {
            Log::error('Error validating group participant: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove a participant from a group via Periskope API.
     */
    // public function removeGroupParticipant($conversationId)
    // {
    //     try {
    //         $conversation = Conversation::with(['channel'])->findOrFail($conversationId);

    //         if (!$conversation->is_group_chat) {
    //             return response()->json([
    //                 'success' => false,
    //                 'error' => 'This conversation is not a group chat'
    //             ], 400);
    //         }

    //         $request = request();
    //         $participantPhone = $request->input('participant_phone');

    //         if (empty($participantPhone)) {
    //             return response()->json([
    //                 'success' => false,
    //                 'error' => 'Participant phone number is required'
    //             ], 400);
    //         }

    //         // Initialize GroupManagementService
    //         $groupManagementService = app(GroupManagementService::class);

    //         $result = $groupManagementService->removeParticipantFromGroup($conversation, $participantPhone);

    //         return response()->json($result, $result['success'] ? 200 : 400);
    //     } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
    //         return response()->json([
    //             'success' => false,
    //             'error' => 'Conversation not found'
    //         ], 404);
    //     } catch (\Exception $e) {
    //         Log::error('Error removing group participant: ' . $e->getMessage(), [
    //             'conversation_id' => $conversationId,
    //             'participant_phone' => request()->input('participant_phone'),
    //             'trace' => $e->getTraceAsString()
    //         ]);

    //         return response()->json([
    //             'success' => false,
    //             'error' => 'Failed to remove participant from group'
    //         ], 500);
    //     }
    // }

    public function removeGroupParticipant($conversationId)
    {
        try {
            $conversation = Conversation::with(['channel'])->findOrFail($conversationId);

            if (!$conversation->is_group_chat) {
                return response()->json([
                    'success' => false,
                    'error' => 'This conversation is not a group chat'
                ], 400);
            }

            $request = request();
            $participantPhone = $request->input('participant_phone');

            if (empty($participantPhone)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Participant phone number is required'
                ], 400);
            }

            // Initialize GroupManagementService
            $groupManagementService = app(GroupManagementService::class);

            $result = $groupManagementService->removeParticipantFromGroup($conversation, $participantPhone);

            return response()->json($result, $result['success'] ? 200 : 400);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Conversation not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error removing group participant: ' . $e->getMessage(), [
                'conversation_id' => $conversationId,
                'participant_phone' => request()->input('participant_phone'),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to remove participant from group'
            ], 500);
        }
    }

    /**
     * Promote a participant to admin via Periskope API.
     */
    public function promoteGroupAdmin($conversationId)
    {
        try {
            $conversation = Conversation::with(['channel'])->findOrFail($conversationId);

            if (!$conversation->is_group_chat) {
                return response()->json([
                    'success' => false,
                    'error' => 'This conversation is not a group chat'
                ], 400);
            }

            $request = request();
            $participantPhone = $request->input('participant_phone');

            if (empty($participantPhone)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Participant phone number is required'
                ], 400);
            }

            // Initialize GroupManagementService
            $groupManagementService = app(GroupManagementService::class);

            $result = $groupManagementService->promoteParticipantToAdmin($conversation, $participantPhone);

            return response()->json($result, $result['success'] ? 200 : 400);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Conversation not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error promoting group participant to admin: ' . $e->getMessage(), [
                'conversation_id' => $conversationId,
                'participant_phone' => request()->input('participant_phone'),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to promote participant to admin'
            ], 500);
        }
    }

    /**
     * Demote a participant from admin via Periskope API.
     */
    public function demoteGroupAdmin($conversationId)
    {
        try {
            $conversation = Conversation::with(['channel'])->findOrFail($conversationId);

            if (!$conversation->is_group_chat) {
                return response()->json([
                    'success' => false,
                    'error' => 'This conversation is not a group chat'
                ], 400);
            }

            $request = request();
            $participantPhone = $request->input('participant_phone');

            if (empty($participantPhone)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Participant phone number is required'
                ], 400);
            }

            // Initialize GroupManagementService
            $groupManagementService = app(GroupManagementService::class);

            $result = $groupManagementService->demoteParticipantFromAdmin($conversation, $participantPhone);

            return response()->json($result, $result['success'] ? 200 : 400);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Conversation not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error demoting group participant from admin: ' . $e->getMessage(), [
                'conversation_id' => $conversationId,
                'participant_phone' => request()->input('participant_phone'),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to demote participant from admin'
            ], 500);
        }
    }
}
