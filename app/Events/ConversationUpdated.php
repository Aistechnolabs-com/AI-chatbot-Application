<?php

namespace App\Events;

use App\Models\Conversation;
use App\Models\GroupParticipant;
use App\Services\TelegramService;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class ConversationUpdated implements ShouldBroadcast
{
    public function __construct(public Conversation $conversation, public array $extra = []) {}

    public function broadcastOn()
    {
        return [
            new PrivateChannel('private-conversation.'.$this->conversation->id),
            new PrivateChannel('conversation-list')
        ];
    }

    public function broadcastAs(): string
    {
        return 'ConversationUpdated';
    }

    public function broadcastWith(): array
    {
        // Ensure conversation relationships are loaded for complete payload
        if (!$this->conversation->relationLoaded('owner')) {
            $this->conversation->load('owner');
        }
        if (!$this->conversation->relationLoaded('assistants')) {
            $this->conversation->load('assistants');
        }
        if (!$this->conversation->relationLoaded('client')) {
            $this->conversation->load('client');
        }
        if (!$this->conversation->relationLoaded('channel')) {
            $this->conversation->load('channel');
        }
        // Load group participants count for group chats
        if ($this->conversation->is_group_chat) {
            $this->conversation->loadCount(['groupParticipants as active_participants_count' => function ($query) {
                $query->where('is_active', true)
                      ->where('status', 'active')
                      ->where('participant_phone', 'not like', '%@g.us');
            }]);
        }

        // Get the latest message for preview
        $latestMessage = $this->conversation->messages()
            ->orderBy('chatwoot_created_at', 'desc')
            ->first();

        return [
            'conversation' => [
                'id'            => $this->conversation->id,
                'owner_id'      => $this->conversation->owner_id,
                'owner'         => $this->conversation->owner ? [
                    'id' => $this->conversation->owner->id,
                    'name' => $this->conversation->owner->name,
                    'email' => $this->conversation->owner->email,
                ] : null,
                'assistants'    => $this->conversation->assistants->map(function ($assistant) {
                    return [
                        'id' => $assistant->id,
                        'name' => $assistant->name,
                        'email' => $assistant->email,
                    ];
                })->toArray(),
                'assigned_agents_count' => $this->conversation->assigned_agents_count,
                'status'        => $this->conversation->status,
                'priority'      => $this->conversation->priority,
                'last_activity_human_differ' => Conversation::getLastActivityAtHumanDiffer($this->conversation),
                'last_activity' => $this->conversation->last_activity_at?->toISOString(),
                'last_message_at' => $latestMessage?->created_at ?? $this->conversation->updated_at,
                'last_message_type' => $latestMessage?->message_type, // 'incoming' or 'outgoing'
                'unread_count'  => $this->conversation->unread_count,
                'preview'       => $latestMessage ? $latestMessage->content : 'No messages yet',
                'is_pinned'     => $this->conversation->is_pinned,
                'is_favorite'   => $this->conversation->is_favorite,
                'contact' => [
                    'name' => $this->conversation->is_group_chat
                        ? ($this->conversation->group_name ?? $this->conversation->contact_display_name ?? 'Group Chat')
                        : ($this->conversation->contact_display_name ?? $this->conversation->client?->name ?? 'Unknown Contact'),
                    'client_id' => $this->conversation->clients_id,
                    'lead_id' => $this->conversation->client?->lead_id,
                    'email' => $this->conversation->client?->email,
                    'phone' => $this->conversation->contact_phone ?? $this->conversation->client?->phone,
                ],
                'is_group_chat' => $this->conversation->is_group_chat ?? false,
                'group_name' => $this->conversation->is_group_chat ? ($this->conversation->group_name ?? $this->conversation->contact_display_name) : null,
                'group_id' => $this->conversation->is_group_chat ? $this->conversation->group_id : null,
                'participants_count' => $this->resolveParticipantsCount(),
                'org_is_member' => $this->conversation->is_group_chat ? $this->computeOrgIsMember() : true,
                'channel' => [
                    'id' => $this->conversation->channel_id,
                    'name' => $this->conversation->channel?->name ?? 'Unknown Channel',
                    'type' => $this->conversation->channel?->type ?? $this->conversation->channel_type,
                    'short_code' => $this->conversation->channel?->short_code,
                ]
            ],
            'extra' => $this->extra,
        ];
    }

    /**
     * Determine if the channel's org (internal) phone number is still an active member of the group.
     * Uses the channel's specific org phone for accurate detection when multiple internal
     * participants exist. Falls back to checking all internal participants.
     */
    private function computeOrgIsMember(): bool
    {
        // Try to get the channel's specific org phone from configuration
        $channelConfig = $this->conversation->channel?->configuration ?? [];
        $periskopeConfig = $channelConfig['periskope'] ?? [];
        $orgPhone = $periskopeConfig['phone']
            ?? $channelConfig['periskope_phone_number']
            ?? $channelConfig['periskope_number']
            ?? $channelConfig['periskope_identifier']
            ?? $channelConfig['periskope_account_id']
            ?? null;

        if ($orgPhone) {
            // Check the specific org phone's membership status (with/without @c.us suffix)
            $cleanPhone = str_replace(['@c.us', '@s.whatsapp.net'], '', $orgPhone);
            $orgParticipant = GroupParticipant::where('conversation_id', $this->conversation->id)
                ->where(function ($q) use ($orgPhone, $cleanPhone) {
                    $q->where('participant_phone', $orgPhone)
                      ->orWhere('participant_phone', $cleanPhone)
                      ->orWhere('participant_phone', $cleanPhone . '@c.us');
                })
                ->first();

            if ($orgParticipant) {
                return (bool) $orgParticipant->is_active;
            }

            // No record found for this specific org phone — assume still a member
            return true;
        }

        // Fallback: check all internal participants
        $internalParticipants = GroupParticipant::where('conversation_id', $this->conversation->id)
            ->where('is_internal', true)
            ->get();

        // If no internal participant record exists at all, assume still a member
        if ($internalParticipants->isEmpty()) {
            return true;
        }

        // Block only if ALL internal participants are inactive
        return $internalParticipants->where('is_active', true)->isNotEmpty();
    }

    private function resolveParticipantsCount(): ?int
    {
        if (!$this->conversation->is_group_chat) {
            return null;
        }

        $channelType = strtolower((string) ($this->conversation->channel?->type ?? ''));
        if ($this->conversation->integration_source === 'telegram' || str_contains($channelType, 'telegram')) {
            $storedCount = (int) data_get($this->conversation->metadata ?? [], 'telegram_member_count', 0);

            if ($storedCount > 0) {
                return $storedCount;
            }

            try {
                $count = app(TelegramService::class)->getChatMemberCount(
                    $this->conversation->channel,
                    $this->conversation->integration_id
                );

                if (is_int($count) && $count >= 0) {
                    $metadata = $this->conversation->metadata ?? [];
                    $metadata['telegram_member_count'] = $count;
                    $metadata['telegram_member_count_synced_at'] = now()->toIso8601String();
                    $this->conversation->metadata = $metadata;
                    $this->conversation->saveQuietly();

                    return $count;
                }
            } catch (\Throwable) {
                // Fall back to local participant count below.
            }
        }

        return (int) ($this->conversation->active_participants_count ?? 0);
    }
}
