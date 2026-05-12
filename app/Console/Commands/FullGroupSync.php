<?php

namespace App\Console\Commands;

use App\Models\Channel;
use App\Models\Conversation;
use App\Services\PeriskopeGroupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Full Group Sync Command
 *
 * Comprehensive sync of all WhatsApp groups from Periskope.
 * - Fetches ALL existing groups via Periskope API
 * - Creates/updates group conversations in CRM
 * - Syncs all participants (add missing, update changed, remove stale)
 * - Backfills from stored webhook payloads when API is unavailable
 * - Reconciles group names and metadata
 *
 * Can be run:
 * - Manually via CLI: php artisan groups:full-sync
 * - On startup (one-time)
 * - Via admin trigger in the UI
 * - Scheduled (daily)
 */
class FullGroupSync extends Command
{
    protected $signature = 'groups:full-sync
                            {--channel= : Sync only for a specific channel ID}
                            {--conversation= : Sync a single conversation ID}
                            {--force : Force re-fetch all groups, even recently synced}
                            {--dry-run : Show what would be synced without executing}
                            {--no-api : Skip API calls, only backfill from stored payloads}
                            {--queue : Dispatch sync jobs to the queue instead of running sequentially}';

    protected $description = 'Full sync of all WhatsApp groups from Periskope — names, members, metadata. Handles pre-existing groups that were created before CRM integration.';

    public function handle(): int
    {
        $this->info('');
        $this->info('╔══════════════════════════════════════════════════════════╗');
        $this->info('║          FULL WHATSAPP GROUP SYNC                       ║');
        $this->info('╠══════════════════════════════════════════════════════════╣');
        $this->info('║  Syncing group names, members, and metadata from        ║');
        $this->info('║  Periskope API and stored webhook payloads.             ║');
        $this->info('╚══════════════════════════════════════════════════════════╝');
        $this->info('');

        Log::info('FullGroupSync: Command started', [
            'channel' => $this->option('channel'),
            'conversation' => $this->option('conversation'),
            'force' => $this->option('force'),
            'dry_run' => $this->option('dry-run'),
            'no_api' => $this->option('no-api'),
        ]);

        $service = app(PeriskopeGroupService::class);
        $force = (bool) $this->option('force');
        $dryRun = (bool) $this->option('dry-run');
        $noApi = (bool) $this->option('no-api');

        // Handle single conversation sync
        if ($specificId = $this->option('conversation')) {
            return $this->syncSingleConversation($service, (int) $specificId, $force, $dryRun);
        }

        // Resolve channel
        $channel = null;
        if ($channelId = $this->option('channel')) {
            $channel = Channel::find($channelId);
            if (!$channel) {
                $this->error("Channel #{$channelId} not found.");
                return Command::FAILURE;
            }
            $this->info("📡 Syncing for channel: {$channel->name} (#{$channel->id})");
        } else {
            $this->info('📡 Syncing for ALL Periskope channels');
        }

        // Show current state
        $this->showCurrentState($channel);

        if ($dryRun) {
            $this->warn('🔍 DRY RUN MODE — no changes will be made');
            $this->showDryRunSummary($channel);
            return Command::SUCCESS;
        }

        $this->info('');
        $this->info('🔄 Starting full group sync...');
        $this->info('');

        $startTime = microtime(true);
        $bar = null;

        if (!$noApi) {
            // Step 1: Try to fetch all groups from Periskope API
            $this->info('Step 1: Fetching groups from Periskope API...');

            $channels = $channel
                ? collect([$channel])
                : Channel::where('is_active', true)
                    ->where(function ($q) {
                        $q->where('type', 'like', '%Peri%')
                          ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(configuration, '$.integration')) = 'periskope'");
                    })
                    ->get();

            foreach ($channels as $ch) {
                $this->line("  📱 Channel: {$ch->name}");
                $apiResult = $service->fetchAllGroups($ch);

                if ($apiResult['success'] && !empty($apiResult['groups'])) {
                    $this->info("    ✅ API returned " . count($apiResult['groups']) . " groups");
                } else {
                    $this->warn("    ⚠️  API not available: " . ($apiResult['error'] ?? 'unknown error'));
                    $this->line("    → Will backfill from stored webhook payloads instead");
                }
            }
            $this->info('');
        }

        $useQueue = (bool) $this->option('queue');

        // Step 2: Full sync (API + backfill combined)
        $this->info('Step 2: Syncing all group conversations...');
        if ($useQueue) {
            $this->info('🚀 Dispatching sync jobs to queue...');
        }

        $stats = $service->fullSync($channel, $force, $useQueue, function ($conversation, $currentStats) use ($useQueue) {
            $name = $conversation->group_name ?? $conversation->group_id ?? '???';
            $activeCount = $conversation->groupParticipants()->where('is_active', true)->count();
            if ($useQueue) {
                $this->line("  🚀 Queued #{$conversation->id} — {$name}");
            } else {
                $this->line("  ✓ #{$conversation->id} — {$name} ({$activeCount} members)");
            }
        });

        $elapsed = round(microtime(true) - $startTime, 2);

