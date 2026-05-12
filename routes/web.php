<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Broadcast;
use App\Http\Controllers\CRMController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\SourceController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\WebhookController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RealtimeController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\FollowUpTimeController;
use App\Http\Controllers\BusinessHoursController;
use App\Http\Controllers\AutomatedFollowUpController;
use App\Http\Controllers\WhatsappTemplateController;
use App\Http\Controllers\CustomFollowupTemplateController;
use App\Http\Controllers\ChatwootAuthController;
use App\Http\Controllers\MailController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\SuperAdmin\DashboardController;
use App\Http\Controllers\Crm\Hubspot\DashboardController as HubspotDashboardController;
use App\Http\Controllers\Crm\Hubspot\ContactsController as HubspotContactsController;
use App\Http\Controllers\Crm\Hubspot\CompaniesController as HubspotCompaniesController;
use App\Http\Controllers\Crm\Hubspot\DealsController as HubspotDealsController;
use App\Http\Controllers\Crm\Hubspot\TicketsController as HubspotTicketsController;
use App\Http\Controllers\Crm\Hubspot\CallsController as HubspotCallsController;
use App\Http\Controllers\Crm\Hubspot\TasksController as HubspotTasksController;
use App\Http\Controllers\Crm\Hubspot\NotesController as HubspotNotesController;
use App\Http\Controllers\Crm\Hubspot\MailController as HubspotMailController;
use App\Http\Controllers\Crm\Hubspot\SettingsController as HubspotSettingsController;
use  App\Http\Controllers\PeriskopeWebhookController;


// Public routes
Route::get('/', function () {
    return redirect('/login');
});

