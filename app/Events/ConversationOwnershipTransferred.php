<?php

namespace App\Events;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;

class ConversationOwnershipTransferred implements ShouldBroadcast
{
    use SerializesModels;
    
    /**
     * Create a new event instance.
     *
     * @param Conversation $conversation
     * @param User|null $oldOwner Previous owner (null for new assignments)
     * @param User $newOwner New owner
     * @param User $assignedBy User who performed the assignment
     * @param string $oldOwnerAction 'remove', 'keep_as_assistant', or null
     */
    public function __construct(
        public Conversation $conversation,
        public ?User $oldOwner,
        public User $newOwner,
        public User $assignedBy,
        public ?string $oldOwnerAction = null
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
            new PrivateChannel('notifications.' . $this->newOwner->id), // New owner notifications
        ];

        // Add old owner notification channel if old owner exists
        if ($this->oldOwner) {
            $channels[] = new PrivateChannel('notifications.' . $this->oldOwner->id);
        }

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
        return 'ConversationOwnershipTransferred';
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
        
        $data = [
            'conversation_id' => $this->conversation->id,
            'new_owner' => [
                'id' => $this->newOwner->id,
                'name' => $this->newOwner->name,
                'email' => $this->newOwner->email,
            ],
            'assigned_by' => [
                'id' => $this->assignedBy->id,
                'name' => $this->assignedBy->name,
            ],
            'timestamp' => now()->toISOString(),
            'conversation' => [
                'id' => $this->conversation->id,
                'owner_id' => $this->conversation->owner_id,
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
        
        // Add old owner info if exists
        if ($this->oldOwner) {
            $data['old_owner'] = [
                'id' => $this->oldOwner->id,
                'name' => $this->oldOwner->name,
                'action' => $this->oldOwnerAction,
                'new_role' => $this->oldOwnerAction === 'keep_as_assistant' ? 'assistant' : null,
            ];
        }
        
        return $data;
    }
}