        // Show results
        $this->info('');
        $this->info('╔══════════════════════════════════════════════════════════╗');
        $this->info('║                  SYNC RESULTS                           ║');
        $this->info('╚══════════════════════════════════════════════════════════╝');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Groups Found', $stats['groups_found']],
                ['Groups Synced', $stats['groups_synced']],
                ['Groups Failed', $stats['groups_failed']],
                ['Names Updated', $stats['names_updated']],
                ['Members Added', $stats['total_members_added']],
                ['Members Updated', $stats['total_members_updated'] ?? 0],
                ['Members Removed', $stats['total_members_removed']],
                ['API Available', $stats['api_available'] ? 'Yes' : 'No'],
                ['Time Elapsed', "{$elapsed}s"],
            ]
        );

        // Show final group state
        $this->info('');
        $this->info('📊 Final Group State:');
        $this->showFinalState($channel);

        Log::info('FullGroupSync: Command completed', array_merge($stats, [
            'elapsed_seconds' => $elapsed,
        ]));

        if ($stats['groups_failed'] > 0) {
            $this->warn("⚠️  {$stats['groups_failed']} group(s) failed to sync. Check logs for details.");
        }

        $this->info('');
        $this->info('✅ Full group sync completed.');

        return Command::SUCCESS;
    }

    /**
     * Sync a single conversation.
     */
    private function syncSingleConversation(PeriskopeGroupService $service, int $conversationId, bool $force, bool $dryRun): int
    {
        $conversation = Conversation::with('channel')->find($conversationId);

        if (!$conversation) {
            $this->error("Conversation #{$conversationId} not found.");
            return Command::FAILURE;
        }

        if (!$conversation->is_group_chat) {
            $this->error("Conversation #{$conversationId} is not a group chat.");
            return Command::FAILURE;
        }

        $this->info("📋 Syncing conversation #{$conversationId}:");
        $this->table(
            ['Property', 'Value'],
            [
                ['Group ID', $conversation->group_id ?? 'N/A'],
                ['Group Name', $conversation->group_name ?? 'NULL'],
                ['Channel', $conversation->channel?->name ?? 'N/A'],
                ['Active Participants', $conversation->groupParticipants()->where('is_active', true)->count()],
                ['Total Participants', $conversation->groupParticipants()->count()],
            ]
        );

        if ($dryRun) {
            $this->warn('🔍 DRY RUN — no changes would be made');
            return Command::SUCCESS;
        }

        $this->info('🔄 Running sync...');

        $stats = [];
        $service->syncSingleGroup($conversation, $force, $stats);

        $conversation->refresh();

        $this->info('');
        $this->info('📋 After sync:');
        $this->table(
            ['Property', 'Value'],
            [
                ['Group Name', $conversation->group_name ?? 'NULL'],
                ['Active Participants', $conversation->groupParticipants()->where('is_active', true)->count()],
                ['Total Participants', $conversation->groupParticipants()->count()],
            ]
        );

        // Show participants
        $participants = $conversation->groupParticipants()
            ->orderByDesc('is_admin')
            ->orderBy('participant_name')
            ->get();

        if ($participants->isNotEmpty()) {
            $this->info('');
            $this->info('👥 Participants:');
            $this->table(
                ['Phone', 'Name', 'Role', 'Active', 'Admin'],
                $participants->map(fn($p) => [
                    $p->participant_phone,
                    $p->participant_name ?? '—',
                    $p->role ?? 'member',
                    $p->is_active ? '✓' : '✗',
                    $p->is_admin ? '✓' : '',
                ])->toArray()
            );
        }

        $this->info('✅ Single group sync completed.');

        return Command::SUCCESS;
    }

    /**
     * Show current state of groups.
     */
    private function showCurrentState(?Channel $channel): void
    {
        $query = Conversation::where('is_group_chat', true);
        if ($channel) {
            $query->where('channel_id', $channel->id);
        }

        $totalGroups = $query->count();
        $withName = (clone $query)->whereNotNull('group_name')
            ->where('group_name', '!=', '')
            ->where('group_name', 'not like', 'Group Chat%')
            ->where('group_name', 'not like', 'Group:%')
            ->count();
        $withParticipants = (clone $query)->whereHas('groupParticipants', function ($q) {
            $q->where('is_active', true);
        })->count();
        $noParticipants = (clone $query)->whereDoesntHave('groupParticipants')->count();

        $this->info('');
        $this->info('📊 Current State:');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Group Conversations', $totalGroups],
                ['With Proper Name', $withName],
                ['With Participants', $withParticipants],
                ['Without Any Participants', $noParticipants],
                ['Missing/Default Name', $totalGroups - $withName],
            ]
        );
    }

    /**
     * Show dry-run summary of what would be synced.
     */
    private function showDryRunSummary(?Channel $channel): void
    {
        $query = Conversation::where('is_group_chat', true)
            ->whereNotNull('group_id');

        if ($channel) {
            $query->where('channel_id', $channel->id);
        }

        $groups = $query->get();

        if ($groups->isEmpty()) {
            $this->info('No group conversations found.');
            return;
        }

        $this->info('');
        $this->info("📋 Groups that would be synced ({$groups->count()} total):");
        $this->table(
            ['ID', 'Group Name', 'Group ID', 'Active Members', 'Needs Name', 'Needs Members'],
            $groups->map(fn($g) => [
                $g->id,
                $g->group_name ?: '(none)',
                substr($g->group_id, 0, 30) . '...',
                $g->groupParticipants()->where('is_active', true)->count(),
                empty($g->group_name) || str_starts_with($g->group_name, 'Group Chat') ? 'YES' : 'no',
                $g->groupParticipants()->count() < 2 ? 'YES' : 'no',
            ])->toArray()
        );
    }

    /**
     * Show final state after sync.
     */
    private function showFinalState(?Channel $channel): void
    {
        $query = Conversation::where('is_group_chat', true);
        if ($channel) {
            $query->where('channel_id', $channel->id);
        }

        $groups = $query->orderByDesc('last_activity_at')->limit(20)->get();

        $this->table(
            ['ID', 'Group Name', 'Active Members', 'Total Members'],
            $groups->map(fn($g) => [
                $g->id,
                substr($g->group_name ?? '(unnamed)', 0, 40),
                $g->groupParticipants()->where('is_active', true)->count(),
                $g->groupParticipants()->count(),
            ])->toArray()
        );
    }
}