// Authentication routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    // Password Reset Routes
    Route::get('/forgot-password', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'showForgotPasswordForm'])->name('password.request');
    Route::post('/forgot-password', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'showResetPasswordForm'])->name('password.reset');
    Route::post('/reset-password', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'resetPassword'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// Broadcasting authentication routes (must be after auth routes)
Broadcast::routes(['middleware' => ['web', 'auth']]);

// Protected routes
Route::middleware(['auth', 'check.user.status'])->group(function () {
    // Dashboard route
    Route::get('/dashboard', [CRMController::class, 'index'])->name('dashboard')->middleware(['permission:view dashboard,conversations/chat']);

    // Admin routes - Permission-based (any role with roles/permissions can access)
    Route::prefix('admin')->name('admin.')->middleware(['roles.permission'])->group(function () {
        // Roles management
        Route::resource('roles', RoleController::class);

        // Permissions management - Specific routes first
        Route::get('permissions/assignments', [PermissionController::class, 'assignments'])->name('permissions.assignments');
        Route::post('permissions/update-assignments', [PermissionController::class, 'updateAssignments'])->name('permissions.update-assignments');

        // Permissions resource routes
        Route::resource('permissions', PermissionController::class);

        // Webhook management
        Route::get('webhooks', [WebhookController::class, 'index'])->name('webhooks.index');
        Route::get('webhooks/{type}/payloads', [WebhookController::class, 'payloads'])->name('webhooks.payloads');

        // Group sync management
        Route::post('group-sync/trigger', [\App\Http\Controllers\Admin\GroupSyncController::class, 'trigger'])->name('group-sync.trigger');
        Route::get('group-sync/status', [\App\Http\Controllers\Admin\GroupSyncController::class, 'status'])->name('group-sync.status');
    });

    // Email Testing Routes (Admin and Super Admin only)
    Route::prefix('mail')->name('mail.')->middleware(['role:admin|super_admin'])->group(function () {
        Route::get('/test', [MailController::class, 'index'])->name('test');
        Route::post('/send-test', [MailController::class, 'sendTestEmail'])->name('send-test');
        Route::get('/check-config', [MailController::class, 'checkConfiguration'])->name('check-config');
    });

    // CRM route
    // Route::get('/crm', [CRMController::class, 'index'])->name('crm')->middleware(['permission:view dashboard']);

    // ============================================================================
    // DEPRECATED: Chatwoot Per-User Authentication Routes
    // ============================================================================
    // These routes are NO LONGER USED in the current system.
    // They are kept commented out for potential rollback purposes only.
    //
    // NEW BEHAVIOR: System-level authentication from chatwoot_configurations is used
    // No separate Chatwoot login required for individual users
    //
    // TO ROLLBACK (uncomment these routes):
    // 1. Uncomment all routes below
    // 2. Update ConversationController::chat() to check user auth again
    // 3. Update ChatwootService::getAuthHeaders() to use per-user auth
    // 4. Run: php artisan route:clear && php artisan cache:clear
    // ============================================================================

    /*
    Route::prefix('chatwoot')->name('chatwoot.')->group(function () {
        Route::get('/login', [ChatwootAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [ChatwootAuthController::class, 'login']);
        Route::post('/logout', [ChatwootAuthController::class, 'logout'])->name('logout');
        Route::get('/check-auth', [ChatwootAuthController::class, 'checkAuth'])->name('check-auth');
        Route::post('/refresh', [ChatwootAuthController::class, 'refresh'])->name('refresh');
    });
    */

    // Google Meet Integration routes
    Route::prefix('google')->name('google.')->group(function () {
        Route::get('/auth', [\App\Http\Controllers\GoogleMeetController::class, 'redirectToGoogle'])->name('auth');
        Route::get('/callback', [\App\Http\Controllers\GoogleMeetController::class, 'handleGoogleCallback'])->name('callback');
        Route::post('/generate-meet-link', [\App\Http\Controllers\GoogleMeetController::class, 'generateMeetLink'])->name('generate-meet-link');
        Route::post('/disconnect', [\App\Http\Controllers\GoogleMeetController::class, 'disconnectGoogle'])->name('disconnect');
        Route::get('/check-connection', [\App\Http\Controllers\GoogleMeetController::class, 'checkConnection'])->name('check-connection');
        Route::get('/verify-events', [\App\Http\Controllers\GoogleMeetController::class, 'verifyEvent'])->name('verify-events');
    });

    // Real-time routes (requires any chat permission)
    Route::middleware(['auth', 'chat.permission'])->group(function () {
        Route::get('realtime/conversation/{conversation}/stream', [RealtimeController::class, 'streamConversation'])->name('realtime.conversation.stream');
        Route::get('realtime/inbox/{inbox}/stream', [RealtimeController::class, 'streamInbox'])->name('realtime.inbox.stream');
        Route::get('realtime/conversation/{conversation}/messages', [RealtimeController::class, 'getLatestMessages'])->name('realtime.conversation.messages');
    });

    // Conversations routes (requires any chat permission - chat view all, chat discuss, or chat assignment)
    Route::prefix('conversations')->name('conversations.')->middleware('chat.permission')->group(function () {
        Route::get('/', [ConversationController::class, 'index'])->name('index');
        Route::post('/{conversation}/ai-summary', [ConversationController::class, 'aiSummary'])->name('ai-summary');
        Route::get('/chat', [ConversationController::class, 'chat'])->name('chat');
        Route::post('/sync', [ConversationController::class, 'sync'])->name('sync');
        Route::post('/sync-channels', [ConversationController::class, 'syncChannels'])->name('sync-channels');
        Route::get('/inbox/{inbox}', [ConversationController::class, 'inbox'])->name('inbox');
        Route::get('/api/channels', [ConversationController::class, 'getChannels'])->name('api.channels');
        Route::get('/api/channel/{channelId}/conversations', [ConversationController::class, 'getChannelConversations'])->name('api.channel.conversations');
        Route::get('/api/conversation/{conversationId}/messages', [ConversationController::class, 'getConversationMessages'])->name('api.conversation.messages');
        Route::get('/api/conversation/{conversationId}/search', [ConversationController::class, 'searchMessages'])->name('api.conversation.search');
        Route::post('/api/conversation/{conversationId}/send', [ConversationController::class, 'sendMessage'])->name('api.conversation.send');
        Route::post('/api/conversation/{conversationId}/send-template', [ConversationController::class, 'sendTemplate'])->name('api.conversation.send-template');
        Route::get('/api/conversation/{conversationId}/sync-message-statuses', [ConversationController::class, 'syncMessageStatuses'])->name('api.conversation.sync-message-statuses');
        Route::post('/api/conversation/{conversationId}/mark-read', [ConversationController::class, 'markAsRead'])->name('api.conversation.mark-read');
        Route::delete('/api/messages/{messageId}/delete', [ConversationController::class, 'deleteMessage'])->name('api.messages.delete');
        Route::post('/api/conversation/{conversationId}/assign-to-me', [ConversationController::class, 'assignToMe'])->name('api.conversation.assign-to-me');
        Route::post('/api/conversation/{conversationId}/archive', [ConversationController::class, 'archive'])->name('api.conversation.archive');
        Route::post('/api/conversation/{conversationId}/unarchive', [ConversationController::class, 'unarchive'])->name('api.conversation.unarchive');
        Route::get('/api/conversation/{conversationId}/assignment-status', [ConversationController::class, 'checkAssignmentStatus'])->name('api.conversation.assignment-status');
        Route::get('/api/conversation/{conversationId}/update', [ConversationController::class, 'getConversationUpdate'])->name('api.conversation.update');
        Route::get('/api/agents', [ConversationController::class, 'getAgentsList'])->name('api.agents.list');
        Route::get('/api/filtered-agents', [ConversationController::class, 'getFilteredAgentsList'])->name('api.filtered-agents.list');
        Route::post('/api/conversation/{conversationId}/assign-to-agent', [ConversationController::class, 'assignToAgent'])->name('api.conversation.assign-to-agent');

        // NEW: Multiple agent assignment routes
        Route::post('/api/conversation/{conversationId}/assign-owner', [ConversationController::class, 'assignOwner'])->name('api.conversation.assign-owner');
        Route::post('/api/conversation/{conversationId}/add-assistant', [ConversationController::class, 'addAssistant'])->name('api.conversation.add-assistant');
        Route::post('/api/conversation/{conversationId}/remove-assistant', [ConversationController::class, 'removeAssistant'])->name('api.conversation.remove-assistant');
        Route::post('/api/conversation/{conversationId}/transfer-ownership', [ConversationController::class, 'transferOwnership'])->name('api.conversation.transfer-ownership');
        Route::get('/api/conversation/{conversationId}/assignments', [ConversationController::class, 'getConversationAssignments'])->name('api.conversation.assignments');
        Route::get('/api/conversation/{conversationId}/assignable-agents', [ConversationController::class, 'getAssignableAgents'])->name('api.conversation.assignable-agents');
        Route::get('/api/conversation/{conversationId}/group-participants', [ConversationController::class, 'getGroupParticipants'])->name('api.conversation.group-participants');
        Route::get('/api/conversation/{conversationId}/org-membership', [ConversationController::class, 'getOrgMembership'])->name('api.conversation.org-membership');

        Route::post('/api/conversation/{conversationId}/update-priority', [ConversationController::class, 'updatePriority'])->name('api.conversation.update-priority');
        Route::post('/api/conversation/{conversationId}/toggle-pin', [ConversationController::class, 'togglePin'])->name('api.conversation.toggle-pin');
        Route::post('/api/conversation/{conversationId}/toggle-favorite', [ConversationController::class, 'toggleFavorite'])->name('api.conversation.toggle-favorite');

        // Tag management routes
        Route::get('/api/tags', [ConversationController::class, 'getTags'])->name('api.tags.list');
        Route::get('/api/conversation/{conversationId}/tags', [ConversationController::class, 'getConversationTags'])->name('api.conversation.tags');
        Route::post('/api/conversation/{conversationId}/assign-tags', [ConversationController::class, 'assignTags'])->name('api.conversation.assign-tags');
        Route::delete('/api/conversation/{conversationId}/tag/{tagId}', [ConversationController::class, 'removeTag'])->name('api.conversation.remove-tag');

        // Label management routes for conversation interface
        Route::get('/api/conversation/{conversationId}/labels', [ConversationController::class, 'getConversationLabels'])->name('api.conversation.labels');

        // Bulk operations routes
        Route::post('/api/conversations/bulk/archive', [\App\Http\Controllers\BulkConversationController::class, 'bulkArchive'])->name('api.conversations.bulk.archive');
        Route::post('/api/conversations/bulk/unarchive', [\App\Http\Controllers\BulkConversationController::class, 'bulkUnarchive'])->name('api.conversations.bulk.unarchive');
        Route::post('/api/conversations/bulk/assign-tags', [\App\Http\Controllers\BulkConversationController::class, 'bulkAssignTags'])->name('api.conversations.bulk.assign-tags');
        Route::post('/api/conversations/bulk/assign-labels', [\App\Http\Controllers\BulkConversationController::class, 'bulkAssignLabels'])->name('api.conversations.bulk.assign-labels');
        Route::post('/api/conversations/bulk/mark-read', [\App\Http\Controllers\BulkConversationController::class, 'bulkMarkAsRead'])->name('api.conversations.bulk.mark-read');

        // Global AI toggle
        Route::post('/api/toggle-global-ai', [ConversationController::class, 'toggleGlobalAI'])->name('api.toggle-global-ai');
        Route::get('/api/global-ai-state', [ConversationController::class, 'getGlobalAIState'])->name('api.global-ai-state');

        // Global search - Hybrid search Tier 2
        Route::get('/api/search', [ConversationController::class, 'globalSearch'])->name('api.global-search');

        // Channel preferences
        Route::get('/api/channel-preferences', [ConversationController::class, 'getChannelPreferences'])->name('api.channel-preferences.get');
        Route::post('/api/channel-preferences', [ConversationController::class, 'saveChannelPreferences'])->name('api.channel-preferences.save');
        Route::get('/api/companies-with-channels', [ConversationController::class, 'getCompaniesWithChannels'])->name('api.companies-with-channels');

        Route::get('/conversation/{conversation}', [ConversationController::class, 'conversation'])->name('show');
        Route::post('/api/periskope/create-group', [PeriskopeWebhookController::class, 'createGroup'])->name('api.periskope.create-group');
    });

    // Route::post('/conversations/api/conversation/{conversation}/typing', function (\App\Models\Conversation $conversation) {
    //     request()->validate(['typing' => 'required|boolean']);
    //     event(new \App\Events\ConversationTyping($conversation->id, auth()->id(), auth()->user()->name, request('typing')));
    //     return response()->json(['ok' => true]);
    // })->middleware('auth');
    Route::post('/conversations/api/conversation/{conversation}/group/add-participant', [App\Http\Controllers\ConversationController::class, 'addGroupParticipant'])
    ->name('conversations.api.conversation.add-participant')
    ->middleware('auth');

    Route::post('/conversations/api/conversation/{conversation}/group/remove-participant', [App\Http\Controllers\ConversationController::class, 'removeGroupParticipant'])
    ->name('conversations.api.conversation.remove-participant')
    ->middleware('auth');

    Route::post('/conversations/api/conversation/{conversation}/group/promote-admin', [App\Http\Controllers\ConversationController::class, 'promoteGroupAdmin'])
    ->name('conversations.api.conversation.promote-admin')
    ->middleware('auth');

    Route::post('/conversations/api/conversation/{conversation}/group/demote-admin', [App\Http\Controllers\ConversationController::class, 'demoteGroupAdmin'])
    ->name('conversations.api.conversation.demote-admin')
    ->middleware('auth');

    Route::post('/conversations/api/conversation/{conversation}/group/validate-participant', [App\Http\Controllers\ConversationController::class, 'validateGroupParticipant'])
    ->name('conversations.api.conversation.validate-participant')
    ->middleware('auth');
    // Route::post('/conversations/api/conversation/{conversation}/group/remove-participant', [ConversationController::class, 'removeGroupParticipant'])->middleware('auth');

    // Notification routes
    Route::prefix('notifications')->name('notifications.')->middleware('auth')->group(function () {
        // Page view
        Route::get('/', [\App\Http\Controllers\NotificationController::class, 'page'])->name('index');

        // API endpoints
        Route::get('/api/unread-count', [\App\Http\Controllers\NotificationController::class, 'getUnreadCount'])->name('api.unread-count');
        Route::get('/api/latest', [\App\Http\Controllers\NotificationController::class, 'getLatest'])->name('api.latest');
        Route::get('/api/all', [\App\Http\Controllers\NotificationController::class, 'index'])->name('api.all');
        Route::post('/api/{id}/mark-as-read', [\App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('api.mark-as-read');
        Route::post('/api/mark-all-as-read', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('api.mark-all-as-read');
        Route::post('/api/register-push-token', [\App\Http\Controllers\NotificationController::class, 'registerPushToken'])->name('api.register-push-token');
    });

    // API route to get current user
    Route::get('/api/user', function () {
        $user = auth()->user();
        $user->load('roles'); // Load roles relationship

        // Add chat permissions for JavaScript checks
        $chatPermissions = [
            'can_view_all' => $user->can('chat view all') || $user->can('chat view unassigned') || $user->can('chat discuss') || $user->can('chat assignment') || $user->can('chat transfer ownership'),
            'can_view_unassigned' => $user->can('chat view unassigned'),
            'can_discuss' => $user->can('chat discuss') || $user->can('chat assignment') || $user->can('chat transfer ownership'),
            'can_assign' => $user->can('chat assignment') || $user->can('chat transfer ownership'),
            'can_transfer_ownership' => $user->can('chat transfer ownership'),
            'is_super_admin' => $user->isSuperAdmin(),
        ];

        $userData = $user->toArray();
        $userData['chat_permissions'] = $chatPermissions;

        return response()->json($userData);
    })->middleware('auth');

    // Session check route for monitoring session expiry
    Route::get('/check-session', function () {
        return response()->json([
            'sessionExpired' => !auth()->check(),
        ]);
    })->middleware('web');




    // CRM Resource Routes
    // Route::prefix('crm')->name('crm.')->middleware(['permission:view dashboard'])->group(function () {
        Route::prefix('crm')->name('crm.')->group(function () {
        // Clients
        Route::get('clients', [ClientController::class, 'index'])->name('clients.index')->middleware('permission:view clients');
        Route::get('clients/create', [ClientController::class, 'create'])->name('clients.create')->middleware('permission:create clients');
        Route::post('clients', [ClientController::class, 'store'])->name('clients.store')->middleware('permission:create clients');
        Route::get('clients/{client}', [ClientController::class, 'show'])->name('clients.show')->middleware('permission:view clients');
        Route::get('clients/{client}/edit', [ClientController::class, 'edit'])->name('clients.edit')->middleware('permission:edit clients');
        Route::put('clients/{client}', [ClientController::class, 'update'])->name('clients.update')->middleware('permission:edit clients');
        Route::delete('clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy')->middleware('permission:delete clients');
        Route::post('clients/{client}/archive', [ClientController::class, 'archive'])->name('clients.archive')->middleware('permission:edit clients');
        Route::post('clients/{client}/toggle-ai', [ClientController::class, 'toggleAi'])->name('clients.toggle-ai')->middleware('permission:edit clients');
        Route::post('clients/{client}/toggle-ai-followup', [ClientController::class, 'toggleAiFollowup'])->name('clients.toggle-ai-followup')->middleware('permission:edit clients');
        Route::get('clients-ajax', [ClientController::class, 'getClients'])->name('clients.ajax')->middleware('permission:view clients');
        Route::get('clients/export', [ClientController::class, 'export'])->name('clients.export');
        Route::post('clients/sync', [ClientController::class, 'sync'])->name('clients.sync');
        Route::post('clients/test-api', [ClientController::class, 'testApi'])->name('clients.test-api');
        Route::post('clients/test-sync', [ClientController::class, 'testChatwootSync'])->name('clients.test-sync');
        Route::post('clients/clear-cache', [ClientController::class, 'clearAuthCache'])->name('clients.clear-cache');
        Route::post('clients/diagnose', [ClientController::class, 'diagnose'])->name('clients.diagnose');

        // Send Message functionality
        Route::get('clients/api/periskope_clients', [ClientController::class, 'getPeriskopeClientsList'])->name('clients.api.list');

        Route::get('clients/api/list', [ClientController::class, 'getClientsList'])->name('clients.api.list')->middleware('permission:view clients');
        Route::get('clients/{client}/whatsapp-channels', [ClientController::class, 'getWhatsAppChannels'])->name('clients.whatsapp-channels')->middleware('permission:view clients');
        Route::get('channels/{channel}/whatsapp-templates', [ClientController::class, 'getWhatsAppTemplates'])->name('channels.whatsapp-templates')->middleware('permission:view clients');
        Route::post('clients/send-message', [ClientController::class, 'sendMessageToClient'])->name('clients.send-message')->middleware('permission:view clients');

        // Leads
        Route::get('leads', [LeadController::class, 'index'])->name('leads.index')->middleware('permission:view leads');
        Route::get('leads/create', [LeadController::class, 'create'])->name('leads.create')->middleware('permission:create leads');
        Route::post('leads', [LeadController::class, 'store'])->name('leads.store')->middleware('permission:create leads');
        Route::get('leads/{lead}', [LeadController::class, 'show'])->name('leads.show')->middleware('permission:view leads');
        Route::get('leads/{lead}/edit', [LeadController::class, 'edit'])->name('leads.edit')->middleware('permission:edit leads');
        Route::put('leads/{lead}', [LeadController::class, 'update'])->name('leads.update')->middleware('permission:edit leads');
        Route::delete('leads/{lead}', [LeadController::class, 'destroy'])->name('leads.destroy')->middleware('permission:delete leads');
        Route::get('leads-ajax', [LeadController::class, 'getLeads'])->name('leads.ajax')->middleware('permission:view leads');

        // Sources
        Route::get('sources', [SourceController::class, 'index'])->name('sources.index')->middleware('permission:view sources');
        Route::get('sources/create', [SourceController::class, 'create'])->name('sources.create')->middleware('permission:create sources');
        Route::post('sources', [SourceController::class, 'store'])->name('sources.store')->middleware('permission:create sources');
        Route::get('sources/{source}', [SourceController::class, 'show'])->name('sources.show')->middleware('permission:view sources');
        Route::get('sources/{source}/edit', [SourceController::class, 'edit'])->name('sources.edit')->middleware('permission:edit sources');
        Route::put('sources/{source}', [SourceController::class, 'update'])->name('sources.update')->middleware('permission:edit sources');
        Route::delete('sources/{source}', [SourceController::class, 'destroy'])->name('sources.destroy')->middleware('permission:delete sources');
        Route::get('sources-ajax', [SourceController::class, 'getSources'])->name('sources.ajax')->middleware('permission:view sources');
        Route::patch('sources/{source}/toggle-status', [SourceController::class, 'toggleStatus'])->name('sources.toggle-status')->middleware('permission:edit sources');

        // Meetings
        Route::get('meetings', [MeetingController::class, 'index'])->name('meetings.index')->middleware('permission:view meetings');
        Route::get('meetings/create', [MeetingController::class, 'create'])->name('meetings.create')->middleware('permission:create meetings');
        Route::post('meetings', [MeetingController::class, 'store'])->name('meetings.store')->middleware('permission:create meetings');
        Route::get('meetings/{meeting}', [MeetingController::class, 'show'])->name('meetings.show')->middleware('permission:view meetings');
        Route::get('meetings/{meeting}/edit', [MeetingController::class, 'edit'])->name('meetings.edit')->middleware('permission:edit meetings');
        Route::put('meetings/{meeting}', [MeetingController::class, 'update'])->name('meetings.update')->middleware('permission:edit meetings');
        Route::delete('meetings/{meeting}', [MeetingController::class, 'destroy'])->name('meetings.destroy')->middleware('permission:delete meetings');
        Route::get('meetings-ajax', [MeetingController::class, 'getMeetings'])->name('meetings.ajax')->middleware('permission:view meetings');
        Route::patch('meetings/{meeting}/update-status', [MeetingController::class, 'updateStatus'])->name('meetings.update-status')->middleware('permission:edit meetings');
        Route::get('meetings-upcoming', [MeetingController::class, 'upcoming'])->name('meetings.upcoming')->middleware('permission:view meetings');

        // Attachments
        Route::get('attachments', [AttachmentController::class, 'index'])->name('attachments.index');
        Route::get('attachments/create', [AttachmentController::class, 'create'])->name('attachments.create');
        Route::post('attachments', [AttachmentController::class, 'store'])->name('attachments.store');
        Route::get('attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
        Route::get('attachments/{attachment}/edit', [AttachmentController::class, 'edit'])->name('attachments.edit');
        Route::put('attachments/{attachment}', [AttachmentController::class, 'update'])->name('attachments.update');
        Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');
        Route::get('attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');
        Route::post('attachments/upload-entity', [AttachmentController::class, 'uploadForEntity'])->name('attachments.upload-entity');
        Route::get('attachments/get-entity', [AttachmentController::class, 'getAttachmentsForEntity'])->name('attachments.get-entity');
        Route::patch('attachments/{attachment}/toggle-public', [AttachmentController::class, 'togglePublic'])->name('attachments.toggle-public');

        // Follow-ups Management
        Route::get('follow-ups', [FollowUpController::class, 'index'])->name('follow-ups.index')->middleware('permission:view follow-ups');
        Route::get('follow-ups/create', [FollowUpController::class, 'create'])->name('follow-ups.create')->middleware('permission:create follow-ups');
        Route::post('follow-ups', [FollowUpController::class, 'store'])->name('follow-ups.store')->middleware('permission:create follow-ups');
        Route::get('follow-ups/{followUp}', [FollowUpController::class, 'show'])->name('follow-ups.show')->middleware('permission:view follow-ups');
        Route::get('follow-ups/{followUp}/edit', [FollowUpController::class, 'edit'])->name('follow-ups.edit')->middleware('permission:edit follow-ups');
        Route::put('follow-ups/{followUp}', [FollowUpController::class, 'update'])->name('follow-ups.update')->middleware('permission:edit follow-ups');
        Route::delete('follow-ups/{followUp}', [FollowUpController::class, 'destroy'])->name('follow-ups.destroy')->middleware('permission:delete follow-ups');

        // Business Hours Management
        Route::get('business-hours', [BusinessHoursController::class, 'index'])->name('business-hours.index')->middleware('permission:view business-hours');
        Route::get('business-hours/create', [BusinessHoursController::class, 'create'])->name('business-hours.create')->middleware('permission:create business-hours');
        Route::post('business-hours', [BusinessHoursController::class, 'store'])->name('business-hours.store')->middleware('permission:create business-hours');
        Route::get('business-hours/{businessHours}', [BusinessHoursController::class, 'show'])->name('business-hours.show')->middleware('permission:view business-hours');
        Route::get('business-hours/{businessHours}/edit', [BusinessHoursController::class, 'edit'])->name('business-hours.edit')->middleware('permission:edit business-hours');
        Route::put('business-hours/{businessHours}', [BusinessHoursController::class, 'update'])->name('business-hours.update')->middleware('permission:edit business-hours');
        Route::delete('business-hours/{businessHours}', [BusinessHoursController::class, 'destroy'])->name('business-hours.destroy')->middleware('permission:delete business-hours');

        // Follow-up Times Management
        Route::get('follow-up-times', [FollowUpTimeController::class, 'index'])->name('follow-up-times.index')->middleware('permission:view follow-up-times');
        Route::get('follow-up-times/create', [FollowUpTimeController::class, 'create'])->name('follow-up-times.create')->middleware('permission:create follow-up-times');
        Route::post('follow-up-times', [FollowUpTimeController::class, 'store'])->name('follow-up-times.store')->middleware('permission:create follow-up-times');
        Route::get('follow-up-times/{followUpTime}', [FollowUpTimeController::class, 'show'])->name('follow-up-times.show')->middleware('permission:view follow-up-times');
        Route::get('follow-up-times/{followUpTime}/edit', [FollowUpTimeController::class, 'edit'])->name('follow-up-times.edit')->middleware('permission:edit follow-up-times');
        Route::put('follow-up-times/{followUpTime}', [FollowUpTimeController::class, 'update'])->name('follow-up-times.update')->middleware('permission:edit follow-up-times');
        Route::delete('follow-up-times/{followUpTime}', [FollowUpTimeController::class, 'destroy'])->name('follow-up-times.destroy')->middleware('permission:delete follow-up-times');

        // Tags Management (No permission required - all users can manage tags)
        Route::get('tags', [TagController::class, 'index'])->name('tags.index');
        Route::get('tags/create', [TagController::class, 'create'])->name('tags.create');
        Route::post('tags', [TagController::class, 'store'])->name('tags.store');
        Route::get('tags/{tag}', [TagController::class, 'show'])->name('tags.show');
        Route::get('tags/{tag}/edit', [TagController::class, 'edit'])->name('tags.edit');
        Route::put('tags/{tag}', [TagController::class, 'update'])->name('tags.update');
        Route::delete('tags/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');
        Route::post('tags/{tag}/toggle-status', [TagController::class, 'toggleStatus'])->name('tags.toggle-status');

        // Labels Management (No permission required - all users can manage labels)
        Route::get('labels', [LabelController::class, 'index'])->name('labels.index');
        Route::get('labels/create', [LabelController::class, 'create'])->name('labels.create');
        Route::post('labels', [LabelController::class, 'store'])->name('labels.store');
        Route::get('labels/{label}', [LabelController::class, 'show'])->name('labels.show');
        Route::get('labels/{label}/edit', [LabelController::class, 'edit'])->name('labels.edit');
        Route::put('labels/{label}', [LabelController::class, 'update'])->name('labels.update');
        Route::delete('labels/{label}', [LabelController::class, 'destroy'])->name('labels.destroy');
        Route::post('labels/{label}/toggle-status', [LabelController::class, 'toggleStatus'])->name('labels.toggle-status');

        // Label API routes for conversation interface
        Route::get('labels/api/for-conversation', [LabelController::class, 'getForConversation'])->name('labels.api.for-conversation');
        Route::post('labels/api/assign', [LabelController::class, 'assignToConversation'])->name('labels.api.assign');
        Route::post('labels/api/remove', [LabelController::class, 'removeFromConversation'])->name('labels.api.remove');

        // Automated Follow-ups Management
        Route::get('automated-followups', [AutomatedFollowUpController::class, 'dashboard'])->name('automated-followups.dashboard')->middleware('permission:view follow-ups');

        // Follow-up History Management
        Route::get('follow-up-history', [\App\Http\Controllers\Admin\FollowUpHistoryController::class, 'index'])->name('follow-up-history.index')->middleware('permission:view follow-ups');
        Route::get('follow-up-history/data', [\App\Http\Controllers\Admin\FollowUpHistoryController::class, 'getData'])->name('follow-up-history.data')->middleware('permission:view follow-ups');
        Route::get('follow-up-history/stats', [\App\Http\Controllers\Admin\FollowUpHistoryController::class, 'statsData'])->name('follow-up-history.stats')->middleware('permission:view follow-ups');
        Route::get('follow-up-history/{followUpHistory}', [\App\Http\Controllers\Admin\FollowUpHistoryController::class, 'show'])->name('follow-up-history.show')->middleware('permission:view follow-ups');
        Route::get('follow-up-history/client/{client}', [\App\Http\Controllers\Admin\FollowUpHistoryController::class, 'getClientHistory'])->name('follow-up-history.client')->middleware('permission:view follow-ups');
        Route::get('follow-up-history/export/csv', [\App\Http\Controllers\Admin\FollowUpHistoryController::class, 'export'])->name('follow-up-history.export')->middleware('permission:view follow-ups');

        // Custom Follow-up Templates Management
        Route::get('custom-followup-templates', [CustomFollowupTemplateController::class, 'index'])->name('custom-followup-templates.index')->middleware('permission:view follow-ups');
        Route::get('custom-followup-templates/create', [CustomFollowupTemplateController::class, 'create'])->name('custom-followup-templates.create')->middleware('permission:create follow-ups');
        Route::post('custom-followup-templates', [CustomFollowupTemplateController::class, 'store'])->name('custom-followup-templates.store')->middleware('permission:create follow-ups');
        Route::get('custom-followup-templates/{customFollowupTemplate}', [CustomFollowupTemplateController::class, 'show'])->name('custom-followup-templates.show')->middleware('permission:view follow-ups');
        Route::get('custom-followup-templates/{customFollowupTemplate}/edit', [CustomFollowupTemplateController::class, 'edit'])->name('custom-followup-templates.edit')->middleware('permission:edit follow-ups');
        Route::put('custom-followup-templates/{customFollowupTemplate}', [CustomFollowupTemplateController::class, 'update'])->name('custom-followup-templates.update')->middleware('permission:edit follow-ups');
        Route::delete('custom-followup-templates/{customFollowupTemplate}', [CustomFollowupTemplateController::class, 'destroy'])->name('custom-followup-templates.destroy')->middleware('permission:delete follow-ups');
        Route::post('custom-followup-templates/{customFollowupTemplate}/toggle-status', [CustomFollowupTemplateController::class, 'toggleStatus'])->name('custom-followup-templates.toggle-status')->middleware('permission:edit follow-ups');
        Route::get('custom-followup-templates-data', [CustomFollowupTemplateController::class, 'getData'])->name('custom-followup-templates.data')->middleware('permission:view follow-ups');

        // WhatsApp Templates Management
        Route::get('whatsapp-templates', [WhatsappTemplateController::class, 'index'])->name('whatsapp-templates.index')->middleware('permission:view follow-ups');
        Route::get('whatsapp-templates/create', [WhatsappTemplateController::class, 'create'])->name('whatsapp-templates.create')->middleware('permission:create follow-ups');
        Route::get('whatsapp-templates/assign-followups', [WhatsappTemplateController::class, 'assignFollowUps'])->name('whatsapp-templates.assign-followups')->middleware('permission:edit follow-ups');
        Route::post('whatsapp-templates/assign-followups', [WhatsappTemplateController::class, 'updateFollowUps'])->name('whatsapp-templates.update-followups')->middleware('permission:edit follow-ups');
        Route::get('whatsapp-templates/{template}', [WhatsappTemplateController::class, 'show'])->name('whatsapp-templates.show')->middleware('permission:view follow-ups');
        Route::delete('whatsapp-templates/{template}', [WhatsappTemplateController::class, 'destroy'])->name('whatsapp-templates.destroy')->middleware('permission:delete follow-ups');
        Route::post('whatsapp-templates/sync', [WhatsappTemplateController::class, 'sync'])->name('whatsapp-templates.sync')->middleware('permission:edit follow-ups');

        // WhatsApp Templates AJAX Routes
        Route::get('whatsapp-templates/inbox/{inbox}/templates', [WhatsappTemplateController::class, 'getTemplatesForInbox'])->name('whatsapp-templates.inbox-templates')->middleware('permission:view follow-ups');
        Route::get('whatsapp-templates/api/{template}', [WhatsappTemplateController::class, 'getTemplate'])->name('whatsapp-templates.api')->middleware('permission:view follow-ups');
        Route::get('whatsapp-templates/api/category/all', [WhatsappTemplateController::class, 'getByCategory'])->name('whatsapp-templates.by-category')->middleware('permission:view follow-ups');
        Route::post('whatsapp-templates/preview', [WhatsappTemplateController::class, 'previewTemplate'])->name('whatsapp-templates.preview')->middleware('permission:view follow-ups');

        // User management (Permission-based: any role with user permissions can access)
        Route::resource('users', UserController::class)->middleware('users.permission');
        Route::get('profile', [UserController::class, 'profile'])->name('users.profile');
        Route::post('update-profile', [UserController::class, 'updateProfile'])->name('users.update-profile');
        Route::get('change-password', [UserController::class, 'changePassword'])->name('users.change-password');
        Route::post('update-password', [UserController::class, 'updatePassword'])->name('users.update-password');
        Route::post('users/{user}/set-password', [UserController::class, 'setPassword'])->name('users.set-password')->middleware('permission:edit users');
        Route::patch('users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status')->middleware('permission:edit users');

        // User Access API for Admin creating agents (NEW: Department-based channel access system)
        Route::prefix('api/user-access')->name('api.user-access.')->middleware('users.permission')->group(function () {
            Route::get('/admin-data', [App\Http\Controllers\SuperAdmin\UserAccessController::class, 'getAdminAccessData'])->name('admin-data');
            Route::post('/assignable-channels', [App\Http\Controllers\SuperAdmin\UserAccessController::class, 'getAssignableChannels'])->name('assignable-channels');
            Route::get('/companies', [App\Http\Controllers\SuperAdmin\UserAccessController::class, 'getCompanies'])->name('companies');
            Route::post('/departments-by-companies', [App\Http\Controllers\SuperAdmin\UserAccessController::class, 'getDepartmentsByCompanies'])->name('departments-by-companies');
            Route::post('/channels-by-departments', [App\Http\Controllers\SuperAdmin\UserAccessController::class, 'getChannelsByDepartments'])->name('channels-by-departments');
        });
    });

    // HubSpot-style CRM module
    Route::prefix('crm/hubspot')->name('crm.hubspot.')->middleware([
        'permission:view crm contacts|view crm companies|view crm deals|view crm tickets|view crm calls|view crm tasks|view crm notes|view crm mail|manage crm settings'
    ])->group(function () {
        Route::get('/', [HubspotDashboardController::class, 'index'])->name('index');
        Route::get('/settings', [HubspotSettingsController::class, 'index'])
            ->middleware('permission:manage crm settings')
            ->name('settings.index');
        Route::prefix('settings')->name('settings.options.')
            ->middleware('permission:manage crm settings')
            ->group(function () {
                Route::get('{optionType}', [App\Http\Controllers\Crm\Hubspot\DropdownOptionsController::class, 'index'])->name('index');
                Route::get('{optionType}/create', [App\Http\Controllers\Crm\Hubspot\DropdownOptionsController::class, 'create'])->name('create');
                Route::post('{optionType}', [App\Http\Controllers\Crm\Hubspot\DropdownOptionsController::class, 'store'])->name('store');
                Route::get('{optionType}/{optionId}/edit', [App\Http\Controllers\Crm\Hubspot\DropdownOptionsController::class, 'edit'])->name('edit');
                Route::put('{optionType}/{optionId}', [App\Http\Controllers\Crm\Hubspot\DropdownOptionsController::class, 'update'])->name('update');
                Route::delete('{optionType}/{optionId}', [App\Http\Controllers\Crm\Hubspot\DropdownOptionsController::class, 'destroy'])->name('destroy');
            });
        Route::get('contacts/{contact}/activities', [HubspotContactsController::class, 'activities'])
            ->name('contacts.activities');
        Route::resource('contacts', HubspotContactsController::class);
        Route::resource('companies', HubspotCompaniesController::class);
        Route::resource('deals', HubspotDealsController::class);
        Route::resource('tickets', HubspotTicketsController::class);
        Route::resource('calls', HubspotCallsController::class);
        Route::resource('tasks', HubspotTasksController::class);
        Route::resource('notes', HubspotNotesController::class);
        Route::post('mail/{thread}/messages', [HubspotMailController::class, 'storeMessage'])->name('mail.messages.store');
        Route::delete('mail/{thread}/messages/{message}', [HubspotMailController::class, 'destroyMessage'])->name('mail.messages.destroy');
        Route::resource('mail', HubspotMailController::class);
    });

});

// Super Admin routes (protected by super_admin role)
Route::middleware(['auth', 'role:super_admin'])->prefix('super-admin')->name('super-admin.')->group(function () {

    // Dashboard
    Route::get('/', DashboardController::class)->name('dashboard');

    // Periskope Account Management
    Route::resource('periskope-accounts', App\Http\Controllers\SuperAdmin\PeriskopeAccountController::class);

    // User Management
    Route::get('/users', [App\Http\Controllers\SuperAdmin\UserManagementController::class, 'index'])->name('users.index');
    Route::get('/users/create-admin', [App\Http\Controllers\SuperAdmin\UserManagementController::class, 'createAdmin'])->name('users.create-admin');
    Route::post('/users/store-admin', [App\Http\Controllers\SuperAdmin\UserManagementController::class, 'storeAdmin'])->name('users.store-admin');
    Route::get('/users/{admin}/create-agent', [App\Http\Controllers\SuperAdmin\UserManagementController::class, 'createAgent'])->name('users.create-agent');
    Route::post('/users/{admin}/store-agent', [App\Http\Controllers\SuperAdmin\UserManagementController::class, 'storeAgent'])->name('users.store-agent');
    Route::get('/users/{user}/edit', [App\Http\Controllers\SuperAdmin\UserManagementController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [App\Http\Controllers\SuperAdmin\UserManagementController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/revoke-admin', [App\Http\Controllers\SuperAdmin\UserManagementController::class, 'revokeAdmin'])->name('users.revoke-admin');
    Route::get('/users/{admin}/reassign-agents', [App\Http\Controllers\SuperAdmin\UserManagementController::class, 'reassignAgents'])->name('users.reassign-agents');
    Route::post('/users/{admin}/process-reassignment', [App\Http\Controllers\SuperAdmin\UserManagementController::class, 'processReassignment'])->name('users.process-reassignment');

    // Channel Management (CRUD, sync, and access control)
    Route::prefix('channels')->name('channels.')->group(function () {
        // Core channel management routes (create/store removed)
        Route::get('/', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'index'])->name('index');
        Route::get('/create-telegram', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'createTelegram'])->name('create-telegram');
        Route::post('/store-telegram', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'storeTelegram'])->name('store-telegram');
        Route::get('/{channel}', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'show'])->name('show');
        Route::get('/{channel}/edit', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'edit'])->name('edit');
        Route::put('/{channel}', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'update'])->name('update');
        Route::delete('/{channel}', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'destroy'])->name('destroy');

        // Channel sync and access management
        Route::post('/sync', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'sync'])->name('sync');
        Route::get('/{channel}/manage-access', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'manageAccess'])->name('manage-access');
        Route::post('/{channel}/grant-access', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'grantAccess'])->name('grant-access');
        Route::post('/{channel}/revoke-access', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'revokeAccess'])->name('revoke-access');
    });

    // Chatwoot Configuration
    Route::get('/chatwoot-config', [App\Http\Controllers\SuperAdmin\ChatwootConfigController::class, 'index'])->name('chatwoot-config.index');
    Route::get('/chatwoot-config/create', [App\Http\Controllers\SuperAdmin\ChatwootConfigController::class, 'create'])->name('chatwoot-config.create');
    Route::post('/chatwoot-config', [App\Http\Controllers\SuperAdmin\ChatwootConfigController::class, 'store'])->name('chatwoot-config.store');
    Route::get('/chatwoot-config/{chatwootConfig}/edit', [App\Http\Controllers\SuperAdmin\ChatwootConfigController::class, 'edit'])->name('chatwoot-config.edit');
    Route::put('/chatwoot-config/{chatwootConfig}', [App\Http\Controllers\SuperAdmin\ChatwootConfigController::class, 'update'])->name('chatwoot-config.update');
    Route::post('/chatwoot-config/{chatwootConfig}/test', [App\Http\Controllers\SuperAdmin\ChatwootConfigController::class, 'test'])->name('chatwoot-config.test');
    Route::delete('/chatwoot-config/{chatwootConfig}', [App\Http\Controllers\SuperAdmin\ChatwootConfigController::class, 'destroy'])->name('chatwoot-config.destroy');

    // Top Management
    Route::resource('top-management', App\Http\Controllers\TopManagementController::class)->parameters([
        'top-management' => 'topManagement'
    ]);
    Route::post('/top-management/{topManagement}/toggle-status', [App\Http\Controllers\TopManagementController::class, 'toggleStatus'])->name('top-management.toggle-status');

    // Company Management
    Route::resource('companies', App\Http\Controllers\SuperAdmin\CompanyController::class);
    Route::post('/companies/{id}/restore', [App\Http\Controllers\SuperAdmin\CompanyController::class, 'restore'])->name('companies.restore');
    Route::delete('/companies/{id}/force-delete', [App\Http\Controllers\SuperAdmin\CompanyController::class, 'forceDelete'])->name('companies.force-delete');

    // Department Management
    Route::resource('departments', App\Http\Controllers\SuperAdmin\DepartmentController::class);
    Route::post('/departments/{id}/restore', [App\Http\Controllers\SuperAdmin\DepartmentController::class, 'restore'])->name('departments.restore');
    Route::delete('/departments/{id}/force-delete', [App\Http\Controllers\SuperAdmin\DepartmentController::class, 'forceDelete'])->name('departments.force-delete');

    // Department Channel Management (NEW: Department-based channel access system)
    Route::get('/departments/{department}/channels', [App\Http\Controllers\SuperAdmin\UserAccessController::class, 'getChannelsForDepartment'])->name('departments.channels');
    Route::post('/departments/{department}/channels', [App\Http\Controllers\SuperAdmin\UserAccessController::class, 'updateDepartmentChannels'])->name('departments.update-channels');

    // User Access API endpoints (NEW: For cascading dropdowns)
    Route::prefix('api/user-access')->name('api.user-access.')->group(function () {
        Route::get('/companies', [App\Http\Controllers\SuperAdmin\UserAccessController::class, 'getCompanies'])->name('companies');
        Route::post('/departments-by-companies', [App\Http\Controllers\SuperAdmin\UserAccessController::class, 'getDepartmentsByCompanies'])->name('departments-by-companies');
        Route::post('/channels-by-departments', [App\Http\Controllers\SuperAdmin\UserAccessController::class, 'getChannelsByDepartments'])->name('channels-by-departments');
        Route::get('/user/{user}', [App\Http\Controllers\SuperAdmin\UserAccessController::class, 'getUserAccessData'])->name('user');
        Route::post('/assignable-channels', [App\Http\Controllers\SuperAdmin\UserAccessController::class, 'getAssignableChannels'])->name('assignable-channels');
    });
});

