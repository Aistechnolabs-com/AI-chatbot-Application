<?php

use App\Models\Conversation;
use App\Services\ConversationPermissionService;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

    function userHasConversationBroadcastAccess($user, Conversation $conversation): bool
    {
        $permissionService = app(ConversationPermissionService::class);

        return $permissionService->canView($user, $conversation);
    }

// Allow access to conversations for users who can view them in the chat UI
Broadcast::channel('private-conversation.{conversationId}', function ($user, $conversationId) {
    try {
        $conversation = Conversation::query()->find($conversationId);

        if (!$conversation) {
            Log::warning('Broadcast auth failed: Conversation not found', [
                'conversation_id' => $conversationId,
                'user_id' => $user->id,
            ]);
            return false;
        }

        $hasAccess = userHasConversationBroadcastAccess($user, $conversation);
        $assignedUserId = $conversation->owner_id ?? $conversation->user_id;

        if ($hasAccess) {
            Log::info('Broadcast auth successful', [
                'conversation_id' => $conversationId,
                'user_id' => $user->id,
                'user_role' => $user->roles->pluck('name')->first(),
            ]);
            return ['id' => $user->id, 'name' => $user->name];
        }

        Log::warning('Broadcast auth failed: No access', [
            'conversation_id' => $conversationId,
            'user_id' => $user->id,
            'conversation_user_id' => $conversation->user_id,
            'conversation_owner_id' => $conversation->owner_id,
            'resolved_assigned_user_id' => $assignedUserId,
            'user_role' => $user->roles->pluck('name')->first(),
        ]);
        return false;
    } catch (\Exception $e) {
        Log::error('Broadcast auth error', [
            'conversation_id' => $conversationId,
            'user_id' => $user->id,
            'error' => $e->getMessage(),
        ]);
        return false;
    }
});

Broadcast::channel('presence-conversation.{conversationId}', function ($user, $conversationId) {
    try {
        $conversation = Conversation::query()->find($conversationId);

        if (!$conversation) {
            Log::warning('Presence broadcast auth failed: Conversation not found', [
                'conversation_id' => $conversationId,
                'user_id' => $user->id,
            ]);
            return false;
        }

        $hasAccess = userHasConversationBroadcastAccess($user, $conversation);
        $assignedUserId = $conversation->owner_id ?? $conversation->user_id;

        if ($hasAccess) {
            Log::info('Presence broadcast auth successful', [
                'conversation_id' => $conversationId,
                'user_id' => $user->id,
                'user_role' => $user->roles->pluck('name')->first(),
            ]);
            return ['id' => $user->id, 'name' => $user->name];
        }

        Log::warning('Presence broadcast auth failed: No access', [
            'conversation_id' => $conversationId,
            'user_id' => $user->id,
            'conversation_user_id' => $conversation->user_id,
            'conversation_owner_id' => $conversation->owner_id,
            'resolved_assigned_user_id' => $assignedUserId,
            'user_role' => $user->roles->pluck('name')->first(),
        ]);
        return false;
    } catch (\Exception $e) {
        Log::error('Presence broadcast auth error', [
            'conversation_id' => $conversationId,
            'user_id' => $user->id,
            'error' => $e->getMessage(),
        ]);
        return false;
    }
});

// General conversation list channel - with channel access control
Broadcast::channel('conversation-list', function ($user) {
    // All authenticated users can join, but notifications will be filtered client-side
    // based on the data payload
    return ['id' => $user->id, 'name' => $user->name];
});

// User-specific notification channel
Broadcast::channel('notifications.{userId}', function ($user, $userId) {
    return (int) $user->id === (int) $userId;
});

// Session expiry channel - Public channel for broadcasting session expiry events
// No authentication needed as we want to notify users even when session expires
Broadcast::channel('session-expiry.{userId}', function ($user, $userId) {
    // This channel doesn't require authentication since it's used to notify about expired sessions
    // We return true to allow the event to be broadcast
    return true;
});
