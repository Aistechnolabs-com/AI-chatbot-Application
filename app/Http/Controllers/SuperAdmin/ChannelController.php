<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\User;
use App\Models\Company;
use App\Models\Department;
use App\Models\ChatwootConfiguration;
use App\Traits\UsesChatwootConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Conversation;
use App\Services\TelegramService;

class ChannelController extends Controller
{
    use UsesChatwootConfiguration;

    // Middleware is applied in routes/web.php

    /**
     * Display a listing of channels.
     * NEW: Now includes department relationships
     */
    public function index()
    {
        // Get all channels from database only - no more cache dependency
        // Eager-load relations and conversation counts to avoid N+1 queries
        $channels = Channel::with(['creator', 'admins', 'departments', 'users'])
            ->withCount(['conversations', 'departments', 'users'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Convert channels to display format for consistency with existing view
        $chatwootInboxes = $channels->map(function ($channel) {
            return [
                'id' => $channel->id, // Use actual channel ID, not chatwoot_inbox_id
                'name' => $channel->name,
                'channel_type' => $channel->type,
                'description' => $channel->description,
                'conversation_count' => $channel->conversations_count,
                'chatwoot_inbox_id' => $channel->chatwoot_inbox_id,
                'departments_count' => $channel->departments_count,
                'users_count' => $channel->users_count,
                'is_local' => true,
            ];
        })->toArray();

        $departments = Department::active()->with('company:id,company_name')->get();

        return view('super-admin.channels.index', compact('chatwootInboxes', 'channels', 'departments'));
    }

    // Create and Store methods removed - channels are now synced from Chatwoot only

    /**
     * Display the specified channel.
     */
    public function show(Channel $channel)
    {
        $channel->load([
            'creator',
            'company',
            'admins',
            'conversations.client',
            'conversations.user',
            'conversations.messages'
        ]);

        return view('super-admin.channels.show', compact('channel'));
    }

    /**
     * Show the form for editing the specified channel.
     * NEW: Now includes department relationships
     */
    public function edit(Channel $channel)
    {
        $channel->load(['departments']);
        $companies = Company::orderBy('company_name')->get();
        $departments = Department::active()->with('company:id,company_name')->get();
        $periskopeAccounts = \App\Models\PeriskopeAccount::active()->orderBy('name')->get();
        return view('super-admin.channels.edit', compact('channel', 'companies', 'departments', 'periskopeAccounts'));
    }

    /**
     * Update the specified channel.
     * NEW: Now handles department assignments (many-to-many)
     */
    public function update(Request $request, Channel $channel)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:channels,name,' . $channel->id,
            'type' => 'required|string|in:whatsapp,whatsapp_direct,email,sms,telegram,facebook,website,WhatsApp - Peri',
            'description' => 'nullable|string|max:1000',
            'configuration' => 'nullable|array',
            'is_active' => 'boolean',
            'greeting_enabled' => 'boolean',
            'greeting_message' => 'nullable|string|max:2000',
            'company_id' => 'nullable|exists:companies,id',
            'department_id' => 'nullable|exists:departments,id',
            'primary_department_id' => 'nullable|exists:departments,id',
            'department_ids' => 'nullable|array',
            'department_ids.*' => 'integer|exists:departments,id',
            'short_code' => 'nullable|string|max:50',
            'periskope_account_id' => 'nullable|exists:periskope_accounts,id',
        ]);

        // Prepare configuration array
        $configuration = $request->configuration ?? [];

        // Handle greeting message settings
        $greetingEnabled = $request->boolean('greeting_enabled');
        $greetingMessage = $request->input('greeting_message');

        // Merge greeting settings into configuration
        $configuration['greeting_enabled'] = $greetingEnabled;
        $configuration['greeting_message'] = $greetingEnabled ? $greetingMessage : null;

