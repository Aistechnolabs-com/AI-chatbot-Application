<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Services\PeriskopeGroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GroupSyncController extends Controller
{
    public function __construct(
        protected PeriskopeGroupService $groupService
    ) {}

    /**
     * Trigger a full group sync via admin UI.
     * POST /admin/group-sync/trigger
     */
    public function trigger(Request $request): JsonResponse
    {
        $request->validate([
            'channel_id' => 'nullable|integer|exists:channels,id',
            'force' => 'nullable|boolean',
        ]);

        $channel = $request->channel_id
            ? Channel::find($request->channel_id)
            : null;

        $force = (bool) $request->input('force', false);

        Log::info('GroupSyncController: Manual full group sync triggered', [
            'user_id' => auth()->id(),
            'user_name' => auth()->user()?->name,
            'channel_id' => $channel?->id,
            'force' => $force,
        ]);

        try {
            $stats = $this->groupService->fullSync($channel, $force);

            Log::info('GroupSyncController: Manual full group sync completed', $stats);

            return response()->json([
                'success' => true,
                'message' => "Group sync completed. {$stats['groups_synced']} groups synced, {$stats['total_members_added']} members added.",
                'stats' => $stats,
            ]);
        } catch (\Exception $e) {
            Log::error('GroupSyncController: Manual full group sync failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Group sync failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get current group sync status/stats.
     * GET /admin/group-sync/status
     */
    public function status(): JsonResponse
    {
        $totalGroups = \App\Models\Conversation::where('is_group_chat', true)->count();

        $withName = \App\Models\Conversation::where('is_group_chat', true)
            ->whereNotNull('group_name')
            ->where('group_name', '!=', '')
            ->where('group_name', 'not like', 'Group Chat%')
            ->where('group_name', 'not like', 'Group:%')
            ->count();

        $withParticipants = \App\Models\Conversation::where('is_group_chat', true)
            ->whereHas('groupParticipants', fn($q) => $q->where('is_active', true))
            ->count();

        $noParticipants = \App\Models\Conversation::where('is_group_chat', true)
            ->whereDoesntHave('groupParticipants')
            ->count();

        $totalActiveParticipants = \App\Models\GroupParticipant::where('is_active', true)->count();

        return response()->json([
            'total_groups' => $totalGroups,
            'with_proper_name' => $withName,
            'with_participants' => $withParticipants,
            'without_participants' => $noParticipants,
            'missing_name' => $totalGroups - $withName,
            'total_active_participants' => $totalActiveParticipants,
        ]);
    }
}