// AI Logs Management (Accessible by anyone with 'view ai logs' permission)
Route::middleware(['auth', 'permission:view ai logs'])->prefix('super-admin')->name('super-admin.')->group(function () {
    Route::get('/ai-logs', [App\Http\Controllers\SuperAdmin\AiLogController::class, 'index'])->name('ai-logs.index');
});

// ============================================================================
// Permission-Based Management Routes (Accessible by anyone with appropriate permissions)
// These routes allow non-super_admin users to access management features based on permissions
// ============================================================================

// Permission-Based Management Routes
Route::middleware(['auth', 'check.user.status'])->prefix('manage')->name('manage.')->group(function () {

    // ===== DEPARTMENTS =====
    // Create routes MUST come before parameterized routes
    Route::middleware(['permission:create departments'])->group(function () {
        Route::get('/departments/create', [App\Http\Controllers\SuperAdmin\DepartmentController::class, 'create'])->name('departments.create');
        Route::post('/departments', [App\Http\Controllers\SuperAdmin\DepartmentController::class, 'store'])->name('departments.store');
    });
    Route::middleware(['permission:view departments'])->group(function () {
        Route::get('/departments', [App\Http\Controllers\SuperAdmin\DepartmentController::class, 'index'])->name('departments.index');
        Route::get('/departments/{department}', [App\Http\Controllers\SuperAdmin\DepartmentController::class, 'show'])->name('departments.show');
    });
    Route::middleware(['permission:edit departments'])->group(function () {
        Route::get('/departments/{department}/edit', [App\Http\Controllers\SuperAdmin\DepartmentController::class, 'edit'])->name('departments.edit');
        Route::put('/departments/{department}', [App\Http\Controllers\SuperAdmin\DepartmentController::class, 'update'])->name('departments.update');
    });
    Route::middleware(['permission:delete departments'])->group(function () {
        Route::delete('/departments/{department}', [App\Http\Controllers\SuperAdmin\DepartmentController::class, 'destroy'])->name('departments.destroy');
        Route::post('/departments/{id}/restore', [App\Http\Controllers\SuperAdmin\DepartmentController::class, 'restore'])->name('departments.restore');
        Route::delete('/departments/{id}/force-delete', [App\Http\Controllers\SuperAdmin\DepartmentController::class, 'forceDelete'])->name('departments.force-delete');
    });

    // ===== COMPANIES =====
    Route::middleware(['permission:create companies'])->group(function () {
        Route::get('/companies/create', [App\Http\Controllers\SuperAdmin\CompanyController::class, 'create'])->name('companies.create');
        Route::post('/companies', [App\Http\Controllers\SuperAdmin\CompanyController::class, 'store'])->name('companies.store');
    });
    Route::middleware(['permission:view companies'])->group(function () {
        Route::get('/companies', [App\Http\Controllers\SuperAdmin\CompanyController::class, 'index'])->name('companies.index');
        Route::get('/companies/{company}', [App\Http\Controllers\SuperAdmin\CompanyController::class, 'show'])->name('companies.show');
    });
    Route::middleware(['permission:edit companies'])->group(function () {
        Route::get('/companies/{company}/edit', [App\Http\Controllers\SuperAdmin\CompanyController::class, 'edit'])->name('companies.edit');
        Route::put('/companies/{company}', [App\Http\Controllers\SuperAdmin\CompanyController::class, 'update'])->name('companies.update');
    });
    Route::middleware(['permission:delete companies'])->group(function () {
        Route::delete('/companies/{company}', [App\Http\Controllers\SuperAdmin\CompanyController::class, 'destroy'])->name('companies.destroy');
        Route::post('/companies/{id}/restore', [App\Http\Controllers\SuperAdmin\CompanyController::class, 'restore'])->name('companies.restore');
        Route::delete('/companies/{id}/force-delete', [App\Http\Controllers\SuperAdmin\CompanyController::class, 'forceDelete'])->name('companies.force-delete');
    });

    // ===== CHANNELS =====
    Route::middleware(['permission:create channels'])->group(function () {
        Route::get('/channels/create', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'create'])->name('channels.create');
        Route::post('/channels', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'store'])->name('channels.store');
        // Telegram channel creation
        Route::get('/channels/create-telegram', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'createTelegram'])->name('channels.create-telegram');
        Route::post('/channels/store-telegram', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'storeTelegram'])->name('channels.store-telegram');
    });
    Route::middleware(['permission:view channels'])->group(function () {
        Route::get('/channels', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'index'])->name('channels.index');
        Route::get('/channels/{channel}', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'show'])->name('channels.show');
    });
    Route::middleware(['permission:edit channels'])->group(function () {
        Route::get('/channels/{channel}/edit', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'edit'])->name('channels.edit');
        Route::put('/channels/{channel}', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'update'])->name('channels.update');
    });
    Route::middleware(['permission:delete channels'])->group(function () {
        Route::delete('/channels/{channel}', [App\Http\Controllers\SuperAdmin\ChannelController::class, 'destroy'])->name('channels.destroy');
    });
});

