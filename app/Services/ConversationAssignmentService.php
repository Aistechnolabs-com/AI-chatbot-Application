<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\User;
use App\Events\ConversationAssignmentChanged;
use App\Events\ConversationOwnershipTransferred;
use App\Events\ConversationUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ConversationAssignmentService
{
    /**
     * Assign owner to conversation
     *
     * @param Conversation $conversation
     * @param User $agent
     * @param User $assignedBy
     * @return array ['success' => bool, 'message' => string, 'conversation' => Conversation]
     * @throws \Exception
     */
    public function assignOwner(Conversation $conversation, User $agent, User $assignedBy): array
    {
        // Validate conversation is unassigned
        if ($conversation->owner_id) {
            throw new \Exception('Conversation already has an owner. Use transferOwnership instead.');
        }
        
        // Validate agent has channel access
        if (!$this->hasChannelAccess($agent, $conversation->channel_id)) {
            throw new \Exception('Agent does not have access to this channel.');
        }
        
        DB::beginTransaction();
        try {
            // Create or update assignment record
            $existingOwner = $conversation->assignedAgents()->where('user_id', $agent->id)->first();
            if ($existingOwner) {
                // Promote to owner if already assigned as assistant
                $conversation->assignedAgents()->updateExistingPivot($agent->id, [
                    'role' => 'owner',
                    'assigned_by' => $assignedBy->id,
                    'assigned_at' => now()
                ]);
            } else {
                $conversation->assignedAgents()->attach($agent->id, [
                    'role' => 'owner',
                    'assigned_by' => $assignedBy->id,
                    'assigned_at' => now()
                ]);
            }
            
            // Update conversation
            $conversation->update([
                'owner_id' => $agent->id,
                'assigned_agents_count' => 1,
                'updated_by' => $assignedBy->id
            ]);
            
            // Update unread messages receiver
            $this->updateMessageReceivers($conversation->id, $agent->id);
            
            DB::commit();
            
            // Refresh conversation and relations before broadcasting
            $conversation = $conversation->fresh()->load(['owner', 'assistants']);

            // Fire events
            event(new ConversationAssignmentChanged(
                $conversation,
                $agent,
                'owner',
                $assignedBy,
                'added'
            ));
            
            event(new ConversationUpdated($conversation));
            
            Log::info('Owner assigned to conversation', [
                'conversation_id' => $conversation->id,
                'owner_id' => $agent->id,
                'assigned_by' => $assignedBy->id
            ]);
            
            return [
                'success' => true,
                'message' => 'Owner assigned successfully',
                'conversation' => $conversation
            ];
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to assign owner', [
                'error' => $e->getMessage(),
                'conversation_id' => $conversation->id,
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
    
    /**
     * Transfer ownership from one agent to another
     *
     * @param Conversation $conversation
     * @param User $newOwner
     * @param User $transferredBy
     * @param string $oldOwnerAction ('remove' or 'keep_as_assistant')
     * @return array
     * @throws \Exception
     */
    public function transferOwnership(
        Conversation $conversation, 
        User $newOwner, 
        User $transferredBy,
        string $oldOwnerAction = 'keep_as_assistant'
    ): array
    {
        if (!$conversation->owner_id) {
            throw new \Exception('Conversation has no owner to transfer from.');
        }
        
        if ($conversation->owner_id === $newOwner->id) {
            throw new \Exception('User is already the owner.');
        }
        
        if (!in_array($oldOwnerAction, ['remove', 'keep_as_assistant'])) {
            throw new \Exception('Invalid old owner action. Must be "remove" or "keep_as_assistant".');
        }
        
        $oldOwner = $conversation->owner;
        
        DB::beginTransaction();
        try {
            // Check if new owner is already assigned (as assistant)
            $existingAssignment = $conversation->assignedAgents()
                ->where('user_id', $newOwner->id)
                ->first();
            
            try {
                if ($existingAssignment) {
                    // Promote assistant to owner
                    $conversation->assignedAgents()->updateExistingPivot($newOwner->id, [
                        'role' => 'owner',
                        'assigned_by' => $transferredBy->id,
                        'assigned_at' => now()
                    ]);
                } else {
                    // Create new owner assignment
                    $conversation->assignedAgents()->attach($newOwner->id, [
                        'role' => 'owner',
                        'assigned_by' => $transferredBy->id,
                        'assigned_at' => now()
                    ]);
                }
            } catch (\Illuminate\Database\QueryException $e) {
                // If duplicate error, update instead of fail
                if ($e->getCode() == 23000) {
                    $conversation->assignedAgents()->updateExistingPivot($newOwner->id, [
                        'role' => 'owner',
                        'assigned_by' => $transferredBy->id,
                        'assigned_at' => now()
                    ]);
                } else {
                    throw $e;
                }
            }
            
            // Handle old owner based on action
            if ($oldOwnerAction === 'keep_as_assistant') {
                // Convert old owner to assistant
                $conversation->assignedAgents()->updateExistingPivot($oldOwner->id, [
                    'role' => 'assistant',
                    'assigned_by' => $transferredBy->id,
                    'assigned_at' => now()
                ]);
            } else if ($oldOwnerAction === 'remove') {
                // Remove old owner completely
                $conversation->assignedAgents()->detach($oldOwner->id);
            }
            
            // Update conversation
            $newCount = $conversation->assignedAgents()->count();
            $conversation->update([
                'owner_id' => $newOwner->id,
                'assigned_agents_count' => $newCount,
                'updated_by' => $transferredBy->id
            ]);
            
            // Update message receivers
            $this->updateMessageReceivers($conversation->id, $newOwner->id);
            
            // Assistants are preserved automatically (per requirement)
            
            DB::commit();
            
            // Refresh conversation and relations before broadcasting
            $conversation = $conversation->fresh()->load(['owner', 'assistants']);

            // Fire events
            event(new ConversationOwnershipTransferred(
                $conversation,
                $oldOwner,
                $newOwner,
                $transferredBy, // Who performed the transfer
                $oldOwnerAction
            ));
            
            event(new ConversationUpdated($conversation));
            
            Log::info('Ownership transferred', [
                'conversation_id' => $conversation->id,
                'old_owner_id' => $oldOwner->id,
                'new_owner_id' => $newOwner->id,
                'old_owner_action' => $oldOwnerAction
            ]);
            
            return [
                'success' => true,
                'message' => 'Ownership transferred successfully',
                'conversation' => $conversation,
                'old_owner' => [
                    'id' => $oldOwner->id,
                    'name' => $oldOwner->name,
                    'action_taken' => $oldOwnerAction
                ]
            ];
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to transfer ownership', [
                'error' => $e->getMessage(),
                'conversation_id' => $conversation->id,
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
    
    /**
     * Add assistant to conversation
     *
     * @param Conversation $conversation
     * @param User $assistant
     * @param User $assignedBy
     * @return array
     * @throws \Exception
     */
    public function addAssistant(Conversation $conversation, User $assistant, User $assignedBy): array
    {
        // Validate conversation has owner
        if (!$conversation->owner_id) {
            throw new \Exception('Cannot add assistant to unassigned conversation.');
        }
        
        // Validate assistant is not the owner
        if ($conversation->owner_id === $assistant->id) {
            throw new \Exception('Owner cannot be added as assistant.');
        }
        
        // Validate not already assigned
        if ($conversation->isAssignedTo($assistant->id)) {
            throw new \Exception('User is already assigned to this conversation.');
        }
        
        // Validate channel access
        if (!$this->hasChannelAccess($assistant, $conversation->channel_id)) {
            throw new \Exception('Assistant does not have access to this channel.');
        }
        
        DB::beginTransaction();
        try {
            // Add assistant
            $conversation->assignedAgents()->attach($assistant->id, [
                'role' => 'assistant',
                'assigned_by' => $assignedBy->id,
                'assigned_at' => now()
            ]);
            
            // Update count
            $conversation->increment('assigned_agents_count');
            
            DB::commit();
            
            // Fire events
            event(new ConversationAssignmentChanged(
                $conversation,
                $assistant,
                'assistant',
                $assignedBy,
                'added'
            ));
            
            event(new ConversationUpdated($conversation));
            
            Log::info('Assistant added to conversation', [
                'conversation_id' => $conversation->id,
                'assistant_id' => $assistant->id,
                'assigned_by' => $assignedBy->id
            ]);
            
            return [
                'success' => true,
                'message' => 'Assistant added successfully',
                'conversation' => $conversation->fresh()->load(['owner', 'assistants'])
            ];
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to add assistant', [
                'error' => $e->getMessage(),
                'conversation_id' => $conversation->id,
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
    
    /**
     * Remove assistant from conversation
     *
     * @param Conversation $conversation
     * @param User $assistant
     * @param User $removedBy
     * @return array
     * @throws \Exception
     */
    public function removeAssistant(Conversation $conversation, User $assistant, User $removedBy): array
    {
        // Validate user is assistant
        $assignment = $conversation->assignedAgents()
            ->where('user_id', $assistant->id)
            ->first();
        
        if (!$assignment) {
            throw new \Exception('User is not assigned to this conversation.');
        }
        
        if ($assignment->pivot->role !== 'assistant') {
            throw new \Exception('Cannot remove owner. Use transferOwnership instead.');
        }
        
        DB::beginTransaction();
        try {
            // Remove assistant
            $conversation->assignedAgents()->detach($assistant->id);
            
            // Update count
            $conversation->assigned_agents_count = max(0, $conversation->assigned_agents_count - 1);
$conversation->save();
            
            DB::commit();
            
            // Fire events
            event(new ConversationAssignmentChanged(
                $conversation,
                $assistant,
                'assistant',
                $removedBy,
                'removed'
            ));
            
            event(new ConversationUpdated($conversation));
            
            Log::info('Assistant removed from conversation', [
                'conversation_id' => $conversation->id,
                'assistant_id' => $assistant->id,
                'removed_by' => $removedBy->id
            ]);
            
            return [
                'success' => true,
                'message' => 'Assistant removed successfully',
                'conversation' => $conversation->fresh()->load(['owner', 'assistants'])
            ];
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to remove assistant', [
                'error' => $e->getMessage(),
                'conversation_id' => $conversation->id,
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
    
    /**
     * Update receiver_user_id for unread messages when owner changes
     *
     * @param int $conversationId
     * @param int $newOwnerId
     * @return int Number of messages updated
     */
    private function updateMessageReceivers(int $conversationId, int $newOwnerId): int
    {
        return DB::table('messages')
            ->where('conversation_id', $conversationId)
            ->where('message_type', 'incoming')
            ->where('sender_type', 'contact')
            ->where('mark_as_read', false)
            ->update(['receiver_user_id' => $newOwnerId]);
    }
    
    /**
     * Check if user has access to channel
     *
     * @param User $user
     * @param int $channelId
     * @return bool
     */
    private function hasChannelAccess(User $user, int $channelId): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        
        if ($user->isAdmin()) {
            return DB::table('admin_channel_access')
                ->where('admin_id', $user->id)
                ->where('channel_id', $channelId)
                ->exists();
        }
        
        // For agents and custom roles: direct channels OVERRIDE department channels
        // If user has ANY direct channel assignments, only check direct access
        $hasAnyDirectChannels = $user->accessibleChannels()->exists();
        
        if ($hasAnyDirectChannels) {
            // User has direct channels - ONLY check direct access
            return $user->accessibleChannels()->where('channels.id', $channelId)->exists();
        }
        
        // No direct channels - check department-based access
        return $user->departmentChannels()->where('channels.id', $channelId)->exists();
    }
}

