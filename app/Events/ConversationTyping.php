<?php

namespace App\Events;

use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class ConversationTyping implements ShouldBroadcast
{
    public function __construct(public int $conversationId, public int $userId, public string $userName, public bool $typing) {}

    public function broadcastOn()
    {
        return new PresenceChannel('presence-conversation.'.$this->conversationId);
    }

    public function broadcastAs(): string
    {
        return 'Typing';
    }

    public function broadcastWith(): array
    {
        return ['user_id' => $this->userId, 'user_name' => $this->userName, 'typing' => $this->typing];
    }
}
