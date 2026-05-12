<?php

namespace App\Events;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;

class ConversationAssignmentChanged implements ShouldBroadcast
{
    use SerializesModels;

    /**
     * Create a new event instance.
     *
     * @param Conversation $conversation
     * @param User $agent The agent being assigned/removed
     * @param string $role 'owner' or 'assistant'
     * @param User $assignedBy User who made the assignment
     * @param string $action 'added' or 'removed'
     */
    public function __construct(
        public Conversation $conversation,
        public User $agent,
        public string $role,
        public User $assignedBy,
        public string $action
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array
     */
    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('private-conversation.' . $this->conversation->id),
            new PrivateChannel('conversation-list'), // All agents listening to conversation updates
            new PrivateChannel('notifications.' . $this->agent->id), // Specific agent notifications
        ];

        // Also broadcast to all assigned agents on this conversation
        $assignedUserIds = $this->conversation->getAssignedUserIds();
        foreach ($assignedUserIds as $userId) {
            $channels[] = new PrivateChannel('notifications.' . $userId);
        }

        return $channels;
    }

    /**
     * The event's broadcast name.
     *
     * @return string
     */
    public function broadcastAs(): string
    {
        return 'ConversationAssignmentChanged';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array
     */
    public function broadcastWith(): array
    {
        // Load relationships if not already loaded
        if (!$this->conversation->relationLoaded('owner')) {
            $this->conversation->load(['owner', 'assistants']);
        }

        return [
            'conversation_id' => $this->conversation->id,
            'action' => $this->action, // 'added' or 'removed'
            'agent' => [
                'id' => $this->agent->id,
                'name' => $this->agent->name,
                'email' => $this->agent->email,
                'role' => $this->role, // 'owner' or 'assistant'
            ],
            'assigned_by' => [
                'id' => $this->assignedBy->id,
                'name' => $this->assignedBy->name,
            ],
            'timestamp' => now()->toISOString(),
            'conversation' => [
                'id' => $this->conversation->id,
                'owner_id' => $this->conversation->owner_id,
                'assigned_agents_count' => $this->conversation->assigned_agents_count,
                'owner' => $this->conversation->owner ? [
                    'id' => $this->conversation->owner->id,
                    'name' => $this->conversation->owner->name,
                    'email' => $this->conversation->owner->email,
                ] : null,
                'assistants' => $this->conversation->assistants->map(function ($assistant) {
                    return [
                        'id' => $assistant->id,
                        'name' => $assistant->name,
                        'email' => $assistant->email,
                    ];
                })->toArray(),
            ]
        ];
    }
}