        // Keep other existing configuration values
        $existingConfig = $channel->configuration ?? [];
        foreach ($existingConfig as $key => $value) {
            if (!in_array($key, ['greeting_enabled', 'greeting_message']) && !isset($configuration[$key])) {
                $configuration[$key] = $value;
            }
        }

        $channel->update([
            'name' => $request->name,
            'type' => $request->type,
            'description' => $request->description,
            'configuration' => $configuration,
            'is_active' => $request->boolean('is_active'),
            'company_id' => $request->company_id,
            'department_id' => $request->department_id,
            'primary_department_id' => $request->primary_department_id,
            'short_code' => $request->short_code,
            'periskope_account_id' => $request->periskope_account_id,
        ]);

        // Sync department assignments (NEW: many-to-many)
        if ($request->has('department_ids')) {
            $channel->syncDepartments($request->department_ids ?? [], Auth::id());
            Log::info('Channel departments synced', [
                'channel_id' => $channel->id,
                'department_ids' => $request->department_ids ?? [],
            ]);
        }

        return redirect()->route('super-admin.channels.index')
            ->with('success', 'Channel updated successfully.');
    }

    /**
     * Remove the specified channel.
     */
    public function destroy(Channel $channel)
    {
        // Check if channel has conversations
        if ($channel->conversations()->count() > 0) {
            return redirect()->route('super-admin.channels.index')
                ->with('error', 'Cannot delete channel with existing conversations.');
        }

        $channel->delete();

        return redirect()->route('super-admin.channels.index')
            ->with('success', 'Channel deleted successfully.');
    }

    /**
     * Show channel access management for Chatwoot channels.
     * NEW: Now shows department-based access management
     */
    public function manageAccess(Channel $channel)
    {
        // Verify the channel belongs to the current super admin
        $user = Auth::user();
        if (!$user->hasRole('super_admin')) {
            return redirect()->route('super-admin.channels.index')
                ->with('error', 'You do not have permission to manage this channel.');
        }

        // Load Chatwoot channel info from cache to get additional details
        $cacheKey = 'chatwoot_inboxes_' . $user->id;
        $chatwootInboxes = Cache::get($cacheKey, []);

        // Try to find matching Chatwoot channel info
        $chatwootChannel = null;
        if ($channel->chatwoot_inbox_id) {
            $chatwootChannel = collect($chatwootInboxes)->firstWhere('id', $channel->chatwoot_inbox_id);
        }

        // If not found in cache, create basic channel info from local data
        if (!$chatwootChannel) {
            $chatwootChannel = [
                'id' => $channel->chatwoot_inbox_id ?? $channel->id,
                'name' => $channel->name,
                'channel_type' => $channel->type,
                'description' => $channel->description,
                'conversation_count' => $channel->conversations()->count(),
                'is_local' => true,
            ];
        }

        $channel->load(['departments.company', 'departments.users', 'users.roles']);

        // Get all departments with company and user count
        $availableDepartments = Department::active()
            ->with(['company:id,company_name', 'users'])
            ->withCount('users')
            ->get();

        // Get all users with explicit access to this channel
        $usersWithAccess = $channel->users()
            ->with('roles')
            ->get();

        return view('super-admin.channels.manage-access', compact(
            'channel',
            'availableDepartments',
            'usersWithAccess',
            'chatwootChannel'
        ));
    }

    /**
     * Grant access to departments for a channel.
     * NEW: Department-based channel access system
     */
    public function grantAccess(Request $request, Channel $channel)
    {
        $request->validate([
            'department_ids' => 'nullable|array',
            'department_ids.*' => 'exists:departments,id',
            'admin_ids' => 'nullable|array',
            'admin_ids.*' => 'exists:users,id',
        ]);

        // Handle department access (NEW)
        if ($request->has('department_ids') && !empty($request->department_ids)) {
            foreach ($request->department_ids as $departmentId) {
                $channel->grantAccessToDepartment($departmentId, Auth::id());
            }
            Log::info('Department access granted to channel', [
                'channel_id' => $channel->id,
                'department_ids' => $request->department_ids,
            ]);
        }

        // Handle direct user access (for explicit admin/user access)
        if ($request->has('admin_ids') && !empty($request->admin_ids)) {
            foreach ($request->admin_ids as $userId) {
                $user = User::find($userId);
                if ($user && ($user->hasRole('admin') || $user->hasRole('agent'))) {
                    $channel->grantAccessToUser($userId, Auth::id());
                }
            }
            Log::info('User access granted to channel', [
                'channel_id' => $channel->id,
                'user_ids' => $request->admin_ids,
            ]);
        }

        return redirect()->route('super-admin.channels.manage-access', $channel)
            ->with('success', 'Access granted successfully.');
    }

    /**
     * Revoke access from a department or user for a channel.
     * NEW: Department-based channel access system
     * 
     * IMPORTANT: Blocks revocation if users from the department have OPEN conversations
     * on this channel (as owner or assistant). Archived conversations don't block.
     */
    public function revokeAccess(Request $request, Channel $channel)
    {
        $request->validate([
            'department_id' => 'nullable|exists:departments,id',
            'admin_id' => 'nullable|exists:users,id',
            'force' => 'nullable|boolean', // For future use if we want to allow force revoke
        ]);

        // Handle department access revocation
        if ($request->has('department_id') && $request->department_id) {
            $departmentId = $request->department_id;
            $department = Department::find($departmentId);

            // Check for affected users with OPEN conversations
            $affectedUsers = $this->getAffectedUsersForRevocation($channel->id, $departmentId);

            if ($affectedUsers->isNotEmpty()) {
                // Block revocation - users have open conversations
                Log::warning('Channel access revocation blocked - users have open conversations', [
                    'channel_id' => $channel->id,
                    'department_id' => $departmentId,
                    'affected_users_count' => $affectedUsers->count(),
                ]);

                return redirect()->route('super-admin.channels.manage-access', $channel)
                    ->with('revoke_blocked', true)
                    ->with('affected_users', $affectedUsers)
                    ->with('affected_department', $department)
                    ->with('error', 'Cannot revoke access: ' . $affectedUsers->count() . ' user(s) from "' . $department->department_name . '" have active (open) conversations on this channel. Please transfer or close these conversations first.');
            }

            // No affected users - proceed with revocation
            $channel->revokeAccessFromDepartment($departmentId);
            Log::info('Department access revoked from channel', [
                'channel_id' => $channel->id,
                'department_id' => $departmentId,
            ]);
            return redirect()->route('super-admin.channels.manage-access', $channel)
                ->with('success', 'Department access revoked successfully.');
        }

        // Handle user access revocation
        if ($request->has('admin_id') && $request->admin_id) {
            $channel->revokeAccessFromUser($request->admin_id);
            Log::info('User access revoked from channel', [
                'channel_id' => $channel->id,
                'user_id' => $request->admin_id,
            ]);
            return redirect()->route('super-admin.channels.manage-access', $channel)
                ->with('success', 'User access revoked successfully.');
        }

        return redirect()->route('super-admin.channels.manage-access', $channel)
            ->with('error', 'No access to revoke specified.');
    }

    /**
     * Get users from a department who have OPEN conversations on a channel
     * Returns users who are either owner or assistant of open conversations
     * 
     * @param int $channelId
     * @param int $departmentId
     * @return \Illuminate\Support\Collection
     */
    private function getAffectedUsersForRevocation(int $channelId, int $departmentId): \Illuminate\Support\Collection
    {
        // Get all users from the department
        $departmentUserIds = DB::table('user_departments')
            ->where('department_id', $departmentId)
            ->pluck('user_id')
            ->toArray();

        if (empty($departmentUserIds)) {
            return collect();
        }

        // Get users who are OWNER of OPEN conversations on this channel
        $ownerUserIds = Conversation::where('channel_id', $channelId)
            ->whereIn('owner_id', $departmentUserIds)
            ->where('status', '!=', 'archived') // Only open conversations
            ->distinct()
            ->pluck('owner_id')
            ->toArray();

        // Get users who are ASSISTANT of OPEN conversations on this channel
        $assistantUserIds = DB::table('conversation_assignments')
            ->join('conversations', 'conversation_assignments.conversation_id', '=', 'conversations.id')
            ->where('conversations.channel_id', $channelId)
            ->where('conversations.status', '!=', 'archived') // Only open conversations
            ->whereIn('conversation_assignments.user_id', $departmentUserIds)
            ->where('conversation_assignments.role', 'assistant')
            ->distinct()
            ->pluck('conversation_assignments.user_id')
            ->toArray();

        // Combine and get unique user IDs
        $affectedUserIds = array_unique(array_merge($ownerUserIds, $assistantUserIds));

        if (empty($affectedUserIds)) {
            return collect();
        }

        // Get user details with conversation counts
        $users = User::whereIn('id', $affectedUserIds)->get();

        // Add conversation counts for each user
        return $users->map(function ($user) use ($channelId) {
            // Count owned conversations
            $ownedCount = Conversation::where('channel_id', $channelId)
                ->where('owner_id', $user->id)
                ->where('status', '!=', 'archived')
                ->count();

            // Count assisting conversations
            $assistingCount = DB::table('conversation_assignments')
                ->join('conversations', 'conversation_assignments.conversation_id', '=', 'conversations.id')
                ->where('conversations.channel_id', $channelId)
                ->where('conversations.status', '!=', 'archived')
                ->where('conversation_assignments.user_id', $user->id)
                ->where('conversation_assignments.role', 'assistant')
                ->count();

            $user->owned_conversations_count = $ownedCount;
            $user->assisting_conversations_count = $assistingCount;
            $user->total_conversations_count = $ownedCount + $assistingCount;

            return $user;
        });
    }

    /**
     * Fetch real Chatwoot inboxes
     */
    private function fetchChatwootInboxes()
    {
        try {
            // Check if we have valid Chatwoot configuration
            if (!$this->hasChatwootConfig()) {
                Log::error('No valid Chatwoot configuration found');
                return [];
            }

            // Get email and password from Chatwoot configuration
            $chatwootEmail = $this->getChatwootEmail();
            $chatwootPassword = $this->getChatwootPassword();

            if (!$chatwootEmail || !$chatwootPassword) {
                Log::error('Chatwoot email or password not configured');
                return [];
            }

            // Check if we have a stored authentication for this email
            $userAuth = \App\Models\ChatwootAuth::where('chatwoot_email', $chatwootEmail)->first();

            Log::info('Using Chatwoot configuration for inbox fetch', [
                'config_email' => $chatwootEmail,
                'has_stored_auth' => $userAuth !== null,
                'auth_valid' => $userAuth ? $userAuth->isValid() : false
            ]);

            if ($userAuth && $userAuth->isValid()) {
                // Use stored authentication tokens
                $url = $this->buildChatwootApiUrl('inboxes');
                if (!$url) {
                    Log::error('Failed to build inboxes API URL');
                    return [];
                }

                $inboxesResponse = \Illuminate\Support\Facades\Http::withHeaders([
                    'Authorization' => $userAuth->authorization,
                    'api_access_token' => $userAuth->access_token,
                    'Content-Type' => 'application/json',
                ])->get($url);

                Log::info('Using stored authentication for Chatwoot configuration user', [
                    'email' => $chatwootEmail
                ]);
            } else {
                // Authenticate using configuration credentials
                Log::info('Authenticating with Chatwoot using configuration credentials', [
                    'email' => $chatwootEmail,
                    'host' => $this->getChatwootHost()
                ]);

                $response = \Illuminate\Support\Facades\Http::post($this->getChatwootHost() . '/auth/sign_in', [
                    'email' => $chatwootEmail,
                    'password' => $chatwootPassword,
                ]);

                if (!$response->successful()) {
                    Log::error('Failed to authenticate with Chatwoot for inbox fetch', [
                        'status' => $response->status(),
                        'response' => $response->body(),
                        'email' => $chatwootEmail,
                        'host' => $this->getChatwootHost()
                    ]);
                    return [];
                }

                $data = $response->json();
                $token = $data['data']['access_token'] ?? null;

                if (!$token) {
                    Log::error('No access token received from Chatwoot');
                    return [];
                }

                // Fetch inboxes using our trait method
                $url = $this->buildChatwootApiUrl('inboxes');
                if (!$url) {
                    Log::error('Failed to build inboxes API URL');
                    return [];
                }

                $headers = $this->getChatwootAuthHeaders($token);
                if (!$headers) {
                    Log::error('Failed to get auth headers');
                    return [];
                }

                $inboxesResponse = \Illuminate\Support\Facades\Http::withHeaders($headers)->get($url);
            }

            if ($inboxesResponse->successful()) {
                $inboxes = $inboxesResponse->json('payload', []);

                // Add conversation counts for each inbox
                foreach ($inboxes as &$inbox) {
                    $conversationCount = \App\Models\Conversation::where('inbox_id', $inbox['id'])->count();
                    $inbox['conversation_count'] = $conversationCount;
                }

                Log::info('Successfully fetched inboxes from Chatwoot', ['count' => count($inboxes)]);
                return $inboxes;
            } else {
                Log::error('Failed to fetch inboxes from Chatwoot API', [
                    'status' => $inboxesResponse->status(),
                    'response' => $inboxesResponse->body()
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Error fetching Chatwoot inboxes: ' . $e->getMessage());
        }

        return [];
    }

    /**
     * Sync channels from Chatwoot
     */
    public function sync()
    {
        try {
            $user = Auth::user();

            // Step 1: Fetch and sync channels/inboxes
            $channelResult = $this->syncChannelsFromChatwoot();

            // Step 2: Sync conversations using existing functionality
            $conversationController = new \App\Http\Controllers\ConversationController();
            $request = new \Illuminate\Http\Request();
            $response = $conversationController->sync($request);
            $conversationData = $response->getData(true);

            if (isset($conversationData['error'])) {
                return redirect()->route('super-admin.channels.index')
                    ->with('error', 'Conversation sync failed: ' . $conversationData['error']);
            }

            // Combine results
            $totalImported = $channelResult['imported'] + ($conversationData['imported'] ?? 0);
            $totalUpdated = $channelResult['updated'] + ($conversationData['updated'] ?? 0);

            return redirect()->route('super-admin.channels.index')
                ->with('success', 'Sync completed successfully! ' .
                    'Channels: ' . $channelResult['imported'] . ' imported, ' . $channelResult['updated'] . ' updated. ' .
                    'Conversations: ' . ($conversationData['imported'] ?? 0) . ' imported, ' . ($conversationData['updated'] ?? 0) . ' updated.');

        } catch (\Exception $e) {
            return redirect()->route('super-admin.channels.index')
                ->with('error', 'Sync failed: ' . $e->getMessage());
        }
    }

    /**
     * Sync channels from Chatwoot API
     */
    private function syncChannelsFromChatwoot(): array
    {
        $imported = 0;
        $updated = 0;

        try {
            // Fetch inboxes from Chatwoot
            $inboxes = $this->fetchChatwootInboxes();

            if (empty($inboxes)) {
                Log::warning('No inboxes fetched from Chatwoot');
                return ['imported' => 0, 'updated' => 0];
            }

            $user = Auth::user();

            foreach ($inboxes as $inbox) {
                try {
                    // Create or update local channel record
                    $channel = Channel::updateOrCreate(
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
                    Log::error('Error syncing channel: ' . $e->getMessage(), [
                        'inbox_id' => $inbox['id'] ?? 'unknown',
                        'inbox_name' => $inbox['name'] ?? 'unknown'
                    ]);
                    continue;
                }
            }

            // Cache the inboxes for future use
            $cacheKey = 'chatwoot_inboxes_' . $user->id;
            Cache::put($cacheKey, $inboxes, now()->addHours(1));

        } catch (\Exception $e) {
            Log::error('Error in syncChannelsFromChatwoot: ' . $e->getMessage());
            throw $e;
        }

        return ['imported' => $imported, 'updated' => $updated];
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

    // ─────────────────────────────────────────────────────────────
    // Telegram Channel Management
    // ─────────────────────────────────────────────────────────────

    /**
     * Show the form for creating a new Telegram channel.
     */
    public function createTelegram()
    {
        $companies = \App\Models\Company::orderBy('company_name')->get();
        $departments = \App\Models\Department::with('company')->orderBy('department_name')->get();

        return view('super-admin.channels.create-telegram', compact('companies', 'departments'));
    }

    /**
     * Store a newly created Telegram channel.
     *
     * Validates the bot token via Telegram API, stores configuration,
     * and optionally registers the webhook.
     */
    public function storeTelegram(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'bot_token' => 'required|string',
            'company_id' => 'nullable|exists:companies,id',
            'department_id' => 'nullable|exists:departments,id',
            'description' => 'nullable|string',
        ]);

        if (!empty($validated['company_id']) && !empty($validated['department_id'])) {
            $departmentBelongsToCompany = Department::where('id', $validated['department_id'])
                ->where('company_id', $validated['company_id'])
                ->exists();

            if (!$departmentBelongsToCompany) {
                return redirect()->back()
                    ->withInput()
                    ->withErrors([
                        'department_id' => 'Selected department does not belong to the selected company.',
                    ]);
            }
        }

        $telegramService = app(TelegramService::class);

        // 1. Validate the bot token
        $botInfo = $telegramService->validateToken($request->bot_token);
        if (!$botInfo) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Invalid Telegram Bot Token. Please verify and try again.');
        }

        // 2. Generate a webhook secret
        $webhookSecret = bin2hex(random_bytes(32));

        // 3. Create the channel
        $channel = Channel::create([
            'name' => $request->name,
            'type' => 'telegram',
            'description' => $request->description,
            'is_active' => true,
            'company_id' => $request->company_id,
            'department_id' => $request->department_id,
            'created_by' => auth()->id(),
            'configuration' => [
                'bot_token' => $request->bot_token,
                'bot_id' => (string) $botInfo['id'],
                'bot_username' => $botInfo['username'] ?? null,
                'bot_first_name' => $botInfo['first_name'] ?? null,
                'webhook_secret' => $webhookSecret,
            ],
        ]);

        // 4. Register webhook with Telegram
        $webhookUrl = url("/api/webhooks/telegram/{$channel->id}");
        $webhookSet = $telegramService->setWebhook($channel, $webhookUrl);

        if ($webhookSet) {
            Log::info('Telegram channel created with webhook', [
                'channel_id' => $channel->id,
                'bot_username' => $botInfo['username'] ?? 'unknown',
                'webhook_url' => $webhookUrl,
            ]);
        } else {
            Log::warning('Telegram channel created but webhook setup failed', [
                'channel_id' => $channel->id,
            ]);
        }

        $successMessage = "Telegram channel '{$channel->name}' created successfully.";
        if ($webhookSet) {
            $successMessage .= " Webhook registered for @" . ($botInfo['username'] ?? 'bot') . ".";
        } else {
            $successMessage .= " Warning: Webhook registration failed. You may need to set it up manually.";
        }

        return redirect()->route('super-admin.channels.show', $channel)
            ->with('success', $successMessage);
    }
}