// ============================================================================
// Activity Logs Routes (Permission-Based)
// ============================================================================
Route::middleware(['auth', 'check.user.status'])->prefix('activity-logs')->name('activity-logs.')->group(function () {

    // Module-specific activity log routes
    Route::get('/users', [App\Http\Controllers\ActivityLogController::class, 'index'])
        ->defaults('module', 'users')
        ->name('users.index');

    Route::get('/departments', [App\Http\Controllers\ActivityLogController::class, 'index'])
        ->defaults('module', 'departments')
        ->name('departments.index');

    Route::get('/companies', [App\Http\Controllers\ActivityLogController::class, 'index'])
        ->defaults('module', 'companies')
        ->name('companies.index');

    Route::get('/tags', [App\Http\Controllers\ActivityLogController::class, 'index'])
        ->defaults('module', 'tags')
        ->name('tags.index');

    Route::get('/labels', [App\Http\Controllers\ActivityLogController::class, 'index'])
        ->defaults('module', 'labels')
        ->name('labels.index');

    Route::get('/roles', [App\Http\Controllers\ActivityLogController::class, 'index'])
        ->defaults('module', 'roles')
        ->name('roles.index');

    Route::get('/clients', [App\Http\Controllers\ActivityLogController::class, 'index'])
        ->defaults('module', 'clients')
        ->name('clients.index');

    Route::get('/meetings', [App\Http\Controllers\ActivityLogController::class, 'index'])
        ->defaults('module', 'meetings')
        ->name('meetings.index');

    Route::get('/channels', [App\Http\Controllers\ActivityLogController::class, 'index'])
        ->defaults('module', 'channels')
        ->name('channels.index');

    Route::get('/conversations', [App\Http\Controllers\ActivityLogController::class, 'index'])
        ->defaults('module', 'conversations')
        ->name('conversations.index');

    // Detail view
    Route::get('/show/{activityLog}', [App\Http\Controllers\ActivityLogController::class, 'show'])
        ->name('show');

    // Export routes
    Route::get('/{module}/export/csv', [App\Http\Controllers\ActivityLogController::class, 'exportCsv'])
        ->name('export.csv');

    Route::get('/{module}/export/pdf', [App\Http\Controllers\ActivityLogController::class, 'exportPdf'])
        ->name('export.pdf');

    // Cleanup route
    Route::post('/cleanup', [App\Http\Controllers\ActivityLogController::class, 'cleanup'])
        ->name('cleanup');
});

