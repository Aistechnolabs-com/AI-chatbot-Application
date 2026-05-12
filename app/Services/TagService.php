<?php

namespace App\Services;

use App\Models\Tag;
use App\Repositories\TagRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TagService
{
    public function __construct(
        protected TagRepository $repository
    ) {}

    /**
     * Create a new tag
     */
    public function createTag(array $data, int $userId): Tag
    {
        try {
            DB::beginTransaction();

            $tag = Tag::create([
                'name' => $data['name'],
                'description' => $data['description'],
                'color' => $data['color'],
                'is_active' => $data['is_active'] ?? true,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            DB::commit();

            Log::info('Tag created via service', [
                'tag_id' => $tag->id,
                'tag_name' => $tag->name,
                'user_id' => $userId,
            ]);

            return $tag;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create tag', [
                'error' => $e->getMessage(),
                'data' => $data,
            ]);
            throw $e;
        }
    }

    /**
     * Update an existing tag
     */
    public function updateTag(Tag $tag, array $data, int $userId): Tag
    {
        try {
            DB::beginTransaction();

            $tag->update([
                'name' => $data['name'],
                'description' => $data['description'],
                'color' => $data['color'],
                'is_active' => $data['is_active'] ?? $tag->is_active,
                'updated_by' => $userId,
            ]);

            DB::commit();

            Log::info('Tag updated via service', [
                'tag_id' => $tag->id,
                'tag_name' => $tag->name,
                'user_id' => $userId,
            ]);

            return $tag->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to update tag', [
                'error' => $e->getMessage(),
                'tag_id' => $tag->id,
            ]);
            throw $e;
        }
    }

    /**
     * Delete a tag (soft delete)
     */
    public function deleteTag(Tag $tag): bool
    {
        if ($tag->isUsed()) {
            throw new \Exception('Cannot delete tag that is assigned to conversations');
        }

        try {
            DB::beginTransaction();

            $deleted = $tag->delete();

            DB::commit();

            Log::info('Tag deleted via service', [
                'tag_id' => $tag->id,
                'tag_name' => $tag->name,
            ]);

            return $deleted;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete tag', [
                'error' => $e->getMessage(),
                'tag_id' => $tag->id,
            ]);
            throw $e;
        }
    }

    /**
     * Toggle tag active status
     */
    public function toggleStatus(Tag $tag, int $userId): Tag
    {
        try {
            DB::beginTransaction();

            $tag->update([
                'is_active' => !$tag->is_active,
                'updated_by' => $userId,
            ]);

            DB::commit();

            Log::info('Tag status toggled via service', [
                'tag_id' => $tag->id,
                'new_status' => $tag->is_active ? 'active' : 'inactive',
                'user_id' => $userId,
            ]);

            return $tag->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to toggle tag status', [
                'error' => $e->getMessage(),
                'tag_id' => $tag->id,
            ]);
            throw $e;
        }
    }

    /**
     * Assign tags to a conversation efficiently
     */
    public function assignTagsToConversation(int $conversationId, array $tagIds, int $userId): void
    {
        try {
            DB::beginTransaction();

            // Remove existing tags not in the new list
            DB::table('conversation_tag')
                ->where('conversation_id', $conversationId)
                ->whereNotIn('tag_id', $tagIds)
                ->delete();

            // Get existing tag assignments
            $existingTags = DB::table('conversation_tag')
                ->where('conversation_id', $conversationId)
                ->whereIn('tag_id', $tagIds)
                ->pluck('tag_id')
                ->toArray();

            // Filter out already assigned tags
            $newTagIds = array_diff($tagIds, $existingTags);

            if (!empty($newTagIds)) {
                $this->repository->bulkAssignTags($conversationId, $newTagIds, $userId);
            }

            DB::commit();

            Log::info('Tags assigned to conversation', [
                'conversation_id' => $conversationId,
                'tag_count' => count($tagIds),
                'user_id' => $userId,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to assign tags to conversation', [
                'error' => $e->getMessage(),
                'conversation_id' => $conversationId,
            ]);
            throw $e;
        }
    }

    /**
     * Get tag suggestions based on conversation content
     * This can be enhanced with ML/AI in the future
     */
    public function suggestTags(string $conversationContent, int $limit = 5): array
    {
        $cacheKey = 'tag.suggestions.' . md5($conversationContent);

        return Cache::remember($cacheKey, 300, function () use ($conversationContent, $limit) {
            // Simple keyword matching (can be enhanced with NLP/ML)
            $activeTags = Tag::active()
                ->select('id', 'name', 'description', 'color')
                ->get();

            $suggestions = [];
            $conversationLower = strtolower($conversationContent);

            foreach ($activeTags as $tag) {
                $score = 0;
                
                // Check if tag name appears in content
                if (stripos($conversationLower, strtolower($tag->name)) !== false) {
                    $score += 10;
                }

                // Check description keywords
                $keywords = explode(' ', strtolower($tag->description));
                foreach ($keywords as $keyword) {
                    if (strlen($keyword) > 3 && stripos($conversationLower, $keyword) !== false) {
                        $score += 1;
                    }
                }

                if ($score > 0) {
                    $suggestions[] = [
                        'tag' => $tag,
                        'score' => $score,
                    ];
                }
            }

            // Sort by score and return top N
            usort($suggestions, fn($a, $b) => $b['score'] <=> $a['score']);

            return array_slice(
                array_map(fn($item) => [
                    'id' => $item['tag']->id,
                    'name' => $item['tag']->name,
                    'color' => $item['tag']->color,
                    'confidence' => min(100, $item['score'] * 10), // Convert to percentage
                ], $suggestions),
                0,
                $limit
            );
        });
    }

    /**
     * Cleanup unused tags
     */
    public function cleanupUnusedTags(int $olderThanDays = 90): int
    {
        try {
            DB::beginTransaction();

            $cutoffDate = now()->subDays($olderThanDays);

            $unusedTags = Tag::doesntHave('conversations')
                ->where('created_at', '<', $cutoffDate)
                ->where('is_active', false)
                ->get();

            $count = 0;
            foreach ($unusedTags as $tag) {
                if ($tag->delete()) {
                    $count++;
                }
            }

            DB::commit();

            Log::info('Cleanup unused tags completed', [
                'deleted_count' => $count,
                'older_than_days' => $olderThanDays,
            ]);

            return $count;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to cleanup unused tags', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Generate tag usage report
     */
    public function generateUsageReport(): array
    {
        return [
            'analytics' => $this->repository->getTagAnalytics(),
            'popular_tags' => $this->repository->getPopularTags(10),
            'unused_tags' => $this->repository->getUnusedTags(),
            'recent_tags' => Tag::latest()->limit(10)->get(),
        ];
    }
}

