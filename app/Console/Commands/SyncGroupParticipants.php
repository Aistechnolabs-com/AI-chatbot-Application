<?php

namespace App\Console\Commands;

use App\Jobs\FetchGroupParticipantsJob;
use App\Models\Conversation;
use App\Models\GroupParticipant;
use App\Models\PeriskopeWebhookPayload;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SyncGroupParticipants extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'groups:sync-participants
                            {--conversation= : Sync a specific conversation ID}
                            {--force : Force re-fetch even if participants already exist}
                            {--dry-run : Show what would be synced without executing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch and sync all group participants for existing group conversations. Uses stored webhook payloads (chat.created) and the Periskope API to populate full member lists — even if members never sent a message.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('🔄 Syncing group participants...');

        $query = Conversation::where('is_group_chat', true)
            ->whereNotNull('group_id');

        // Filter to specific conversation if requested
        $specificId = $this->option('conversation');
        if ($specificId) {
            $query->where('id', $specificId);
        }

        $force = $this->option('force');
        $dryRun = $this->option('dry-run');

        // If not forcing, only sync groups with 0 or very few participants
        // (likely only have message senders, not the full member list)
        if (!$force && !$specificId) {
            $query->where(function ($q) {
                $q->whereDoesntHave('groupParticipants')
                  ->orWhereHas('groupParticipants', function ($sub) {
                      // Groups with fewer than 3 active participants likely need a full sync
                  }, '<', 3);
            });
        }

        $groups = $query->get();

        if ($groups->isEmpty()) {
            $this->info('✅ No groups found that need participant sync.');
            return Command::SUCCESS;
        }

        $this->info("Found {$groups->count()} group(s) to sync.");

        if ($dryRun) {
            $this->table(
                ['ID', 'Group Name', 'Group ID', 'Current Participants'],
                $groups->map(fn($g) => [
                    $g->id,
                    $g->group_name ?? 'N/A',
                    $g->group_id,
                    $g->groupParticipants()->where('is_active', true)->count(),
                ])->toArray()
            );
            $this->info('Dry run complete. Use without --dry-run to execute.');
            return Command::SUCCESS;
        }

        $bar = $this->output->createProgressBar($groups->count());
        $bar->start();

        $synced = 0;
        $failed = 0;

        foreach ($groups as $group) {
            try {
                // Strategy 1: Re-sync from stored webhook payloads (most reliable)
                $syncedFromPayload = $this->syncFromStoredPayloads($group);

                // Strategy 2: Try the Periskope API via the fetch job
                Cache::forget("group_participants_fetched:{$group->id}");
                FetchGroupParticipantsJob::dispatchSync($group->id);

                if ($syncedFromPayload) {
                    $this->line(" ✓ #{$group->id} synced from stored webhooks");
                }

                $synced++;
            } catch (\Exception $e) {
                $failed++;
                $this->newLine();
                $this->error("  Failed to sync group #{$group->id} ({$group->group_name}): {$e->getMessage()}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->info("✅ Sync complete: {$synced} groups synced, {$failed} failed.");

        // Show summary
        $this->table(
            ['ID', 'Group Name', 'Active Participants'],
            $groups->fresh()->map(fn($g) => [
                $g->id,
                $g->group_name ?? 'N/A',
                $g->groupParticipants()->where('is_active', true)->count(),
            ])->toArray()
        );

        return Command::SUCCESS;
    }

    /**
     * Sync participants from stored webhook payloads (chat.created events).
     * These payloads contain the full member list at group creation time.
     *
     * @return bool True if members were synced from stored payloads
     */
    private function syncFromStoredPayloads(Conversation $conversation): bool
    {
        $groupId = $conversation->group_id;
        if (!$groupId) {
            return false;
        }

        // Find the most recent chat.created or message.created payload for this group
        // that contains a members array
        $payload = PeriskopeWebhookPayload::where(function ($query) use ($groupId) {
                $query->whereRaw("JSON_EXTRACT(payload, '$.data.chat_id') = ?", [json_encode($groupId)])
                      ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(payload, '$.data.chat_id')) = ?", [$groupId]);
            })
            ->where(function ($query) {
                $query->whereRaw("JSON_LENGTH(JSON_EXTRACT(payload, '$.data.members')) > 0");
            })
            ->orderByDesc('id')
            ->first();

        if (!$payload) {
            return false;
        }

        $members = $payload->payload['data']['members'] ?? [];
        $orgPhone = $payload->payload['data']['org_phone'] ?? null;

        if (empty($members) || !is_array($members)) {
            return false;
        }

        $syncedCount = 0;

        foreach ($members as $memberId => $memberData) {
            if (is_numeric($memberId) && is_array($memberData)) {
                $participantPhone = $memberData['phone']
                    ?? $memberData['participant_phone']
                    ?? $memberData['contact_id']
                    ?? $memberData['id']
                    ?? $memberId;
                $participantName = $memberData['name']
                    ?? $memberData['contact_name']
                    ?? $memberData['participant_name']
                    ?? null;
                $isAdmin = $memberData['is_admin'] ?? false;
                $isInternal = $memberData['is_internal'] ?? ($participantPhone === $orgPhone);
            } else {
                $participantPhone = $memberId;
                $participantName = is_array($memberData)
                    ? ($memberData['contact_name'] ?? $memberData['name'] ?? null)
                    : null;
                $isAdmin = is_array($memberData) ? ($memberData['is_admin'] ?? false) : false;
                $isInternal = is_array($memberData)
                    ? ($memberData['is_internal'] ?? ($participantPhone === $orgPhone))
                    : ($participantPhone === $orgPhone);
            }

            if (!$participantPhone) {
                continue;
            }

            GroupParticipant::updateOrCreate(
                [
                    'conversation_id' => $conversation->id,
                    'participant_phone' => $participantPhone,
                ],
                [
                    'participant_name' => $participantName,
                    'is_admin' => $isAdmin,
                    'is_internal' => $isInternal,
                    'role' => $isAdmin ? 'admin' : 'member',
                    'is_active' => true,
                    'joined_at' => $payload->created_at ?? now(),
                ]
            );

            $syncedCount++;
        }

        if ($syncedCount > 0) {
            Log::info('SyncGroupParticipants: Synced from stored webhook payload', [
                'conversation_id' => $conversation->id,
                'payload_id' => $payload->id,
                'members_synced' => $syncedCount,
            ]);
        }

        return $syncedCount > 0;
    }
}