// ============================================================================
// WhatsApp Direct (Evolution API) Routes - Protected by auth middleware
// ============================================================================
Route::middleware(['auth', 'check.user.status'])->prefix('whatsapp')->name('whatsapp.')->group(function () {
    // Main chat page
    Route::get('/chat', [App\Http\Controllers\WhatsAppChatController::class, 'index'])->name('chat');

    // API endpoints for conversations
    Route::get('/api/conversations', [App\Http\Controllers\WhatsAppChatController::class, 'getConversations'])->name('api.conversations');
    Route::get('/api/conversations/{id}', [App\Http\Controllers\WhatsAppChatController::class, 'getConversation'])->name('api.conversation');
    Route::post('/api/conversations/{id}/send', [App\Http\Controllers\WhatsAppChatController::class, 'sendMessage'])->name('api.send-message');
    Route::post('/api/conversations/{id}/send-media', [App\Http\Controllers\WhatsAppChatController::class, 'sendMedia'])->name('api.send-media');
    Route::patch('/api/conversations/{id}/status', [App\Http\Controllers\WhatsAppChatController::class, 'updateStatus'])->name('api.update-status');
    Route::patch('/api/conversations/{id}/assign', [App\Http\Controllers\WhatsAppChatController::class, 'assignTo'])->name('api.assign');
    Route::delete('/api/conversations/{id}', [App\Http\Controllers\WhatsAppChatController::class, 'deleteConversation'])->name('api.delete');

    // Instance management
    Route::get('/api/instance/status', [App\Http\Controllers\WhatsAppChatController::class, 'getInstanceStatus'])->name('api.instance-status');
    Route::get('/api/instance/qr-code', [App\Http\Controllers\WhatsAppChatController::class, 'getQRCode'])->name('api.qr-code');
});

// ============================================================================
// Evolution API Webhook moved to routes/api.php (no CSRF protection needed)
// ============================================================================

// ============================================================================
// Session Expiry Routes
// ============================================================================
// Logout route for session expiry (available in all environments)
require __DIR__ . '/session-expiry-logout.php';
