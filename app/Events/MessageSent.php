<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;


class MessageSent implements ShouldBroadcast
{
    use InteractsWithSockets, SerializesModels;

    public $broadcastQueue = 'default';

    public $message;

    public function __construct(Message $message)
    {
        // keep the original Eloquent model so we can access relations
        $this->message = $message->load('sender');
    }

    public function broadcastWith(): array
    {
        return [
            'sender_id'   => $this->message->sender_id,
            'receiver_id' => $this->message->receiver_id,
            'message'     => $this->message->message,
            'time'        => $this->message->created_at->format('H:i'),
        ];
    }

    public function broadcastOn(): PrivateChannel
    {
        // private channel for the receiver
        return new PrivateChannel('chat.' . $this->message->receiver_id);
    }

    public function broadcastAs(): string
    {
        return 'MessageSent';
    }
}
