<?php

namespace App\Repositories;

use App\Models\Tag;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TagRepository
{
    /**
     * Get paginated tags with filters
     */
    public function getPaginatedTags(
        ?string $search = null,
        ?string $status = null,
        ?int $createdBy = null,
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = Tag::query()
            ->with(['creator:id,name', 'updater:id,name'])
            ->withCount('conversations');

        // Apply search filter
        if (!empty($search)) {
            $query->search($search);
        }

        // Apply status filter
        if ($status === 'active') {
            $query->active();
        } elseif ($status === 'inactive') {
            $query->inactive();
        }

        // Apply creator filter
        if (!empty($createdBy)) {
            $query->createdBy($createdBy);
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * Get tag with relationships and statistics
     */
    public function getTagWithStats(Tag $tag): array
    {
        // Load relationships
        $tag->load([
            'creator:id,name,email',
            'updater:id,name,email',
            'conversations' => function ($query) {
                $query->with('customer:id,name,email')
                    ->latest()
                    ->limit(20);
            }
        ]);

        // Get statistics efficiently
        $statistics = DB::table('conversation_tag')
            ->join('conversations', 'conversation_tag.conversation_id', '=', 'conversations.id')
            ->where('conversation_tag.tag_id', $tag->id)
            ->selectRaw('
                COUNT(*) as total_conversations,
                SUM(CASE WHEN conversations.status = "open" THEN 1 ELSE 0 END) as active_conversations,
                SUM(CASE WHEN conversations.status = "resolved" THEN 1 ELSE 0 END) as resolved_conversations
            ')
            ->first();

        return [
            'tag' => $tag,
            'statistics' => [
                'total_conversations' => $statistics->total_conversations ?? 0,
                'active_conversations' => $statistics->active_conversations ?? 0,
                'resolved_conversations' => $statistics->resolved_conversations ?? 0,
            ],
        ];
    }

    /**
     * Get active tags for select dropdown
     */
    public function getActiveTagsForSelect(): Collection
    {
        return Cache::remember('tags.active.select', 3600, function () {
            return Tag::active()
                ->select('id', 'name', 'color')
                ->orderBy('name')
                ->get();
        });
    }

    /**
     * Get popular tags (most used)
     */
    public function getPopularTags(int $limit = 10): Collection
    {
        return Cache::remember("tags.popular.{$limit}", 3600, function () use ($limit) {
            return Tag::query()
                ->withCount('conversations')
                ->orderByDesc('conversations_count')
                ->limit($limit)
                ->get();
        });
    }

    /**
     * Get tags with zero usage
     */
    public function getUnusedTags(): Collection
    {
        return Tag::query()
            ->doesntHave('conversations')
            ->with('creator:id,name')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Check if tag is assigned to conversation
     */
    public function isTagAssignedToConversation(int $tagId, int $conversationId): bool
    {
        return DB::table('conversation_tag')
            ->where('tag_id', $tagId)
            ->where('conversation_id', $conversationId)
            ->exists();
    }

    /**
     * Bulk assign tags to conversation
     */
    public function bulkAssignTags(int $conversationId, array $tagIds, int $assignedBy): void
    {
        $data = [];
        $now = now();

        foreach ($tagIds as $tagId) {
            $data[] = [
                'conversation_id' => $conversationId,
                'tag_id' => $tagId,
                'assigned_by' => $assignedBy,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('conversation_tag')->insertOrIgnore($data);
        Tag::clearCache();
    }

    /**
     * Get tag usage analytics
     */
    public function getTagAnalytics(): array
    {
        return Cache::remember('tags.analytics', 1800, function () {
            $totalTags = Tag::count();
            $activeTags = Tag::active()->count();
            $usedTags = Tag::has('conversations')->count();
            $unusedTags = Tag::doesntHave('conversations')->count();

            $mostUsedTag = Tag::withCount('conversations')
                ->orderByDesc('conversations_count')
                ->first();

            return [
                'total_tags' => $totalTags,
                'active_tags' => $activeTags,
                'used_tags' => $usedTags,
                'unused_tags' => $unusedTags,
                'usage_rate' => $totalTags > 0 ? round(($usedTags / $totalTags) * 100, 2) : 0,
                'most_used_tag' => $mostUsedTag ? [
                    'name' => $mostUsedTag->name,
                    'count' => $mostUsedTag->conversations_count,
                ] : null,
            ];
        });
    }
}

