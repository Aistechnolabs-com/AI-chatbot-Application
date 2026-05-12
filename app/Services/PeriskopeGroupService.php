<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\Conversation;
use App\Models\GroupMembershipAudit;
use App\Models\GroupParticipant;
use App\Models\PeriskopeWebhookPayload;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Centralized service for Periskope WhatsApp group synchronization.
 *
 * Handles:
 * - Fetching group lists and metadata from Periskope API
 * - Syncing group names and participants to the CRM database
 * - Reconciling participants (add missing, remove stale, update names/roles)
 * - Backfilling from stored webhook payloads
 * - Comprehensive logging
 */
class PeriskopeGroupService
{
    protected PeriskopeService $periskopeService;

    public function __construct(PeriskopeService $periskopeService)
    {
        $this->periskopeService = $periskopeService;
    }
    /**
     * Fetch all groups from the Periskope API for a given channel.
     *
     * @return array{groups: array, success: bool, error: ?string}
     */
    public function fetchAllGroups(Channel $channel): array
    {
        $account = $this->periskopeService->getAccountForChannel($channel);
        if (!$account) {
            return ['groups' => [], 'success' => false, 'error' => 'Periskope account not found for channel'];
        }
        $apiToken = $account['api_key'];

        $headers = $this->getPeriskopeHeaders($channel);
        $baseUrl = $this->getPeriskopeApiBaseUrl($channel);

        // Try multiple endpoint patterns for listing all groups
        $listEndpoints = [
            $baseUrl . '/getGroups',
            $baseUrl . '/v1/getGroups',
            $baseUrl . '/groups',
            $baseUrl . '/v1/groups',
            $baseUrl . '/chats?type=group',
            $baseUrl . '/v1/chats?type=group',
            $baseUrl . '/getChats?type=group',
            $baseUrl . '/v1/getChats?type=group',
            'https://api.periskope.app/v1/getGroups',
            'https://api.periskope.app/v1/groups',
            'https://api.periskope.app/v1/chats?type=group',
            'https://api.periskope.app/getGroups',
        ];

        // Deduplicate endpoints
        $listEndpoints = array_unique($listEndpoints);

        foreach ($listEndpoints as $endpoint) {
            try {
                $response = Http::withHeaders($headers)
                    ->acceptJson()
                    ->timeout(30)
                    ->get($endpoint);

                if ($response->successful()) {
                    $data = $response->json();
                    $groups = $data['groups'] ?? $data['chats'] ?? $data['data'] ?? $data ?? [];

                    // Ensure we have an array of groups
                    if (!is_array($groups)) {
                        continue;
                    }

                    // Filter for actual group entries (those with @g.us IDs)
                    if (!empty($groups) && isset(reset($groups)['id'])) {
                        $groups = array_filter($groups, function ($g) {
                            $id = $g['id'] ?? $g['chat_id'] ?? $g['group_id'] ?? '';
                            return str_contains($id, '@g.us');
                        });
                    }

                    Log::info('PeriskopeGroupService: Successfully fetched group list', [
                        'endpoint' => $endpoint,
                        'group_count' => count($groups),
                    ]);

                    return ['groups' => array_values($groups), 'success' => true, 'error' => null];
                }
            } catch (\Exception $e) {
                Log::debug('PeriskopeGroupService: GET list endpoint failed', [
                    'endpoint' => $endpoint,
                    'error' => $e->getMessage(),
                ]);
                continue;
            }
        }

        // Try POST endpoints as fallback
        $postEndpoints = [
            $baseUrl . '/getGroups',
            $baseUrl . '/v1/getGroups',
            'https://api.periskope.app/v1/getGroups',
            'https://api.periskope.app/v1/groups/list',
        ];

        foreach (array_unique($postEndpoints) as $endpoint) {
            try {
                $response = Http::withHeaders($headers)
                    ->acceptJson()
                    ->timeout(30)
                    ->post($endpoint, ['type' => 'group']);

                if ($response->successful()) {
                    $data = $response->json();
                    $groups = $data['groups'] ?? $data['chats'] ?? $data['data'] ?? $data ?? [];

                    if (is_array($groups) && !empty($groups)) {
                        Log::info('PeriskopeGroupService: Successfully fetched group list via POST', [
                            'endpoint' => $endpoint,
                            'group_count' => count($groups),
                        ]);
                        return ['groups' => array_values($groups), 'success' => true, 'error' => null];
                    }
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        Log::warning('PeriskopeGroupService: All group list endpoints failed');
        return ['groups' => [], 'success' => false, 'error' => 'All Periskope group list API endpoints failed'];
    }

    /**
     * Fetch metadata for a single group from the Periskope API.
     *
     * @return array{data: ?array, success: bool, error: ?string}
     */
    public function fetchGroupMetadata(string $groupId, Channel $channel): array
    {
        $account = $this->periskopeService->getAccountForChannel($channel);
        if (!$account) {
            return ['data' => null, 'success' => false, 'error' => 'Periskope account not found for channel'];
        }
        $apiToken = $account['api_key'];

        $headers = $this->getPeriskopeHeaders($channel);
        $baseUrl = $this->getPeriskopeApiBaseUrl($channel);

        $groupIdEncoded = urlencode($groupId);
        $groupIdClean = str_replace(['@g.us', '@c.us'], '', $groupId);

        // Try GET endpoints with both base URL and api.periskope.app
        // Optimization: Prioritize the most likely successful endpoint pattern first
        $getEndpoints = [
            // Standard Periskope API endpoints (most likely to succeed)
            'https://api.periskope.app/v1/chats/' . $groupIdEncoded,
            'https://api.periskope.app/v1/chats/' . $groupIdClean,
            'https://api.periskope.app/v1/chat/' . $groupIdEncoded,
            'https://api.periskope.app/v1/getGroupInfo?chatId=' . $groupIdEncoded,
            
            // From base URL derived from send URL
            $baseUrl . '/v1/chats/' . $groupIdEncoded,
            $baseUrl . '/v1/getGroupInfo?chatId=' . $groupIdEncoded,
            $baseUrl . '/getGroupInfo?chatId=' . $groupIdEncoded,
            $baseUrl . '/groups/' . $groupIdEncoded,
            $baseUrl . '/v1/groups/' . $groupIdEncoded,
            $baseUrl . '/groups/' . $groupIdClean,
            $baseUrl . '/v1/groups/' . $groupIdClean,
            $baseUrl . '/chats/' . $groupIdEncoded,
            $baseUrl . '/chat/' . $groupIdEncoded,
            
            // Other patterns
            'https://api.periskope.app/v1/groups/' . $groupIdEncoded,
            'https://api.periskope.app/v1/groups/' . $groupIdClean,
            'https://api.periskope.app/v1/group/' . $groupIdEncoded,
            'https://api.periskope.app/v1/group/' . $groupIdClean,
            'https://api.periskope.app/v1/conversations/' . $groupIdEncoded,
        ];

        // If we have a cached successful endpoint pattern for this channel, try it first
        $cachedPattern = Cache::get("periskope_endpoint_pattern:{$channel->id}");
        if ($cachedPattern) {
            $patternUrl = str_replace(['{groupId}', '{groupIdClean}'], [$groupIdEncoded, $groupIdClean], $cachedPattern);
            array_unshift($getEndpoints, $patternUrl);
        }

        // Deduplicate
        $getEndpoints = array_unique($getEndpoints);

        foreach ($getEndpoints as $endpoint) {
            try {
                $response = Http::withHeaders($headers)
                    ->acceptJson()
                    ->timeout(15)
                    ->get($endpoint);

                if ($response->successful()) {
                    $data = $response->json();
                    if (!empty($data) && is_array($data)) {
                        Log::info('PeriskopeGroupService: Fetched group metadata via GET', [
                            'endpoint' => $endpoint,
                            'group_id' => $groupId,
                            'response_keys' => array_keys($data),
                        ]);

                        // Cache the successful endpoint pattern for this channel
                        $pattern = str_replace([$groupIdEncoded, $groupIdClean], ['{groupId}', '{groupIdClean}'], $endpoint);
                        Cache::put("periskope_endpoint_pattern:{$channel->id}", $pattern, now()->addDays(7));

                        return ['data' => $data, 'success' => true, 'error' => null];
                    }
                }
            } catch (\Exception $e) {
                Log::debug('PeriskopeGroupService: GET metadata endpoint failed', [
                    'endpoint' => $endpoint,
                    'error' => $e->getMessage(),
                ]);
                continue;
            }
        }

        // Try POST endpoints as fallback
        $postEndpoints = [
            $baseUrl . '/getGroupInfo',
            $baseUrl . '/v1/getGroupInfo',
            $baseUrl . '/groups/info',
            $baseUrl . '/v1/groups/info',
            'https://api.periskope.app/v1/getGroupInfo',
            'https://api.periskope.app/v1/groups/info',
            'https://api.periskope.app/v1/chat/info',
        ];

        foreach (array_unique($postEndpoints) as $endpoint) {
            try {
                $response = Http::withHeaders($headers)
                    ->acceptJson()
                    ->timeout(15)
                    ->post($endpoint, [
                        'chatId' => $groupId,
                        'chat_id' => $groupId,
                        'group_id' => $groupId,
                        'id' => $groupId,
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    if (!empty($data) && is_array($data)) {
                        Log::info('PeriskopeGroupService: Fetched group metadata via POST', [
                            'endpoint' => $endpoint,
                            'group_id' => $groupId,
                        ]);
                        return ['data' => $data, 'success' => true, 'error' => null];
                    }
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        Log::debug('PeriskopeGroupService: All metadata endpoints failed for group', [
            'group_id' => $groupId,
        ]);

        return ['data' => null, 'success' => false, 'error' => 'All Periskope group metadata API endpoints failed'];
    }

    /**
     * Sync group metadata (name + participants) from API response data.
     *
     * @return array{name_updated: bool, members_synced: int, members_added: int, members_removed: int}
     */
    public function syncGroupMetadata(Conversation $conversation, array $groupData, ?string $orgPhone = null): array
    {
        $stats = [
            'name_updated' => false,
            'members_synced' => 0,
            'members_added' => 0,
            'members_removed' => 0,
        ];

        // Extract and update group name
        $groupName = $this->extractGroupName($groupData);
        if ($groupName) {
            $oldName = $conversation->group_name;
            if ($oldName !== $groupName) {
                $conversation->update([
                    'group_name' => $groupName,
                    'contact_display_name' => $groupName,
                ]);
                $stats['name_updated'] = true;

                Log::info('PeriskopeGroupService: Updated group name', [
                    'conversation_id' => $conversation->id,
                    'old_name' => $oldName,
                    'new_name' => $groupName,
                ]);
            }
        }

        // Extract and sync members
        $members = $this->extractMembers($groupData);
        $orgPhone = $orgPhone
            ?? $groupData['org_phone']
            ?? $groupData['data']['org_phone'] ?? null
            ?? null;

        if (!empty($members) && is_array($members)) {
            $reconcileResult = $this->reconcileParticipants($conversation, $members, $orgPhone);
            $stats['members_synced'] = $reconcileResult['synced'];
            $stats['members_added'] = $reconcileResult['added'];
            $stats['members_removed'] = $reconcileResult['removed'];
        }

        return $stats;
    }

    /**
     * Sync participants from an array into the database (upsert mode, no removals).
     * Handles both indexed and associative array formats from Periskope.
     *
     * @return int Number of participants synced
     */
    public function syncParticipantsFromArray(Conversation $conversation, array $members, ?string $orgPhone = null): int
    {
        if (empty($members)) {
            return 0;
        }

        $count = 0;

        foreach ($members as $memberId => $memberData) {
            $parsed = $this->parseMemberData($memberId, $memberData, $orgPhone);
            if (!$parsed || !$parsed['phone']) {
                continue;
            }

            GroupParticipant::updateOrCreate(
                [
                    'conversation_id' => $conversation->id,
                    'participant_phone' => $parsed['phone'],
                ],
                [
                    'participant_name' => $parsed['name'],
                    'participant_id' => $parsed['id'],
                    'is_admin' => $parsed['is_admin'],
                    'is_internal' => $parsed['is_internal'],
                    'role' => $parsed['role'],
                    'status' => 'active',
                    'is_active' => $parsed['is_active'],
                    'joined_at' => $parsed['joined_at'],
                    'left_at' => $parsed['left_at'],
                ]
            );

            $count++;
        }

        return $count;
    }

    /**
     * Full reconciliation of group participants.
     * Compares API/payload member list with database and:
     * - Adds missing members
     * - Updates existing members (name, admin status, etc.)
     * - Marks removed members as inactive
     *
     * @return array{synced: int, added: int, removed: int, updated: int}
     */
    public function reconcileParticipants(Conversation $conversation, array $members, ?string $orgPhone = null): array
    {
        $stats = ['synced' => 0, 'added' => 0, 'removed' => 0, 'updated' => 0];

        if (empty($members)) {
            return $stats;
        }

        // Parse all incoming members
        $incomingPhones = [];
        foreach ($members as $memberId => $memberData) {
            $parsed = $this->parseMemberData($memberId, $memberData, $orgPhone);
            if (!$parsed || !$parsed['phone']) {
                continue;
            }
            $incomingPhones[$parsed['phone']] = $parsed;
        }

        if (empty($incomingPhones)) {
            return $stats;
        }

        // Get all current active participants from DB
        $existingParticipants = $conversation->groupParticipants()
            ->where('is_active', true)
            ->get()
            ->keyBy('participant_phone');

        // 1. Add/update incoming members
        foreach ($incomingPhones as $phone => $parsed) {
            $existing = $existingParticipants->get($phone);

            if ($existing) {
                // Update existing participant
                $changes = [];
                if ($parsed['name'] && $parsed['name'] !== $existing->participant_name) {
                    $changes['participant_name'] = $parsed['name'];
                }
                if ($parsed['is_admin'] !== $existing->is_admin) {
                    $changes['is_admin'] = $parsed['is_admin'];
                    $changes['role'] = $parsed['role'];
                }
                if ($parsed['id'] && $parsed['id'] !== $existing->participant_id) {
                    $changes['participant_id'] = $parsed['id'];
                }
                if ($parsed['is_internal'] !== $existing->is_internal) {
                    $changes['is_internal'] = $parsed['is_internal'];
                }

                if (!empty($changes)) {
                    $existing->update($changes);
                    $stats['updated']++;
                }
            } else {
                // New member — add
                GroupParticipant::updateOrCreate(
                    [
                        'conversation_id' => $conversation->id,
                        'participant_phone' => $parsed['phone'],
                    ],
                    [
                        'participant_name' => $parsed['name'],
                        'participant_id' => $parsed['id'],
                        'is_admin' => $parsed['is_admin'],
                        'is_internal' => $parsed['is_internal'],
                        'role' => $parsed['role'],
                        'status' => 'active',
                        'is_active' => true,
                        'joined_at' => $parsed['joined_at'] ?? now(),
                        'left_at' => null,
                    ]
                );
                $stats['added']++;
            }

            $stats['synced']++;
        }

        // 2. Mark members NOT in the incoming list as removed (if we have a full member list)
        // Only do this if we have at least 2 incoming members (to avoid accidental mass-removal
        // from a partial response)
        if (count($incomingPhones) >= 2) {
            $removedMembers = $existingParticipants->filter(function ($participant) use ($incomingPhones) {
                return !isset($incomingPhones[$participant->participant_phone]);
            });

            foreach ($removedMembers as $removed) {
                $removed->update([
                    'is_active' => false,
                    'left_at' => now(),
                    'role' => 'removed',
                ]);
                $stats['removed']++;

                Log::info('PeriskopeGroupService: Marked participant as removed during reconciliation', [
                    'conversation_id' => $conversation->id,
                    'participant_phone' => $removed->participant_phone,
                    'participant_name' => $removed->participant_name,
                ]);
            }
        }

        Log::info('PeriskopeGroupService: Reconciliation complete', [
            'conversation_id' => $conversation->id,
            'group_id' => $conversation->group_id,
            'stats' => $stats,
        ]);

        return $stats;
    }

    /**
     * Backfill group metadata from stored webhook payloads.
     * Scans all stored payloads for the group and extracts the best available data.
     *
     * @return array{name: ?string, members_synced: int, payload_id: ?int}
     */
    public function backfillFromStoredPayloads(Conversation $conversation): array
    {
        $result = ['name' => null, 'members_synced' => 0, 'payload_id' => null];

        $groupId = $conversation->group_id;
        if (!$groupId) {
            return $result;
        }

        // Strategy 1: Find payloads with members data
        $payloadWithMembers = PeriskopeWebhookPayload::where(function ($query) use ($groupId) {
                $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(payload, '$.data.chat_id')) = ?", [$groupId])
                      ->orWhereRaw("JSON_EXTRACT(payload, '$.data.chat_id') = ?", [json_encode($groupId)]);
            })
            ->where(function ($query) {
                $query->whereRaw("JSON_LENGTH(JSON_EXTRACT(payload, '$.data.members')) > 0");
            })
            ->orderByDesc('id')
            ->first();

        if ($payloadWithMembers) {
            $members = $payloadWithMembers->payload['data']['members'] ?? [];
            $orgPhone = $payloadWithMembers->payload['data']['org_phone'] ?? null;

            if (!empty($members) && is_array($members)) {
                $result['members_synced'] = $this->syncParticipantsFromArray($conversation, $members, $orgPhone);
                $result['payload_id'] = $payloadWithMembers->id;

                Log::info('PeriskopeGroupService: Backfilled members from stored payload', [
                    'conversation_id' => $conversation->id,
                    'payload_id' => $payloadWithMembers->id,
                    'members_synced' => $result['members_synced'],
                ]);
            }
        }

        // Strategy 2: Find group name from ANY payload for this group
        if (empty($conversation->group_name)) {
            $groupName = $this->findGroupNameFromPayloads($groupId);
            if ($groupName) {
                $conversation->update([
                    'group_name' => $groupName,
                    'contact_display_name' => $groupName,
                ]);
                $result['name'] = $groupName;

                Log::info('PeriskopeGroupService: Backfilled group name from stored payloads', [
                    'conversation_id' => $conversation->id,
                    'group_name' => $groupName,
                ]);
            }
        }

        // Strategy 3: Accumulate unique senders from all messages as fallback participants
        if ($result['members_synced'] === 0) {
            $result['members_synced'] = $this->backfillSendersAsParticipants($conversation, $groupId);
        }

        return $result;
    }

    /**
     * Run a full sync for all group conversations tied to a specific channel (or all channels).
     *
     * @return array{groups_found: int, groups_synced: int, groups_failed: int, total_members_added: int, total_members_removed: int, names_updated: int}
     */
    public function fullSync(?Channel $channel = null, bool $force = false, bool $useQueue = false, ?\Closure $progressCallback = null): array
    {
        $syncStats = [
            'groups_found' => 0,
            'groups_synced' => 0,
            'groups_failed' => 0,
            'total_members_added' => 0,
            'total_members_removed' => 0,
            'total_members_updated' => 0,
            'names_updated' => 0,
            'api_available' => false,
        ];

        Log::info('PeriskopeGroupService: Full group sync started', [
            'channel_id' => $channel?->id,
            'force' => $force,
        ]);

        // Step 1: Get all Periskope channels
        $channels = $channel
            ? collect([$channel])
            : Channel::where('is_active', true)
                ->where(function ($q) {
                    $q->where('type', 'like', '%Peri%')
                      ->orWhereRaw("JSON_EXTRACT(configuration, '$.integration') = '\"periskope\"'")
                      ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(configuration, '$.integration')) = 'periskope'");
                })
                ->get();

        if ($channels->isEmpty()) {
            Log::warning('PeriskopeGroupService: No Periskope channels found');
            return $syncStats;
        }

        // Step 2: Try to fetch groups list from API for each channel
        foreach ($channels as $ch) {
            $apiResult = $this->fetchAllGroups($ch);
            if ($apiResult['success'] && !empty($apiResult['groups'])) {
                $syncStats['api_available'] = true;
                $this->syncGroupsFromApiResponse($ch, $apiResult['groups'], $syncStats, $progressCallback);
            }
        }

        // Step 3: Sync all existing group conversations from DB
        // (handles groups the API might have missed or when API is unavailable)
        $query = Conversation::where('is_group_chat', true)
            ->whereNotNull('group_id');

        if ($channel) {
            $query->where('channel_id', $channel->id);
        }

        if (!$force) {
            // In non-force mode, prioritize groups that need sync:
            // - Missing group name
            // - Few or no participants
            $query->where(function ($q) {
                $q->whereNull('group_name')
                  ->orWhere('group_name', '')
                  ->orWhere('group_name', 'like', 'Group Chat%')
                  ->orWhere('group_name', 'like', 'Group:%')
                  ->orWhereDoesntHave('groupParticipants')
                  ->orWhereHas('groupParticipants', function ($sub) {}, '<', 3);
            });
        }

        $groups = $query->get();
        $syncStats['groups_found'] = max($syncStats['groups_found'], $groups->count());

        foreach ($groups as $group) {
            try {
                if ($useQueue) {
                    \App\Jobs\FetchGroupParticipantsJob::dispatch($group->id, null, $this->getOrgPhoneForChannel($group->channel));
                    $syncStats['groups_synced']++;
                } else {
                    $this->syncSingleGroup($group, $force, $syncStats);
                }

                if ($progressCallback) {
                    $progressCallback($group, $syncStats);
                }
            } catch (\Exception $e) {
                $syncStats['groups_failed']++;
                Log::error('PeriskopeGroupService: Failed to sync group', [
                    'conversation_id' => $group->id,
                    'group_id' => $group->group_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('PeriskopeGroupService: Full group sync completed', $syncStats);

        return $syncStats;
    }

    /**
     * Sync a single group conversation: API fetch → backfill from payloads → set default name.
     */
    public function syncSingleGroup(Conversation $conversation, bool $force = false, array &$stats = []): void
    {
        if (!$conversation->is_group_chat || !$conversation->group_id) {
            return;
        }

        $channel = $conversation->channel;
        if (!$channel) {
            return;
        }

        // Skip if recently synced (unless forced)
        $cacheKey = "group_full_sync:{$conversation->id}";
        if (!$force && Cache::has($cacheKey)) {
            return;
        }

        // 1. Try Periskope API for fresh metadata
        $apiResult = $this->fetchGroupMetadata($conversation->group_id, $channel);
        if ($apiResult['success'] && $apiResult['data']) {
            $orgPhone = $this->getOrgPhoneForChannel($channel);
            $syncResult = $this->syncGroupMetadata($conversation, $apiResult['data'], $orgPhone);

            if ($syncResult['name_updated']) {
                $stats['names_updated'] = ($stats['names_updated'] ?? 0) + 1;
            }
            $stats['total_members_added'] = ($stats['total_members_added'] ?? 0) + $syncResult['members_added'];
            $stats['total_members_removed'] = ($stats['total_members_removed'] ?? 0) + $syncResult['members_removed'];
            $stats['total_members_updated'] = ($stats['total_members_updated'] ?? 0) + ($syncResult['members_updated'] ?? 0);
            $stats['groups_synced'] = ($stats['groups_synced'] ?? 0) + 1;

            Cache::put($cacheKey, true, now()->addMinutes(10));
            return;
        }

        // 2. Fallback: Backfill from stored webhook payloads
        $backfillResult = $this->backfillFromStoredPayloads($conversation);

        if ($backfillResult['name']) {
            $stats['names_updated'] = ($stats['names_updated'] ?? 0) + 1;
        }
        if ($backfillResult['members_synced'] > 0) {
            $stats['total_members_added'] = ($stats['total_members_added'] ?? 0) + $backfillResult['members_synced'];
        }

        // 3. If still no group name, generate default from participants
        $conversation->refresh();
        if (empty($conversation->group_name) || str_starts_with($conversation->group_name, 'Group Chat') || str_starts_with($conversation->group_name, 'Group:')) {
            $this->setDefaultGroupNameFromParticipants($conversation);
        }

        $stats['groups_synced'] = ($stats['groups_synced'] ?? 0) + 1;
        Cache::put($cacheKey, true, now()->addMinutes(10));
    }

    /**
     * Add a message sender as a group participant (for real-time participant tracking).
     */
    public function addSenderAsParticipant(
        Conversation $conversation,
        string $senderPhone,
        ?string $senderName = null,
        ?string $orgPhone = null
    ): void {
        if (!$conversation->is_group_chat || empty($senderPhone)) {
            return;
        }

        $isInternal = ($senderPhone === $orgPhone);

        // Don't downgrade admin status
        $existing = GroupParticipant::where('conversation_id', $conversation->id)
            ->where('participant_phone', $senderPhone)
            ->first();

        $updateData = [
            'is_active' => true,
            'status' => 'active',
            'is_internal' => $isInternal,
            'left_at' => null, // Clear left_at since they are active (sent a message)
        ];

        // Only update name if we have a new non-empty value and existing is empty
        if ($senderName && (!$existing || empty($existing->participant_name))) {
            $updateData['participant_name'] = $senderName;
        }

        // Don't downgrade role from admin
        if (!$existing || !$existing->is_admin) {
            $updateData['role'] = 'member';
            $updateData['is_admin'] = false;
        }

        if (!$existing) {
            $updateData['joined_at'] = now();
        }

        GroupParticipant::updateOrCreate(
            [
                'conversation_id' => $conversation->id,
                'participant_phone' => $senderPhone,
            ],
            $updateData
        );
    }

    // =========================================================================
    // Helper Methods
    // =========================================================================

    /**
     * Get the Periskope API base URL derived from the send URL in channel config.
     */
    public function getPeriskopeApiBaseUrl(Channel $channel): string
    {
        return $this->periskopeService->getBaseUrl($channel);
    }

    /**
     * Get proper API headers including x-phone for account identification.
     */
    public function getPeriskopeHeaders(Channel $channel): array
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
     * Extract group name from API response data.
     */
    public function extractGroupName(array $data): ?string
    {
        $name = $data['name']
            ?? $data['group_name']
            ?? $data['chat_name']
            ?? $data['subject']
            ?? $data['title']
            ?? $data['data']['name'] ?? null
            ?? $data['data']['group_name'] ?? null
            ?? $data['data']['chat_name'] ?? null
            ?? $data['data']['subject'] ?? null
            ?? $data['data']['title'] ?? null
            ?? null;

        if ($name) {
            $name = trim($name);
            // Skip if it looks like a phone number or JID
            if (preg_match('/^\+?[0-9@.]+$/', $name) ||
                str_contains($name, '@c.us') ||
                str_contains($name, '@g.us')) {
                return null;
            }
            return $name;
        }

        return null;
    }

    /**
     * Extract members array from API response data.
     */
    public function extractMembers(array $data): array
    {
        return $data['members']
            ?? $data['participants']
            ?? $data['data']['members'] ?? []
            ?? $data['data']['participants'] ?? []
            ?? [];
    }

    /**
     * Parse a single member entry from various Periskope formats.
     */
    private function parseMemberData($memberId, $memberData, ?string $orgPhone = null): ?array
    {
        if (is_numeric($memberId) && is_array($memberData)) {
            // Indexed array format: [0 => ['phone' => '...', 'name' => '...'], ...]
            $phone = $memberData['phone']
                ?? $memberData['participant_phone']
                ?? $memberData['number']
                ?? $memberData['id']
                ?? null;
            $name = $memberData['name']
                ?? $memberData['contact_name']
                ?? $memberData['participant_name']
                ?? $memberData['pushname']
                ?? null;
            $participantId = $memberData['id']
                ?? $memberData['participant_id']
                ?? null;
            $isAdmin = (bool) ($memberData['is_admin'] ?? $memberData['admin'] ?? false);
            $isInternal = (bool) ($memberData['is_internal'] ?? ($phone === $orgPhone));
        } elseif (is_string($memberId) && !is_numeric($memberId)) {
            // Associative array format: ['phone@c.us' => ['name' => '...', ...], ...]
            $phone = $memberId;
            $name = is_array($memberData)
                ? ($memberData['contact_name'] ?? $memberData['name'] ?? $memberData['pushname'] ?? null)
                : null;
            $participantId = is_array($memberData)
                ? ($memberData['id'] ?? null)
                : null;
            $isAdmin = is_array($memberData)
                ? (bool) ($memberData['is_admin'] ?? $memberData['admin'] ?? false)
                : false;
            $isInternal = is_array($memberData)
                ? (bool) ($memberData['is_internal'] ?? ($phone === $orgPhone))
                : ($phone === $orgPhone);
        } else {
            return null;
        }

        if (!$phone) {
            return null;
        }

        // Skip group IDs (e.g. 120363425690696306@g.us) — they are not real participants
        if (str_contains($phone, '@g.us')) {
            return null;
        }

        $isActive = !isset($memberData['left_at']) && !isset($memberData['left']);

        return [
            'phone' => $phone,
            'name' => $name,
            'id' => $participantId,
            'is_admin' => $isAdmin,
            'is_internal' => $isInternal,
            'role' => $isAdmin ? 'admin' : 'member',
            'is_active' => $isActive,
            'joined_at' => isset($memberData['joined_at'])
                ? Carbon::parse($memberData['joined_at'])->utc()
                : ($isActive ? now() : null),
            'left_at' => (isset($memberData['left_at']) || isset($memberData['left']))
                ? (Carbon::parse($memberData['left_at'] ?? $memberData['left'])->utc() ?? now())
                : null,
        ];
    }

    /**
     * Search stored webhook payloads for group name.
     */
    private function findGroupNameFromPayloads(string $groupId): ?string
    {
        // Look for chat_name in any payload for this group
        $payloads = PeriskopeWebhookPayload::where(function ($query) use ($groupId) {
                $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(payload, '$.data.chat_id')) = ?", [$groupId])
                      ->orWhereRaw("JSON_EXTRACT(payload, '$.data.chat_id') = ?", [json_encode($groupId)]);
            })
            ->orderByDesc('id')
            ->limit(50)
            ->get(['id', 'payload']);

        foreach ($payloads as $payload) {
            $data = $payload->payload ?? [];

            // Try multiple name locations
            $name = Arr::get($data, 'data.chat_name')
                ?? Arr::get($data, 'data.group_name')
                ?? Arr::get($data, 'data.subject')
                ?? Arr::get($data, 'data.title')
                ?? Arr::get($data, 'data.name')
                ?? Arr::get($data, 'data.conversation.chat_name')
                ?? Arr::get($data, 'data.conversation.subject')
                ?? Arr::get($data, 'parsedEventData.data.chat_name')
                ?? Arr::get($data, 'parsedEventData.data.group_name')
                ?? null;

            if ($name) {
                $name = trim($name);
                if (!preg_match('/^\+?[0-9@.]+$/', $name) &&
                    !str_contains($name, '@c.us') &&
                    !str_contains($name, '@g.us')) {
                    return $name;
                }
            }
        }

        return null;
    }

    /**
     * Backfill participants from message senders found in stored webhook payloads.
     */
    private function backfillSendersAsParticipants(Conversation $conversation, string $groupId): int
    {
        $count = 0;

        // Get unique senders from stored payloads for this group
        $payloads = PeriskopeWebhookPayload::where(function ($query) use ($groupId) {
                $query->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(payload, '$.data.chat_id')) = ?", [$groupId])
                      ->orWhereRaw("JSON_EXTRACT(payload, '$.data.chat_id') = ?", [json_encode($groupId)]);
            })
            ->whereNotNull('payload')
            ->orderByDesc('id')
            ->limit(200)
            ->get(['payload']);

        $senders = [];
        foreach ($payloads as $payload) {
            $data = $payload->payload ?? [];
            $senderPhone = Arr::get($data, 'data.sender_phone')
                ?? Arr::get($data, 'data.from')
                ?? Arr::get($data, 'data.sender')
                ?? null;
            $senderName = Arr::get($data, 'data.sender_name')
                ?? Arr::get($data, 'data.contact_name')
                ?? Arr::get($data, 'data.pushName')
                ?? Arr::get($data, 'data.notifyName')
                ?? null;
            $orgPhone = Arr::get($data, 'data.org_phone');

            if ($senderPhone && !isset($senders[$senderPhone])) {
                $senders[$senderPhone] = [
                    'phone' => $senderPhone,
                    'name' => $senderName,
                    'org_phone' => $orgPhone,
                ];
            } elseif ($senderPhone && $senderName && empty($senders[$senderPhone]['name'])) {
                $senders[$senderPhone]['name'] = $senderName;
            }
        }

        // Also get senders from messages table
        $messageSenders = DB::table('messages')
            ->where('conversation_id', $conversation->id)
            ->whereNotNull('sender_phone')
            ->select('sender_phone', DB::raw('MAX(sender_name) as sender_name'))
            ->groupBy('sender_phone')
            ->get();

        foreach ($messageSenders as $sender) {
            if ($sender->sender_phone && !isset($senders[$sender->sender_phone])) {
                $senders[$sender->sender_phone] = [
                    'phone' => $sender->sender_phone,
                    'name' => $sender->sender_name,
                    'org_phone' => null,
                ];
            }
        }

        // Insert all unique senders as participants
        foreach ($senders as $sender) {
            $isInternal = $sender['org_phone'] && ($sender['phone'] === $sender['org_phone']);

            GroupParticipant::updateOrCreate(
                [
                    'conversation_id' => $conversation->id,
                    'participant_phone' => $sender['phone'],
                ],
                [
                    'participant_name' => $sender['name'],
                    'is_internal' => $isInternal,
                    'is_active' => true,
                    'role' => 'member',
                    'joined_at' => now(),
                ]
            );
            $count++;
        }

        if ($count > 0) {
            Log::info('PeriskopeGroupService: Backfilled participants from message senders', [
                'conversation_id' => $conversation->id,
                'senders_added' => $count,
            ]);
        }

        return $count;
    }

    /**
     * Sync groups from a Periskope API response (list endpoint).
     */
    private function syncGroupsFromApiResponse(Channel $channel, array $groups, array &$stats, ?\Closure $progressCallback = null): void
    {
        foreach ($groups as $groupData) {
            try {
                $groupId = $groupData['id']
                    ?? $groupData['chat_id']
                    ?? $groupData['group_id']
                    ?? null;

                if (!$groupId || !str_contains($groupId, '@g.us')) {
                    continue;
                }

                $stats['groups_found'] = ($stats['groups_found'] ?? 0) + 1;

                // Find or create conversation
                $conversation = Conversation::where('channel_id', $channel->id)
                    ->where('integration_source', 'periskope')
                    ->where('integration_id', $groupId)
                    ->first();

                if (!$conversation) {
                    // Create new conversation for this group
                    $groupName = $this->extractGroupName($groupData);
                    $conversation = Conversation::create([
                        'channel_id' => $channel->id,
                        'integration_source' => 'periskope',
                        'integration_id' => $groupId,
                        'display_id' => $groupId,
                        'status' => 'open',
                        'channel_name' => $channel->name,
                        'channel_type' => 'WhatsApp - Peri',
                        'contact_display_name' => $groupName ?? 'Group Chat',
                        'is_group_chat' => true,
                        'group_id' => $groupId,
                        'group_name' => $groupName,
                        'last_activity_at' => now(),
                        'metadata' => [
                            'source' => 'periskope',
                            'synced_from_api' => true,
                        ],
                    ]);

                    Log::info('PeriskopeGroupService: Created new group conversation from API', [
                        'conversation_id' => $conversation->id,
                        'group_id' => $groupId,
                        'group_name' => $groupName,
                    ]);
                }

                // Sync metadata
                $orgPhone = $this->getOrgPhoneForChannel($channel);
                $syncResult = $this->syncGroupMetadata($conversation, $groupData, $orgPhone);

                if ($syncResult['name_updated']) {
                    $stats['names_updated'] = ($stats['names_updated'] ?? 0) + 1;
                }
                $stats['total_members_added'] = ($stats['total_members_added'] ?? 0) + $syncResult['members_added'];
                $stats['total_members_removed'] = ($stats['total_members_removed'] ?? 0) + $syncResult['members_removed'];
                $stats['groups_synced'] = ($stats['groups_synced'] ?? 0) + 1;

                // Mark as recently synced so the sequential loop skips it
                Cache::put("group_full_sync:{$conversation->id}", true, now()->addMinutes(10));

                if ($progressCallback) {
                    $progressCallback($conversation, $stats);
                }
            } catch (\Exception $e) {
                $stats['groups_failed'] = ($stats['groups_failed'] ?? 0) + 1;
                Log::error('PeriskopeGroupService: Failed to sync group from API response', [
                    'group_data' => array_keys($groupData),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Get the org_phone for a channel from its configuration.
     */
    public function getOrgPhoneForChannel(Channel $channel): ?string
    {
        // 1. Check for linked PeriskopeAccount (new system)
        if ($channel->periskope_account_id) {
            $account = $channel->periskopeAccount;
            if ($account) {
                return $account->phone_number;
            }
        }

        // 2. Fallback to legacy configuration
        $config = $channel->configuration ?? [];
        $periskopeConfig = $config['periskope'] ?? [];

        return $periskopeConfig['phone']
            ?? $config['periskope_phone_number']
            ?? $config['periskope_number']
            ?? $config['periskope_identifier']
            ?? $config['periskope_account_id']
            ?? null;
    }

    /**
     * Generate a default group name from participant names.
     */
    public function setDefaultGroupNameFromParticipants(Conversation $conversation): void
    {
        $participants = $conversation->activeGroupParticipants()->get();
        if ($participants->isEmpty()) {
            return;
        }

        $participantNames = $participants->pluck('participant_name')
            ->filter()
            ->reject(fn($name) => preg_match('/^\+?[0-9@.]+$/', $name) || str_contains($name, '@'))
            ->take(3)
            ->toArray();

        if (!empty($participantNames)) {
            $defaultName = implode(', ', $participantNames);
            if (count($participantNames) < $participants->count()) {
                $remaining = $participants->count() - count($participantNames);
                $defaultName .= " +{$remaining} more";
            }
            $defaultName = 'Group: ' . $defaultName;
        } else {
            $defaultName = 'Group Chat (' . $participants->count() . ' members)';
        }

        $conversation->update([
            'group_name' => $defaultName,
            'contact_display_name' => $defaultName,
        ]);

        Log::info('PeriskopeGroupService: Set default group name from participants', [
            'conversation_id' => $conversation->id,
            'group_name' => $defaultName,
            'participant_count' => $participants->count(),
        ]);
    }
}

