<?php

namespace App\Events;

use App\Helpers\SummaryFormatter;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;

class ConversationMessageSent implements ShouldBroadcast
{
    use SerializesModels;

    public function __construct(public Message $message)
    {
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('private-conversation.' . $this->message->conversation_id),
            new PrivateChannel('conversation-list'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ConversationMessageSent';
    }

    public function broadcastWith(): array
    {
        $this->message->loadMissing(['messageAttachments', 'senderClient', 'senderUser', 'actualSenderUser']);

        $conversation = $this->message->conversation;
        if ($conversation) {
            $conversation->loadMissing(['channel', 'client', 'user', 'owner', 'assistants']);
        }

        $attachments = $this->buildAttachmentPayload();
        $metadata = $this->message->metadata ?? [];
        $content = $this->message->content ?? '';
        $channelType = $conversation?->channel?->type ?? $conversation?->integration_source ?? $conversation?->channel_type;
        $formattedContent = $this->formatContent($content, $metadata, !empty($attachments), $channelType);

        $preview = $this->buildPreviewText($content, $attachments);

        $lastActivityIso = $conversation?->last_activity_at?->toISOString();
        $lastActivityHuman = $conversation ? Conversation::getLastActivityAtHumanDiffer($conversation) : null;
        $lastMessageAtIso = $this->message->created_at?->toISOString();

        // Resolve group sender info for group chats
        $senderName = $this->message->sender_name;
        $fromNumber = $this->message->from_number;
        $groupSenderName = null;
        $groupSenderPhone = null;

        if ($conversation?->is_group_chat && $fromNumber) {
            $groupSenderPhone = str_replace(['@c.us', '@s.whatsapp.net'], '', $fromNumber);
            // Look up participant name from group_participants table
            $participant = \App\Models\GroupParticipant::where('conversation_id', $conversation->id)
                ->where('participant_phone', $fromNumber)
                ->first();
            if ($participant && $participant->participant_name) {
                $groupSenderName = $participant->participant_name;
                $senderName = $groupSenderName;
            } else {
                // Fallback: use phone number
                $groupSenderName = $groupSenderPhone;
                $senderName = $groupSenderName;
            }
        }

        return [
            'message' => [
                'id' => $this->message->id,
                'conversation_id' => $this->message->conversation_id,
                'content' => $content,
                'formatted_content' => $formattedContent,
                'message_type' => $this->message->message_type,
                'content_type' => $this->message->content_type,
                'status' => $this->message->status,
                'created_at' => $lastMessageAtIso,
                'sender' => [
                    'id' => $this->message->sender_id,
                    'name' => $senderName,
                    'type' => $this->message->sender_type,
                ],
                'sender_user_id' => $this->message->sender_user_id,
                'from_number' => $fromNumber,
                'group_sender_name' => $groupSenderName,
                'group_sender_phone' => $groupSenderPhone,
                'actual_sender_user_id' => $this->message->actual_sender_user_id,
                'actual_sender_user_name' => $this->message->actualSenderUser?->name,
                'client_msg_id' => $metadata['client_msg_id'] ?? null,
                'attachments' => $attachments,
                'uploaded_attachments' => $attachments,
                'has_formatting' => !empty($metadata['has_formatting']),
                'metadata' => $metadata,
                'parent_message_id' => $this->message->parent_message_id,
                'quoted_message_payload' => $this->message->quoted_message_payload,
            ],
            'conversation' => [
                'id' => $conversation?->id,
                'channel_id' => $conversation?->channel_id,
                'owner_id' => $conversation?->owner_id,
                'owner' => $conversation?->owner ? [
                    'id' => $conversation->owner->id,
                    'name' => $conversation->owner->name,
                    'email' => $conversation->owner->email,
                ] : null,
                'assistants' => $conversation?->assistants?->map(function ($assistant) {
                    return [
                        'id' => $assistant->id,
                        'name' => $assistant->name,
                        'email' => $assistant->email,
                    ];
                })->values()->toArray() ?? [],
                'assigned_agents_count' => $conversation?->assigned_agents_count,
                'channel' => [
                    'id' => $conversation?->channel_id,
                    'name' => $conversation?->channel?->name,
                    'type' => $conversation?->channel?->type ?? $conversation?->channel_type,
                ],
                'contact' => [
                    'id' => $conversation?->clients_id,
                    'name' => $conversation?->contact_display_name ?? $conversation?->client?->display_name,
                    'phone' => $conversation?->contact_phone,
                    'avatar' => $conversation?->contact_profile_url ?? $conversation?->client?->avatar_url,
                ],
                'last_activity_human_differ' => $lastActivityHuman,
                'last_activity' => $lastActivityIso,
                'last_message_at' => $lastMessageAtIso,
                'last_message_type' => $this->message->message_type,
                'unread_count' => $conversation?->getUnreadCount(),
                'preview' => $preview,
                'is_pinned' => (bool) $conversation?->is_pinned,
                'pinned_at' => $conversation?->pinned_at?->toISOString(),
            ],
        ];
    }

    private function buildPreviewText(?string $content, array $attachments): string
    {
        $trimmed = trim((string) $content);
        if ($trimmed !== '') {
            return \Illuminate\Support\Str::limit($trimmed, 140);
        }

        if (!empty($attachments)) {
            $first = $attachments[0];
            if (!empty($first['is_image'])) {
                return '[Image]';
            }
            if (!empty($first['is_video'])) {
                return '[Video]';
            }
            if (!empty($first['is_audio'])) {
                return '[Audio]';
            }
            if (!empty($first['is_document'])) {
                return $first['filename'] ? "[File] {$first['filename']}" : '[File]';
            }
        }

        return 'No messages yet';
    }

    private function buildAttachmentPayload(): array
    {
        $attachments = $this->message->messageAttachments->map(function ($attachment) {
            return [
                'id' => $attachment->id,
                'filename' => $attachment->original_filename ?? 'unknown',
                'file_type' => $attachment->file_type ?? 'file',
                'file_size' => $attachment->file_size ?? 0,
                'file_size_formatted' => $attachment->file_size_formatted ?? '0 B',
                'mime_type' => $attachment->mime_type ?? 'application/octet-stream',
                'is_image' => (bool) ($attachment->is_image ?? false),
                'is_video' => (bool) ($attachment->is_video ?? false),
                'is_audio' => (bool) ($attachment->is_audio ?? false),
                'is_document' => (bool) ($attachment->is_document ?? false),
                // Return relative paths - frontend will resolve against current origin
                'preview_url' => $attachment->preview_url ?? null,
                'download_url' => $attachment->download_url ?? null,
            ];
        })->toArray();

        if (!empty($attachments)) {
            return $attachments;
        }

        $raw = $this->message->attachments;

        if (empty($raw)) {
            return [];
        }

        $payload = is_array($raw) ? $raw : json_decode($raw, true);

        if (!is_array($payload)) {
            return [];
        }

        return array_map(function (array $attachment) {
            $filename = $attachment['filename'] ?? ($attachment['name'] ?? 'unknown');
            $type = strtolower($attachment['file_type'] ?? $attachment['type'] ?? '');
            $mime = strtolower($attachment['mime_type'] ?? '');
            $url = $attachment['preview_url']
                ?? $attachment['download_url']
                ?? ($attachment['url'] ?? null);

            $isImage = ($attachment['is_image'] ?? false) || str_contains($mime, 'image') || $type === 'image';
            $isVideo = ($attachment['is_video'] ?? false) || str_contains($mime, 'video') || $type === 'video';
            $isAudio = ($attachment['is_audio'] ?? false) || str_contains($mime, 'audio') || in_array($type, ['audio', 'voice']);
            $isDocument = ($attachment['is_document'] ?? false) || (!$isImage && !$isVideo && !$isAudio);

            // Convert absolute URLs to relative paths if they're local storage URLs
            $previewUrl = $url;
            if ($url && preg_match('#^https?://[^/]+(/storage/.+)$#', $url, $matches)) {
                $previewUrl = $matches[1]; // Extract relative path
            }

            return [
                'id' => $attachment['id'] ?? null,
                'filename' => $filename,
                'file_type' => $type ?: 'file',
                'file_size' => $attachment['file_size'] ?? 0,
                'file_size_formatted' => $attachment['file_size_formatted'] ?? null,
                'mime_type' => $attachment['mime_type'] ?? null,
                'is_image' => $isImage,
                'is_video' => $isVideo,
                'is_audio' => $isAudio,
                'is_document' => $isDocument,
                'preview_url' => $previewUrl,
                'download_url' => $attachment['download_url'] ?? $url,
            ];
        }, $payload);
    }

    private function formatContent(string &$content, array $metadata, bool $hasAttachments, ?string $channelType = null): ?string
    {
        $formatted = null;

        if (!empty($metadata['has_formatting']) && !empty(trim($content))) {
            $formatted = $metadata['formatted_content'] ?? $metadata['original_html'] ?? null;
            if (!$formatted && $content) {
                $formatted = SummaryFormatter::formatSummary($content, $channelType);
            }
        } elseif ($hasAttachments && $content && filter_var($content, FILTER_VALIDATE_URL)) {
            $content = '';
        } elseif (
            $this->message->sender_type === 'AI Assistant' ||
            preg_match('/(\*\*|\*|__|_|~~|~|\[.+?\]\(.+?\)|https?:\/\/[^\s]+)/', $content)
        ) {
            $formatted = SummaryFormatter::formatSummary($content, $channelType);
        }

        return $formatted;
    }
}
