<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'message_id',
        'conversation_id',
        'channel_id',
        'type',
        'title',
        'content',
        'data',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relationships
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function message()
    {
        return $this->belongsTo(Message::class);
    }

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function channel()
    {
        return $this->belongsTo(Channel::class);
    }

    /**
     * Scopes
     */
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeRead($query)
    {
        return $query->where('is_read', true);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeForChannel($query, $channelId)
    {
        return $query->where('channel_id', $channelId);
    }

    public function scopeRecent($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Mark notification as read
     */
    public function markAsRead()
    {
        if (!$this->is_read) {
            $this->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }
    }

    /**
     * Mark notification as unread
     */
    public function markAsUnread()
    {
        $this->update([
            'is_read' => false,
            'read_at' => null,
        ]);
    }

    /**
     * Static method to create notification for message.
     * Handles both 1-to-1 and group chat notifications properly.
     */
    public static function createForMessage(Message $message, $userId)
    {
        $conversation = $message->conversation;
        $isGroupChat = (bool) $conversation->is_group_chat;

        // Get sender name (enhanced accessor handles group participants)
        $senderName = $message->sender_name;
        if (!$senderName || $senderName === 'Unknown') {
            $senderName = $conversation->contact_display_name ?? 'Unknown Contact';
        }

        // For group chats, build a richer title: "Sender Name" (with group name in data)
        // For 1-to-1 chats, title is just the contact/sender name
        $title = $senderName;
        $conversationDisplayName = $conversation->contact_display_name
            ?? $conversation->group_name
            ?? 'Unknown Contact';

        // Truncate content for preview
        $content = $message->content;
        
        // If content is empty but there are attachments, show attachment type
        if (empty($content) || trim($content) === '') {
            if ($message->content_type !== 'text') {
                $content = '[' . ucfirst($message->content_type) . ']';
            } elseif ($message->has_attachments) {
                $firstAttachment = $message->first_attachment;
                $type = $firstAttachment['file_type'] ?? 'attachment';
                $content = '[' . ucfirst($type) . ']';
            }
        }

        if ($content && strlen($content) > 100) {
            $content = substr($content, 0, 100) . '...';
        }

        return self::create([
            'user_id' => $userId,
            'message_id' => $message->id,
            'conversation_id' => $message->conversation_id,
            'channel_id' => $conversation->channel_id,
            'type' => 'new_message',
            'title' => $title,
            'content' => $content ?: 'New message',
            'data' => [
                'conversation_name' => $conversationDisplayName,
                'channel_name' => $conversation->channel?->name,
                'channel_type' => $conversation->channel?->type,
                'message_type' => $message->message_type,
                'sender_type' => $message->sender_type,
                'is_group_chat' => $isGroupChat,
                'group_name' => $isGroupChat ? ($conversation->group_name ?? $conversation->contact_display_name) : null,
                'sender_name' => $senderName,
                'content_type' => $message->content_type,
                'has_attachments' => $message->has_attachments,
            ],
        ]);
    }

    /**
     * Static method to mark all as read for user
     */
    public static function markAllAsReadForUser($userId)
    {
        return self::where('user_id', $userId)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
    }

    /**
     * Static method to get unread count for user
     */
    public static function getUnreadCountForUser($userId)
    {
        return self::where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    /**
     * Static method to cleanup old notifications
     * Keeps last 2000 notifications per user and deletes older than 90 days
     */
    public static function cleanup()
    {
        $deleted = 0;

        // Delete notifications older than 90 days
        $deleted += self::where('created_at', '<', Carbon::now()->subDays(90))->delete();

        // For each user, keep only last 2000 notifications
        $users = User::all();
        foreach ($users as $user) {
            $notificationIds = self::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->skip(1000)
                ->take(PHP_INT_MAX)
                ->pluck('id');

            if ($notificationIds->isNotEmpty()) {
                $deleted += self::whereIn('id', $notificationIds)->delete();
            }
        }

        return $deleted;
    }
}
