<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageDeleted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $conversationId;
    public int $messageId;
    public int $deletedBy;
    public string $deletedByName;
    public string $deletedAt;

    /**
     * Create a new event instance.
     *
     * @param int $conversationId
     * @param int $messageId
     * @param int $deletedBy
     * @param string $deletedByName
     */
    public function __construct(
        int $conversationId,
        int $messageId,
        int $deletedBy,
        string $deletedByName
    ) {
        $this->conversationId = $conversationId;
        $this->messageId = $messageId;
        $this->deletedBy = $deletedBy;
        $this->deletedByName = $deletedByName;
        $this->deletedAt = now()->toIso8601String();
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("private-conversation.{$this->conversationId}"),
        ];
    }

    /**
     * The event's broadcast name.
     *
     * @return string
     */
    public function broadcastAs(): string
    {
        return 'MessageDeleted';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array
     */
    public function broadcastWith(): array
    {
        return [
            'conversationId' => $this->conversationId,
            'messageId' => $this->messageId,
            'deletedBy' => $this->deletedBy,
            'deletedByName' => $this->deletedByName,
            'deletedAt' => $this->deletedAt,
        ];
    }
}
