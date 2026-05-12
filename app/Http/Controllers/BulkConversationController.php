<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Conversation;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\LabelController;

class BulkConversationController extends Controller
{
    protected $conversationController;
    protected $labelController;

    public function __construct(
        ConversationController $conversationController,
        LabelController $labelController
    ) {
        $this->conversationController = $conversationController;
        $this->labelController = $labelController;
    }

    /**
     * Process bulk action by delegating to existing single-action methods (DRY)
     *
     * @param array $conversationIds
     * @param callable $action Function that performs action on single conversation
     * @param string $actionName Name of action for logging
     * @return array Results with success and failed arrays
     */
    protected function processBulkAction(array $conversationIds, callable $action, string $actionName): array
    {
        $results = [
            'success' => [],
            'failed' => []
        ];

        foreach ($conversationIds as $id) {
            try {
                $response = $action($id);

                // Check if response indicates success
                $data = is_object($response) ? $response->getData() : $response;
                if (isset($data->success) && $data->success) {
                    $results['success'][] = $id;
                } else {
                    $results['failed'][] = [
                        'id' => $id,
                        'error' => $data->message ?? "Failed to {$actionName}"
                    ];
                }
            } catch (\Exception $e) {
                Log::error("Bulk {$actionName} failed for conversation {$id}: " . $e->getMessage());
                $results['failed'][] = [
                    'id' => $id,
                    'error' => $e->getMessage()
                ];
            }
        }

        return $results;
    }

    /**
     * Bulk archive conversations
     */
    public function bulkArchive(Request $request)
    {
        try {
            $request->validate([
                'conversation_ids' => 'required|array|min:1|max:100',
                'conversation_ids.*' => 'integer|exists:conversations,id'
            ]);

            $results = $this->processBulkAction(
                $request->conversation_ids,
                fn($id) => $this->conversationController->archive($request, $id),
                'archive'
            );

            $successCount = count($results['success']);
            $failedCount = count($results['failed']);

            return response()->json([
                'success' => $failedCount === 0,
                'results' => $results,
                'message' => "{$successCount} conversation(s) archived successfully" .
                            ($failedCount > 0 ? ", {$failedCount} failed" : "")
            ]);
        } catch (\Exception $e) {
            Log::error('Bulk archive error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to archive conversations',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk unarchive conversations
     */
    public function bulkUnarchive(Request $request)
    {
        try {
            $request->validate([
                'conversation_ids' => 'required|array|min:1|max:100',
                'conversation_ids.*' => 'integer|exists:conversations,id'
            ]);

            $results = $this->processBulkAction(
                $request->conversation_ids,
                fn($id) => $this->conversationController->unarchive($request, $id),
                'unarchive'
            );

            $successCount = count($results['success']);
            $failedCount = count($results['failed']);

            return response()->json([
                'success' => $failedCount === 0,
                'results' => $results,
                'message' => "{$successCount} conversation(s) unarchived successfully" .
                            ($failedCount > 0 ? ", {$failedCount} failed" : "")
            ]);
        } catch (\Exception $e) {
            Log::error('Bulk unarchive error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to unarchive conversations',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk assign tags to conversations
     */
    public function bulkAssignTags(Request $request)
    {
        try {
            $request->validate([
                'conversation_ids' => 'required|array|min:1|max:100',
                'conversation_ids.*' => 'integer|exists:conversations,id',
                'tag_ids' => 'required|array|size:1',
                'tag_ids.*' => 'exists:tags,id'
            ]);

            $results = $this->processBulkAction(
                $request->conversation_ids,
                fn($id) => $this->conversationController->assignTags(
                    new Request(['tag_ids' => $request->tag_ids]),
                    $id
                ),
                'assign tag'
            );

            $successCount = count($results['success']);
            $failedCount = count($results['failed']);

            return response()->json([
                'success' => $failedCount === 0,
                'results' => $results,
                'message' => "Tag assigned to {$successCount} conversation(s)" .
                            ($failedCount > 0 ? ", {$failedCount} failed" : "")
            ]);
        } catch (\Exception $e) {
            Log::error('Bulk assign tags error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to assign tags',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk assign labels to conversations (supports multiple labels)
     */
    public function bulkAssignLabels(Request $request)
    {
        try {
            $request->validate([
                'conversation_ids' => 'required|array|min:1|max:100',
                'conversation_ids.*' => 'integer|exists:conversations,id',
                'label_ids' => 'required|array|min:1',
                'label_ids.*' => 'integer|exists:labels,id'
            ]);

            $user = Auth::user();
            $results = [
                'success' => [],
                'failed' => []
            ];

            foreach ($request->conversation_ids as $conversationId) {
                $conversationSuccess = true;
                $conversationErrors = [];

                foreach ($request->label_ids as $labelId) {
                    try {
                        $response = $this->labelController->assignToConversation(
                            new Request([
                                'conversation_id' => $conversationId,
                                'label_id' => $labelId
                            ])
                        );

                        $data = $response->getData();
                        if (!isset($data->success) || !$data->success) {
                            // Only fail if it's not "already assigned" error
                            if (!str_contains($data->message ?? '', 'already assigned')) {
                                $conversationSuccess = false;
                                $conversationErrors[] = $data->message ?? 'Failed to assign label';
                            }
                        }
                    } catch (\Exception $e) {
                        $conversationSuccess = false;
                        $conversationErrors[] = $e->getMessage();
                    }
                }

                if ($conversationSuccess) {
                    $results['success'][] = $conversationId;
                } else {
                    $results['failed'][] = [
                        'id' => $conversationId,
                        'error' => implode(', ', $conversationErrors)
                    ];
                }
            }

            $successCount = count($results['success']);
            $failedCount = count($results['failed']);
            $labelCount = count($request->label_ids);

            return response()->json([
                'success' => $failedCount === 0,
                'results' => $results,
                'message' => "{$labelCount} label(s) assigned to {$successCount} conversation(s)" .
                            ($failedCount > 0 ? ", {$failedCount} failed" : "")
            ]);
        } catch (\Exception $e) {
            Log::error('Bulk assign labels error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to assign labels',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk mark conversations as read
     */
    public function bulkMarkAsRead(Request $request)
    {
        try {
            $request->validate([
                'conversation_ids' => 'required|array|min:1|max:100',
                'conversation_ids.*' => 'integer|exists:conversations,id'
            ]);

            $results = $this->processBulkAction(
                $request->conversation_ids,
                fn($id) => $this->conversationController->markAsRead($request, $id),
                'mark as read'
            );

            $successCount = count($results['success']);
            $failedCount = count($results['failed']);

            return response()->json([
                'success' => $failedCount === 0,
                'results' => $results,
                'message' => "{$successCount} conversation(s) marked as read" .
                            ($failedCount > 0 ? ", {$failedCount} failed" : "")
            ]);
        } catch (\Exception $e) {
            Log::error('Bulk mark as read error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark conversations as read',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}

