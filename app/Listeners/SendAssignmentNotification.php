<?php

namespace App\Listeners;

use App\Events\ConversationAssignmentChanged;
use App\Events\ConversationOwnershipTransferred;
use App\Services\NovuNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendAssignmentNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct(
        protected NovuNotificationService $novuService
    ) {}

    /**
     * Handle the event.
     */
    public function handle(object $event): void
    {
        if ($event instanceof ConversationAssignmentChanged) {
            $this->handleAssignmentChanged($event);
        } elseif ($event instanceof ConversationOwnershipTransferred) {
            $this->handleOwnershipTransferred($event);
        }
    }

    /**
     * Handle conversation assignment changed event.
     */
    protected function handleAssignmentChanged(ConversationAssignmentChanged $event): void
    {
        if ($event->action !== 'added') {
            return;
        }

        Log::info('SendAssignmentNotification: Handling added assignment', [
            'agent_id' => $event->agent->id,
            'conversation_id' => $event->conversation->id,
            'role' => $event->role
        ]);

        $this->novuService->sendAssignmentNotification(
            $event->agent,
            $event->conversation,
            $event->role,
            $event->assignedBy
        );
    }

    /**
     * Handle conversation ownership transferred event.
     */
    protected function handleOwnershipTransferred(ConversationOwnershipTransferred $event): void
    {
        Log::info('SendAssignmentNotification: Handling ownership transfer', [
            'new_owner_id' => $event->newOwner->id,
            'conversation_id' => $event->conversation->id
        ]);

        $this->novuService->sendAssignmentNotification(
            $event->newOwner,
            $event->conversation,
            'owner',
            $event->transferredBy
        );
    }
}
