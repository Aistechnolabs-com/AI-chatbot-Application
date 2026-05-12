<?php

namespace App\Jobs;

use App\Models\Channel;
use App\Models\Conversation;
use App\Models\GroupParticipant;
use App\Services\PeriskopeGroupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Fetches all group participants from the Periskope API and stores them in the database.
 *
 * This job is dispatched when:
 * - A new group conversation is first created in the CRM
 * - A group.created webhook event is received
 * - A message is received in a group chat (rate-limited to once per 5 min)
 * - The backfill artisan command is run for existing groups
 *
 * Uses PeriskopeGroupService for all API calls and sync logic.
 */
class FetchGroupParticipantsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [10, 30, 60];

    public function __construct(
        public int $conversationId,
        public ?array $payloadMembers = null,
        public ?string $orgPhone = null
    ) {}

    public function handle(): void
    {
        $conversation = Conversation::with('channel')->find($this->conversationId);

        if (!$conversation) {
            Log::warning('FetchGroupParticipantsJob: Conversation not found', [
                'conversation_id' => $this->conversationId,
            ]);
            return;
        }

        if (!$conversation->is_group_chat) {
            Log::info('FetchGroupParticipantsJob: Skipping non-group conversation', [
                'conversation_id' => $this->conversationId,
            ]);
            return;
        }

        // Prevent duplicate API calls: skip if we already fetched recently (within 5 minutes)
        $cacheKey = "group_participants_fetched:{$conversation->id}";
        if (Cache::has($cacheKey)) {
            Log::info('FetchGroupParticipantsJob: Skipping — recently fetched', [
                'conversation_id' => $conversation->id,
            ]);
            return;
        }

        Log::info('FetchGroupParticipantsJob: Starting participant fetch', [
            'conversation_id' => $conversation->id,
            'group_id' => $conversation->group_id,
            'has_payload_members' => !empty($this->payloadMembers),
        ]);

        /** @var PeriskopeGroupService $service */
        $service = app(PeriskopeGroupService::class);

        // Step 1: If webhook payload included members array, sync those first (immediate)
        if (!empty($this->payloadMembers) && is_array($this->payloadMembers)) {
            $syncedCount = $service->syncParticipantsFromArray($conversation, $this->payloadMembers, $this->orgPhone);
            Log::info('FetchGroupParticipantsJob: Synced members from payload', [
                'conversation_id' => $conversation->id,
                'member_count' => $syncedCount,
            ]);
        }

        // Step 2: Try Periskope API for the full member list + group name
        $channel = $conversation->channel;
        if ($channel) {
            $apiResult = $service->fetchGroupMetadata($conversation->group_id, $channel);

            if ($apiResult['success'] && $apiResult['data']) {
                $orgPhone = $this->orgPhone ?? $service->getOrgPhoneForChannel($channel);
                $syncStats = $service->syncGroupMetadata($conversation, $apiResult['data'], $orgPhone);

                Log::info('FetchGroupParticipantsJob: Synced from API', [
                    'conversation_id' => $conversation->id,
                    'name_updated' => $syncStats['name_updated'],
                    'members_synced' => $syncStats['members_synced'],
                    'members_added' => $syncStats['members_added'],
                    'members_removed' => $syncStats['members_removed'],
                ]);
            } else {
                // Step 3: Fallback — backfill from stored webhook payloads
                $backfillResult = $service->backfillFromStoredPayloads($conversation);

                Log::info('FetchGroupParticipantsJob: Backfilled from payloads', [
                    'conversation_id' => $conversation->id,
                    'name_found' => $backfillResult['name'],
                    'members_synced' => $backfillResult['members_synced'],
                ]);
            }
        }

        // Step 4: If still no group name, generate default from participants
        $conversation->refresh();
        if (empty($conversation->group_name) || str_starts_with($conversation->group_name, 'Group Chat')) {
            $service->setDefaultGroupNameFromParticipants($conversation);
        }

        // Mark as recently fetched to avoid duplicate API calls
        Cache::put($cacheKey, true, now()->addMinutes(5));

        // Final stats
        $activeCount = $conversation->groupParticipants()->where('is_active', true)->where('participant_phone', 'not like', '%@g.us')->count();
        Log::info('FetchGroupParticipantsJob: Completed', [
            'conversation_id' => $conversation->id,
            'group_name' => $conversation->group_name,
            'active_participants' => $activeCount,
        ]);

        // Broadcast update so UI refreshes participant count and group name
        event(new \App\Events\ConversationUpdated($conversation));
    }
}
