<?php

namespace App\Events;

use App\Models\Message;
use App\Models\Notification;
use App\Models\User;
use App\Services\ConversationPermissionService;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class NewMessageNotification implements ShouldBroadcast
{
    use SerializesModels;

    /**
     * @var array<int>
     */
    protected array $recipientUserIds = [];

    public function __construct(
        public Message $message,
        public ?int $recipientUserId = null
    ) {
        $this->message->loadMissing('conversation.channel');
        $this->recipientUserIds = $this->determineRecipientUsers();

        // Save notification to database when event is created.
        $this->saveNotificationToDatabase();
    }

    public function broadcastOn(): array
    {
        return collect($this->recipientUserIds)
            ->unique()
            ->map(fn (int $userId) => new PrivateChannel('notifications.' . $userId))
            ->values()
            ->all();
    }

    public function broadcastAs(): string
    {
        return 'NewMessageNotification';
    }

    public function broadcastWith(): array
    {
        // Load necessary relationships for sender name
        $this->message->load(['conversation.channel', 'senderClient', 'senderUser']);
        $conversation = $this->message->conversation;
        $isGroupChat = (bool) $conversation->is_group_chat;

        // Get sender name (enhanced accessor handles group participants, metadata, etc.)
        $senderName = $this->message->sender_name;
        if (!$senderName || $senderName === 'Unknown') {
            $senderName = $conversation->contact_display_name ?? 'Unknown Contact';
        }

        $conversationDisplayName = $conversation->contact_display_name
            ?? $conversation->group_name
            ?? 'Unknown Contact';

        $content = $this->message->content;

        // If content is empty but there are attachments, show attachment type
        if (empty($content) || trim($content) === '') {
            if ($this->message->content_type !== 'text') {
                $content = '[' . ucfirst($this->message->content_type) . ']';
            } elseif ($this->message->has_attachments) {
                $firstAttachment = $this->message->first_attachment;
                $type = $firstAttachment['file_type'] ?? 'attachment';
                $content = '[' . ucfirst($type) . ']';
            }
        }

        return [
            'id' => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'conversation_name' => $conversationDisplayName,
            'content' => $content ?: 'New message',
            'sender_name' => $senderName,
            'sender_type' => $this->message->sender_type,
            'message_type' => $this->message->message_type,
            'created_at' => $this->message->created_at->toISOString(),
            'timestamp' => now()->toISOString(),
            'channel_id' => $conversation->channel_id ?? null,
            'assigned_user_id' => $conversation->user_id ?? null,
            'is_group_chat' => $isGroupChat,
            'group_name' => $isGroupChat ? ($conversation->group_name ?? $conversation->contact_display_name) : null,
            'content_type' => $this->message->content_type,
            'has_attachments' => $this->message->has_attachments,
        ];
    }

    /**
     * Save notification to database for persistent storage
     */
    private function saveNotificationToDatabase()
    {
        try {
            foreach ($this->recipientUserIds as $userId) {
                Notification::createForMessage($this->message, $userId);
            }

            Log::info('Notifications saved to database', [
                'message_id' => $this->message->id,
                'recipient_count' => count($this->recipientUserIds),
            ]);
        } catch (\Exception $e) {
            // Don't fail the event if notification saving fails
            Log::error('Failed to save notification to database', [
                'message_id' => $this->message->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Determine which users should receive this notification.
     *
     * Rules:
     * - Assigned conversations: only assigned users (owner + assistants/legacy assignee)
     * - Unassigned conversations: only users who can view unassigned conversations and have channel access
     */
    private function determineRecipientUsers(): array
    {
        $conversation = $this->message->conversation;
        $permissionService = app(ConversationPermissionService::class);

        if (!$conversation) {
            return [];
        }

        if (!$conversation->isUnassigned()) {
            $assignedUserIds = collect($conversation->getAssignedUserIds())
                ->filter()
                ->map(fn ($userId) => (int) $userId)
                ->unique()
                ->values()
                ->all();

            Log::info('Notification recipients determined for assigned conversation', [
                'message_id' => $this->message->id,
                'conversation_id' => $conversation->id,
                'recipient_ids' => $assignedUserIds,
            ]);

            return $assignedUserIds;
        }

        $userIds = User::query()
            ->where('status', 'active')
            ->get()
            ->filter(function (User $user) use ($conversation, $permissionService) {
                return $permissionService->canView($user, $conversation);
            })
            ->pluck('id')
            ->map(fn ($userId) => (int) $userId)
            ->unique()
            ->values()
            ->all();

        Log::info('Notification recipients determined for unassigned conversation', [
            'message_id' => $this->message->id,
            'conversation_id' => $conversation->id,
            'recipient_count' => count($userIds),
        ]);

        return $userIds;
    }
}
