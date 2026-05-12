<?php

namespace App\Models;

use App\Services\LeadIdService;
use App\Traits\LogsActivity;
use App\Traits\UsesChatwootConfiguration;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\General;

use function Laravel\Prompts\select;

class Conversation extends Model
{
    use HasFactory, UsesChatwootConfiguration, LogsActivity;

    /**
     * Activity Log Configuration
     */
    public static function getActivityLogModule(): string
    {
        return 'conversations';
    }

    public function getActivityLogName(): string
    {
        $leadId = $this->client?->lead_id ?? '';
        $contactName = $this->contact_display_name ?? '';

        if ($leadId && $contactName) {
            return "{$leadId} | {$contactName}";
        }

        return $contactName ?: "Conversation #{$this->id}";
    }

    public static function getExcludedLogFields(): array
    {
        return [
            'updated_at',
            'created_at',
            'chatwoot_created_at',
            'chatwoot_updated_at',
            'last_activity_at',
            'metadata',
            'greeting_sent_at',
        ];
    }

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'channel_id',
        'chatwoot_id',
        'integration_source',
        'integration_id',
        'remote_jid',
        'contact_phone',
        'contact_display_name',
        'contact_profile_url',
        'inbox_id',
        'display_id',
        'status',
        'priority',
        'channel_name',
        'channel_type',
        'instance_name',
        'instance_id',
        'clients_id',
        'user_id',
        'owner_id',
        'assigned_agents_count',
        'chatwoot_created_at',
        'chatwoot_updated_at',
        'last_activity_at',
        'greeting_sent_at',
        'metadata',
        'created_by',
        'updated_by',
        'is_pinned',
        'pinned_at',
        'pinned_by',
        'is_favorite',
        // Group chat fields
        'is_group_chat',
        'group_id',
        'group_name',
        'group_created_by',
        'group_created_at',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'chatwoot_created_at' => 'datetime',
        'chatwoot_updated_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'greeting_sent_at' => 'datetime',
        'pinned_at' => 'datetime',
        'metadata' => 'array',
        'is_pinned' => 'boolean',
        'is_favorite' => 'boolean',
        'assigned_agents_count' => 'integer',
        // Group chat casts
        'is_group_chat' => 'boolean',
        'group_created_at' => 'datetime',
    ];

    /**
     * Get the messages for this conversation.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * Get the user assigned to this conversation.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the owner of this conversation (primary responsible agent)
     * NEW: Multiple agent assignment system
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * Get all assigned agents (owner + assistants) via pivot table
     * NEW: Multiple agent assignment system
     */
    public function assignedAgents(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_assignments', 'conversation_id', 'user_id')
            ->withPivot('role', 'assigned_by', 'assigned_at')
            ->withTimestamps();
    }

    /**
     * Get only assistants (excludes owner)
     * NEW: Multiple agent assignment system
     */
    public function assistants(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->assignedAgents()->wherePivot('role', 'assistant');
    }


    /**
     * Get the user who created this conversation record.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated this conversation record.
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get the user who pinned this conversation.
     */
    public function pinnedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pinned_by');
    }

    /**
     * Get the client associated with this conversation.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'clients_id');
    }

    /**
     * Get the channel associated with this conversation.
     */
    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class, 'channel_id');
    }

    /**
     * Get the tags associated with this conversation.
     */
    public function tags(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'conversation_tag')
            ->withPivot('assigned_by', 'notes')
            ->withTimestamps();
    }

    /**
     * Get the labels associated with this conversation.
     */
    public function labels(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Label::class, 'conversation_label')
            ->withPivot('assigned_by', 'assigned_at')
            ->withTimestamps();
    }

    /**
     * Get all group participants for this conversation.
     */
    public function groupParticipants(): HasMany
    {
        return $this->hasMany(GroupParticipant::class);
    }

    /**
     * Get only active group participants.
     */
    public function activeGroupParticipants(): HasMany
    {
        return $this->hasMany(GroupParticipant::class)->where('is_active', true)->where('status', 'active');
    }

    /**
     * Get pending group participants.
     */
    public function pendingGroupParticipants(): HasMany
    {
        return $this->hasMany(GroupParticipant::class)->where('is_active', true)->where('status', 'pending');
    }

    /**
     * Get group admins.
     */
    public function groupAdmins(): HasMany
    {
        return $this->hasMany(GroupParticipant::class)
            ->where('is_admin', true)
            ->where('is_active', true);
    }

    /**
     * Scope for group chats.
     */
    public function scopeGroupChats($query)
    {
        return $query->where('is_group_chat', true);
    }

    /**
     * Scope for 1-to-1 chats.
     */
    public function scopeOneToOne($query)
    {
        return $query->where('is_group_chat', false);
    }

    /**
     * Check if this conversation is a group chat.
     */
    public function isGroupChat(): bool
    {
        return $this->is_group_chat === true;
    }

    /**
     * Scope a query to only include conversations with a specific status.
     */
    public function scopeWithStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Get the n8n responses for this conversation.
     */
    public function n8nResponses(): HasMany
    {
        return $this->hasMany(N8nResponse::class);
    }

    /**
     * Scope a query to only include conversations from a specific inbox.
     */
    public function scopeFromInbox($query, $inboxId)
    {
        return $query->where('inbox_id', $inboxId);
    }

    /**
     * ==================================================================
     * MULTIPLE AGENT ASSIGNMENT HELPER METHODS
     * ==================================================================
     */

    /**
     * Check if user is assigned to this conversation (any role - owner or assistant)
     *
     * @param int $userId
     * @return bool
     */
    public function isAssignedTo(int $userId): bool
    {
        if ($this->owner_id === $userId || $this->user_id === $userId) {
            return true;
        }

        return $this->assignedAgents()->where('user_id', $userId)->exists();
    }

    /**
     * Check if user is the owner of this conversation
     *
     * @param int $userId
     * @return bool
     */
    public function isOwnedBy(int $userId): bool
    {
        return $this->owner_id === $userId;
    }

    /**
     * Check if user is an assistant on this conversation
     *
     * @param int $userId
     * @return bool
     */
    public function hasAssistant(int $userId): bool
    {
        return $this->assistants()->where('user_id', $userId)->exists();
    }

    /**
     * Get user's role in this conversation
     *
     * @param int $userId
     * @return string|null 'owner', 'assistant', or null if not assigned
     */
    public function getUserRole(int $userId): ?string
    {
        if ($this->owner_id === $userId || $this->user_id === $userId) {
            return 'owner';
        }

        $assignment = $this->assignedAgents()
            ->where('user_id', $userId)
            ->first();

        return $assignment?->pivot->role;
    }

    /**
     * Get all user IDs assigned to this conversation (owner + assistants)
     *
     * @return array
     */
    public function getAssignedUserIds(): array
    {
        return collect([$this->owner_id, $this->user_id])
            ->merge($this->assignedAgents()->pluck('user_id')->toArray())
            ->filter()
            ->unique()
            ->values()
            ->toArray();
    }

    /**
     * Get assistant IDs only (excludes owner)
     *
     * @return array
     */
    public function getAssistantIds(): array
    {
        return $this->assistants()->pluck('user_id')->toArray();
    }

    /**
     * Check if conversation is unassigned (has no owner or assistants)
     *
     * @return bool
     */
    public function isUnassigned(): bool
    {
        return $this->owner_id === null
            && $this->user_id === null
            && !$this->assignedAgents()->exists();
    }

    /**
     * Get count of all assigned agents (owner + assistants)
     *
     * @return int
     */
    public function getAssignedAgentsCount(): int
    {
        // Use cached count if available
        return $this->assigned_agents_count ?? $this->assignedAgents()->count();
    }

    /**
     * Scope a query to only include conversations from a specific channel.
     */
    public function scopeFromChannel($query, $channelName)
    {
        return $query->where('channel_name', $channelName);
    }

    /**
     * Scope a query to only include conversations assigned to a specific user.
     */
    public function scopeAssignedTo($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope a query to only include conversations with a specific priority.
     */
    public function scopeWithPriority($query, $priority)
    {
        return $query->where('priority', $priority);
    }

    /**
     * Scope a query to only include pinned conversations.
     */
    public function scopePinned($query)
    {
        return $query->where('is_pinned', true);
    }

    /**
     * Scope a query to order conversations with pinned ones first.
     */
    public function scopeOrderByPinned($query)
    {
        return $query->orderByRaw('is_pinned DESC, is_favorite DESC, pinned_at DESC, last_activity_at DESC');
    }

    /**
     * Scope a query to only include conversations with unread messages.
     * Shows ALL conversations with unread messages regardless of assignment.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeWithUnreadMessages($query)
    {
        return $query->whereHas('messages', function ($q) {
            $q->where('message_type', 'incoming')
              ->where('sender_type', 'contact')
              ->where('mark_as_read', false);
        });
    }

    /**
     * Get the latest message for this conversation.
     */
    // public function latestMessage()
    // {
    //     return $this->hasOne(Message::class)->whereNull('deleted_at')->latest();
    // }

    /**
     * Get the message count for this conversation.
     */
    public function getMessageCountAttribute()
    {
        return $this->messages()->count();
    }

    /**
     * Get the unread message count for this conversation.
     * Returns ALL unread messages visible to everyone.
     */
    public function getUnreadCountAttribute()
    {
        // If the unreadcountRelationship relation is loaded, return the aggregate count
        if ($this->relationLoaded('unreadcountRelationship')) {
            return $this->getRelation('unreadcountRelationship')->aggregate ?? 0;
        }

        // Check if unread_count attribute exists (from withCount)
        if (array_key_exists('unread_count', $this->attributes)) {
            return $this->attributes['unread_count'];
        }

        return $this->getUnreadCount();
    }

    /**
     * Relationship to fetch unread count efficiently via eager loading
     * Renamed to avoid triggering accessor logic during relationship resolution
     */
    public function unreadcountRelationship()
    {
        return $this->hasOne(Message::class)
            ->selectRaw('conversation_id, count(*) as aggregate')
            ->where('message_type', 'incoming')
            ->where('sender_type', 'contact')
            ->where('mark_as_read', false)
            ->whereNull('deleted_at')
            ->groupBy('conversation_id');
    }

    /**
     * Get unread count for this conversation.
     * Returns ALL unread incoming messages from contacts.
     *
     * @return int
     */
    public function getUnreadCount()
    {
        return Message::where('conversation_id', $this->id)
            ->where('message_type', 'incoming')
            ->where('sender_type', 'contact')
            ->where('mark_as_read', false)
            ->whereNull('deleted_at')
            ->count();
    }

    /**
     * Mark all unread messages in this conversation as read.
     * When any user opens a conversation, ALL unread messages are marked as read (visible to everyone).
     *
     * @param int $userId The user who is marking messages as read
     * @return int Number of messages marked as read
     */
    public function markAsReadForUser($userId)
    {
        return Message::where('conversation_id', $this->id)
            ->where('message_type', 'incoming')
            ->where('sender_type', 'contact')
            ->where('mark_as_read', false)
            ->update([
                'mark_as_read' => true,
                'read_at' => now(),
                'read_by_user_id' => $userId
            ]);
    }

    /**
     * Check if the conversation is active (has recent activity).
     */
    public function getIsActiveAttribute()
    {
        if (!$this->last_activity_at) {
            return false;
        }

        return $this->last_activity_at->isAfter(now()->subDays(7));
    }

    /**
     * Get the status badge HTML.
     */
    public function getStatusBadgeAttribute()
    {
        $statusColors = [
            'open' => 'success',
            'resolved' => 'secondary',
            'pending' => 'warning',
            'snoozed' => 'info',
        ];

        $color = $statusColors[$this->status] ?? 'dark';
        $status = ucfirst($this->status);

        return "<span class='badge badge-{$color}'>{$status}</span>";
    }

    /**
     * Get the priority badge HTML.
     */
    public function getPriorityBadgeAttribute()
    {
        if (!$this->priority) {
            return '';
        }

        $priorityColors = [
            'urgent' => 'danger',
            'high' => 'warning',
            'medium' => 'info',
            'low' => 'secondary',
        ];

        $color = $priorityColors[$this->priority] ?? 'dark';
        $priority = ucfirst($this->priority);

        return "<span class='badge badge-{$color}'>{$priority}</span>";
    }

    /**
     * Get follow-ups for this conversation.
     */
    public function followUps()
    {
        return $this->hasMany(FollowUp::class);
    }

    /**
     * Create or update conversation from Chatwoot webhook data
     */
    public static function createOrUpdateFromWebhook(array $conversationData, ?array $payload = null): self
    {
        // Find the corresponding channel by inbox_id
        $channelId = null;
        if (isset($conversationData['inbox_id'])) {
            $channel = Channel::where('chatwoot_inbox_id', $conversationData['inbox_id'])->first();
            if ($channel) {
                $channelId = $channel->id;
            }
        }

        // Check if conversation already exists
        $existingConversation = self::where('chatwoot_id', $conversationData['id'])->first();

        // Prepare data for update/create
        $data = [
            'channel_id' => $channelId,
            'integration_source' => 'chatwoot',
            'integration_id' => isset($conversationData['id']) ? (string) $conversationData['id'] : null,
            'inbox_id' => $conversationData['inbox_id'] ?? 0,
            'display_id' => $conversationData['display_id'] ?? $conversationData['id'],
            'status' => $conversationData['status'] ?? 'open',
            'priority' => $conversationData['priority'] ?? null,
            'channel_name' => self::extractChannelName($conversationData, $payload),
            'channel_type' => self::extractChannelType($conversationData, $payload),
            'clients_id' => self::extractClientId($conversationData),
            'contact_phone' => $conversationData['meta']['sender']['phone_number'] ?? null,
            'contact_display_name' => self::extractContactName($conversationData),
            'chatwoot_created_at' => isset($conversationData['created_at']) ?
                \Carbon\Carbon::parse($conversationData['created_at'])->utc() : null,
            'chatwoot_updated_at' => isset($conversationData['updated_at']) ?
                \Carbon\Carbon::parse($conversationData['updated_at'])->utc() : null,
            'last_activity_at' => isset($conversationData['last_activity_at']) ?
                \Carbon\Carbon::parse($conversationData['last_activity_at'])->utc() : now(),
        ];

        // IMPORTANT: Only set user_id for NEW conversations (leave as unassigned - null)
        // For existing conversations, keep the current assignment unchanged
        if (!$existingConversation) {
            // New conversation - set as unassigned (null)
            $data['user_id'] = null;

            Log::info('Creating new unassigned conversation from Chatwoot', [
                'chatwoot_id' => $conversationData['id'],
                'contact' => self::extractContactName($conversationData),
                'channel' => $data['channel_name']
            ]);
        } else {
            Log::info('Updating existing conversation - keeping current assignment', [
                'chatwoot_id' => $conversationData['id'],
                'current_user_id' => $existingConversation->user_id,
                'assigned_to' => $existingConversation->user ? $existingConversation->user->name : 'Unassigned'
            ]);
        }

        return self::updateOrCreate(
            ['chatwoot_id' => $conversationData['id']],
            $data
        );
    }

    /**
     * Create or update conversation from external integrations (Periskope, WhatsApp Direct, etc.)
     */
    public static function createOrUpdateFromIntegration(array $conversationData, Channel $channel, string $source): self
    {
        $integrationId = $conversationData['integration_id'] ?? $conversationData['id'] ?? null;
        if (!$integrationId) {
            throw new \InvalidArgumentException('Missing integration_id for external conversation sync.');
        }

        $lookup = [
            'channel_id' => $channel->id,
            'integration_source' => $source,
            'integration_id' => (string) $integrationId,
        ];

        $existingConversation = self::where($lookup)->first();

        $isGroupChat = $conversationData['is_group_chat'] ?? false;
        $existingMetadata = $existingConversation?->metadata ?? [];
        $incomingMetadata = $conversationData['metadata'] ?? [];
        $mergedMetadata = array_merge($existingMetadata, $incomingMetadata);

        if (
            $source === 'telegram'
            && $isGroupChat
            && array_key_exists('telegram_deleted_from_app', $incomingMetadata)
            && $incomingMetadata['telegram_deleted_from_app'] === false
        ) {
            unset(
                $mergedMetadata['telegram_deleted_at'],
                $mergedMetadata['telegram_deleted_status'],
                $mergedMetadata['telegram_deleted_notice']
            );

            if (($mergedMetadata['archived_reason'] ?? null) === 'telegram_group_deleted') {
                unset($mergedMetadata['archived_reason']);
            }

            if (($mergedMetadata['archived_via'] ?? null) === 'telegram_webhook') {
                unset($mergedMetadata['archived_via']);
            }
        }

        $data = [
            'channel_id' => $channel->id,
            'integration_source' => $source,
            'integration_id' => (string) $integrationId,
            'inbox_id' => $conversationData['inbox_id'] ?? $channel->chatwoot_inbox_id ?? null,
            'display_id' => $conversationData['display_id'] ?? (string) $integrationId,
            'status' => $conversationData['status'] ?? 'open',
            'priority' => $conversationData['priority'] ?? null,
            'channel_name' => $conversationData['channel_name'] ?? $channel->name,
            'channel_type' => $conversationData['channel_type'] ?? $conversationData['channel'] ?? 'Channel::Api',
            'contact_phone' => $conversationData['contact_phone']
                ?? ($existingConversation->contact_phone ?? null),
            'contact_display_name' => $conversationData['contact_display_name']
                ?? $conversationData['contact_name']
                ?? ($existingConversation->contact_display_name ?? null),
            'contact_profile_url' => $conversationData['contact_profile_url']
                ?? ($existingConversation->contact_profile_url ?? null),
            'chatwoot_created_at' => isset($conversationData['created_at']) ?
                \Carbon\Carbon::parse($conversationData['created_at'])->utc() : null,
            'chatwoot_updated_at' => isset($conversationData['updated_at']) ?
                \Carbon\Carbon::parse($conversationData['updated_at'])->utc() : null,
            'last_activity_at' => isset($conversationData['last_activity_at']) ?
                \Carbon\Carbon::parse($conversationData['last_activity_at'])->utc() : now(),
            'metadata' => !empty($mergedMetadata) ? $mergedMetadata : null,
            // Group chat fields
            'is_group_chat' => $isGroupChat,
            'group_id' => $conversationData['group_id']
                ?? ($existingConversation->group_id ?? null),
            'group_name' => $conversationData['group_name']
                ?? ($existingConversation->group_name ?? null),
            'group_created_by' => $conversationData['group_created_by']
                ?? ($existingConversation->group_created_by ?? null),
            'group_created_at' => isset($conversationData['group_created_at'])
                ? \Carbon\Carbon::parse($conversationData['group_created_at'])->utc()
                : ($existingConversation->group_created_at ?? null),
        ];

        // For group chats, clients_id must be null (no single client association)
        // For 1-to-1 chats, set clients_id from conversationData or preserve existing
        if ($isGroupChat) {
            $data['clients_id'] = null;
        } else {
            if (!empty($conversationData['clients_id'])) {
                $data['clients_id'] = $conversationData['clients_id'];
            } elseif ($existingConversation && $existingConversation->clients_id) {
                $data['clients_id'] = $existingConversation->clients_id;
            }
        }

        return self::updateOrCreate($lookup, $data);
    }

    /**
     * Ensure conversation exists, create if missing
     */
    public static function ensureExists(array $conversationData): self
    {
        $conversation = self::where('chatwoot_id', $conversationData['id'])->first();
        $channelId = null;
        if (isset($conversationData['inbox_id'])) {
            $channel = Channel::where('chatwoot_inbox_id', $conversationData['inbox_id'])->first();
            if ($channel) {
                $channelId = $channel->id;
            }
        }
        if (!$conversation) {
            $conversation = self::create([
                'channel_id' => $channelId,
                'chatwoot_id' => $conversationData['id'],
                'integration_source' => 'chatwoot',
                'integration_id' => isset($conversationData['id']) ? (string) $conversationData['id'] : null,
                'inbox_id' => $conversationData['inbox_id'] ?? 0,
                'display_id' => $conversationData['id'],
                'status' => $conversationData['status'] ?? 'open',
                'priority' => null,
                'channel_name' => self::extractChannelName($conversationData),
                'channel_type' => self::extractChannelType($conversationData),
                'clients_id' => self::extractClientId($conversationData),
                'contact_phone' => $conversationData['meta']['sender']['phone_number'] ?? null,
                'contact_display_name' => self::extractContactName($conversationData),
                'user_id' => null, // Always create new conversations as unassigned
                'chatwoot_created_at' => now(),
                'chatwoot_updated_at' => now(),
                'last_activity_at' => now(),
            ]);

            Log::info('Ensured new conversation exists - created as unassigned', [
                'chatwoot_id' => $conversationData['id'],
                'contact' => self::extractContactName($conversationData)
            ]);
        }

        return $conversation;
    }

    /**
     * Update conversation's last activity
     */
    public function updateLastActivity($timestamp = null): bool
    {
        $lastActivity = $timestamp ?
            \Carbon\Carbon::parse($timestamp)->utc() :
            now();

        return $this->update(['last_activity_at' => $lastActivity]);
    }

    /**
     * Extract channel name from conversation data
     */
    protected static function extractChannelName(array $conversationData, ?array $payload = null): string
    {
        // Try from meta inbox first
        if (isset($conversationData['meta']['inbox']['name'])) {
            return $conversationData['meta']['inbox']['name'];
        }

        // Try from inbox name
        if (isset($conversationData['inbox']['name'])) {
            return $conversationData['inbox']['name'];
        }

        // Try from payload
        if ($payload && isset($payload['inbox']['name'])) {
            return $payload['inbox']['name'];
        }

        // Try to map from channel type
        $channelType = $conversationData['channel'] ??
                      $conversationData['meta']['channel'] ??
                      'unknown';

        return self::mapChannelTypeToName($channelType);
    }

    /**
     * Extract channel type from conversation data
     */
    protected static function extractChannelType(array $conversationData, ?array $payload = null): string
    {
        // Try different possible locations
        return $conversationData['channel'] ??
               $conversationData['meta']['channel'] ??
               ($payload['conversation']['channel'] ?? 'unknown');
    }

    /**
     * Extract contact name from conversation data
     */
    protected static function extractContactName(array $conversationData): ?string
    {
        // Try multiple possible locations for contact name in Chatwoot payload
        $possibleLocations = [
            $conversationData['meta']['sender']['name'] ?? null,
            $conversationData['contact']['name'] ?? null,
            $conversationData['sender']['name'] ?? null,
            $conversationData['meta']['contact']['name'] ?? null,
            $conversationData['contact_inbox']['contact']['name'] ?? null,
            $conversationData['additional_attributes']['contact_name'] ?? null,
        ];

        // Return the first non-empty name found
        foreach ($possibleLocations as $name) {
            if (!empty($name) && trim($name) !== '') {
                return trim($name);
            }
        }

        return null;
    }

    /**
     * Extract Chatwoot contact ID from conversation data
     */
    protected static function extractChatwootContactId(array $conversationData): ?int
    {
        // Try multiple possible locations for contact ID in Chatwoot payload
        $possibleLocations = [
            $conversationData['meta']['sender']['id'] ?? null,
            $conversationData['contact']['id'] ?? null,
            $conversationData['sender']['id'] ?? null,
            $conversationData['meta']['contact']['id'] ?? null,
            $conversationData['contact_inbox']['contact']['id'] ?? null,
        ];

        // Return the first valid ID found
        foreach ($possibleLocations as $id) {
            if (!empty($id) && is_numeric($id)) {
                return (int) $id;
            }
        }

        return null;
    }

    /**
     * Fetch contact data from Chatwoot API
     */
    protected static function fetchChatwootContactData(int $contactId): ?array
    {
        try {
            $instance = new static();
            $config = $instance->getChatwootConfig();

            if (!$config) {
                Log::warning('No valid Chatwoot configuration found for fetching contact data');
                return null;
            }

            $apiBaseUrl = $config->getApiBaseUrl();
            $token = $config->chatwoot_api_key;

            $url = $apiBaseUrl . "/contacts/{$contactId}";

            $response = Http::withHeaders([
                'api_access_token' => $token,
                'Content-Type' => 'application/json',
            ])->timeout(10)->get($url);

            if ($response->successful()) {
                $data = $response->json();
                return $data['payload'] ?? $data;
            } else {
                Log::warning('Failed to fetch contact from Chatwoot API', [
                    'contact_id' => $contactId,
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);
                return null;
            }
        } catch (\Exception $e) {
            Log::error('Error fetching contact from Chatwoot API: ' . $e->getMessage(), [
                'contact_id' => $contactId
            ]);
            return null;
        }
    }

    /**
     * Extract contact email from conversation data
     */
    protected static function extractContactEmail(array $conversationData): ?string
    {
        return $conversationData['meta']['sender']['email'] ??
               $conversationData['contact']['email'] ??
               null;
    }

    /**
     * Extract contact phone from conversation data
     */
    protected static function extractContactPhone(array $conversationData): ?string
    {
        return $conversationData['meta']['sender']['phone_number'] ??
               $conversationData['contact']['phone_number'] ??
               null;
    }

    /**
     * Extract contact avatar from conversation data
     */
    protected static function extractContactAvatar(array $conversationData): ?string
    {
        return $conversationData['meta']['sender']['avatar_url'] ??
               $conversationData['meta']['sender']['thumbnail'] ??
               $conversationData['contact']['avatar_url'] ??
               null;
    }

    /**
     * Extract assigned agent ID from conversation data
     */
    protected static function extractAssignedAgentId(array $conversationData): ?int
    {
        $agentId = $conversationData['meta']['assignee']['id'] ??
                   $conversationData['assignee']['id'] ??
                   null;

        if (!$agentId) {
            return null;
        }

        // Check if the agent exists in our users table
        $existingUser = \App\Models\User::find($agentId);
        if ($existingUser) {
            return $agentId;
        }

        // If agent doesn't exist, create a new user
        return self::createOrFindAgentUser($conversationData);
    }

    /**
     * Extract assigned agent name from conversation data
     */
    protected static function extractAssignedAgentName(array $conversationData): ?string
    {
        return $conversationData['meta']['assignee']['name'] ??
               $conversationData['assignee']['name'] ??
               null;
    }

    /**
     * Extract assigned agent email from conversation data
     */
    protected static function extractAssignedAgentEmail(array $conversationData): ?string
    {
        return $conversationData['meta']['assignee']['email'] ??
               $conversationData['assignee']['email'] ??
               null;
    }

    /**
     * Extract client ID from conversation data
     */
    protected static function extractClientId(array $conversationData): ?int
    {
        $contactEmail = self::extractContactEmail($conversationData);
        $contactPhone = self::extractContactPhone($conversationData);
        $contactName = self::extractContactName($conversationData);
        $chatwootContactId = self::extractChatwootContactId($conversationData);

        // Try to find client by chatwoot_id first (most reliable)
        if ($chatwootContactId) {
            $client = \App\Models\Client::where('chatwoot_id', $chatwootContactId)->first();
            if ($client) {
                // Update client with latest name if available and current name is generic
                if ($contactName && (str_contains($client->name, 'Client ') || str_contains($client->name, 'Contact #') || $client->name === 'Unknown Contact')) {
                    $names = self::parseContactName($contactName);
                    $client->update([
                        'name' => $contactName,
                        'first_name' => $names['first_name'],
                        'last_name' => $names['last_name'],
                    ]);
                    Log::info('Updated client name from conversation data', [
                        'client_id' => $client->id,
                        'old_name' => $client->name,
                        'new_name' => $contactName
                    ]);
                }
                // Ensure client has company_id and lead_id
                self::ensureClientHasCompanyAndLeadId($client, $conversationData);
                return $client->id;
            }
        }

        // Try to find client by email
        if ($contactEmail) {
            $client = \App\Models\Client::where('email', $contactEmail)->first();
            if ($client) {
                // Update chatwoot_id if missing and update name if better
                $updateData = [];
                if (!$client->chatwoot_id && $chatwootContactId) {
                    $updateData['chatwoot_id'] = $chatwootContactId;
                }
                if ($contactName && (str_contains($client->name, 'Client ') || str_contains($client->name, 'Contact #') || $client->name === 'Unknown Contact')) {
                    $names = self::parseContactName($contactName);
                    $updateData['name'] = $contactName;
                    $updateData['first_name'] = $names['first_name'];
                    $updateData['last_name'] = $names['last_name'];
                }
                if (!empty($updateData)) {
                    $client->update($updateData);
                }
                // Ensure client has company_id and lead_id
                self::ensureClientHasCompanyAndLeadId($client, $conversationData);
                return $client->id;
            }
        }

        // Try to find client by phone
        if ($contactPhone) {
            $client = \App\Models\Client::where('phone', $contactPhone)->first();
            if ($client) {
                // Update chatwoot_id if missing and update name if better
                $updateData = [];
                if (!$client->chatwoot_id && $chatwootContactId) {
                    $updateData['chatwoot_id'] = $chatwootContactId;
                }
                if ($contactName && (str_contains($client->name, 'Client ') || str_contains($client->name, 'Contact #') || $client->name === 'Unknown Contact')) {
                    $names = self::parseContactName($contactName);
                    $updateData['name'] = $contactName;
                    $updateData['first_name'] = $names['first_name'];
                    $updateData['last_name'] = $names['last_name'];
                }
                if (!empty($updateData)) {
                    $client->update($updateData);
                }
                // Ensure client has company_id and lead_id
                self::ensureClientHasCompanyAndLeadId($client, $conversationData);
                return $client->id;
            }

            // Also try cleaned phone number
            $cleanPhone = preg_replace('/[^0-9]/', '', $contactPhone);
            if ($cleanPhone) {
                $client = \App\Models\Client::where('phone', 'LIKE', '%' . $cleanPhone . '%')->first();
                if ($client) {
                    // Update chatwoot_id if missing and update name if better
                    $updateData = [];
                    if (!$client->chatwoot_id && $chatwootContactId) {
                        $updateData['chatwoot_id'] = $chatwootContactId;
                    }
                    if ($contactName && (str_contains($client->name, 'Client ') || str_contains($client->name, 'Contact #') || $client->name === 'Unknown Contact')) {
                        $names = self::parseContactName($contactName);
                        $updateData['name'] = $contactName;
                        $updateData['first_name'] = $names['first_name'];
                        $updateData['last_name'] = $names['last_name'];
                    }
                    if (!empty($updateData)) {
                        $client->update($updateData);
                    }
                    // Ensure client has company_id and lead_id
                    self::ensureClientHasCompanyAndLeadId($client, $conversationData);
                    return $client->id;
                }
            }
        }

        // If no client found, try to fetch real contact data from Chatwoot API
        $realContactData = null;
        if ($chatwootContactId) {
            try {
                $realContactData = self::fetchChatwootContactData($chatwootContactId);
                if ($realContactData && isset($realContactData['name']) && !empty($realContactData['name'])) {
                    $contactName = $realContactData['name'];
                    $contactEmail = $contactEmail ?: $realContactData['email'];
                    $contactPhone = $contactPhone ?: $realContactData['phone_number'];

                    Log::info('Fetched proper contact name from Chatwoot API', [
                        'chatwoot_contact_id' => $chatwootContactId,
                        'name' => $contactName,
                        'email' => $contactEmail
                    ]);
                }
            } catch (\Exception $e) {
                Log::warning('Failed to fetch contact data from Chatwoot API: ' . $e->getMessage());
            }
        }

        // If still no proper name and we have contact ID, try to use ClientSyncService
        if ((!$contactName || str_contains($contactName, 'Client ') || str_contains($contactName, 'Contact #')) && $chatwootContactId) {
            try {
                $clientSyncService = new \App\Services\ClientSyncService();

                // Create a mock contact data structure for the sync service
                $mockContactData = [
                    'id' => $chatwootContactId,
                    'name' => $contactName,
                    'email' => $contactEmail,
                    'phone_number' => $contactPhone,
                ];

                // Get inbox_id from conversation data to determine company_id
                $inboxId = isset($conversationData['inbox_id']) ? $conversationData['inbox_id'] : null;

                // Try to sync/create client using the service (it will fetch from API if needed)
                $syncedClient = $clientSyncService->syncClientFromChatwootData($mockContactData, $inboxId);

                if ($syncedClient && $syncedClient->name && !str_contains($syncedClient->name, 'Client ') && !str_contains($syncedClient->name, 'Contact #')) {
                    Log::info('Got proper name from ClientSyncService', [
                        'chatwoot_contact_id' => $chatwootContactId,
                        'synced_name' => $syncedClient->name
                    ]);
                    // Ensure client has company_id and lead_id (ClientSyncService should handle this, but ensure it)
                    self::ensureClientHasCompanyAndLeadId($syncedClient, $conversationData);
                    return $syncedClient->id;
                }
            } catch (\Exception $e) {
                Log::warning('Failed to sync client via ClientSyncService: ' . $e->getMessage());
            }
        }

        // If no client found, create one automatically
        if ($contactEmail || $contactPhone || $contactName || $chatwootContactId) {
            try {
                $names = self::parseContactName($contactName);

                // Generate email if not available
                $email = $contactEmail;
                // if (!$email) {
                //     if ($contactPhone) {
                //         $cleanPhone = preg_replace('/[^0-9]/', '', $contactPhone);
                //         $email = 'chatwoot_' . $cleanPhone . '@generated.local';
                //     } elseif ($chatwootContactId) {
                //         $email = 'chatwoot_contact_' . $chatwootContactId . '@generated.local';
                //     } else {
                //         $email = 'contact' . time() . '@chatwoot.generated';
                //     }
                // }

                // Get company_id, department_id, and lead_id from the channel using LeadIdService
                $companyId = null;
                $departmentId = null;
                $leadId = null;

                if (isset($conversationData['inbox_id'])) {
                    $channel = Channel::where('chatwoot_inbox_id', $conversationData['inbox_id'])->first();
                    if ($channel) {
                        $companyId = $channel->company_id;

                        // Use LeadIdService for dynamic lead ID generation
                        $leadIdService = new LeadIdService();
                        $departmentId = $leadIdService->getDepartmentIdFromChannel($channel);
                        $leadId = $leadIdService->generateLeadIdFromChannel($channel);
                    }
                }

                // Parse phone number to extract country code and phone
                $phoneResult = \App\Services\PhoneParser::parse($contactPhone);

                $client = \App\Models\Client::create([
                    'first_name' => $names['first_name'],
                    'last_name' => $names['last_name'],
                    'name' => $contactName ?: ($names['first_name'] . ' ' . $names['last_name']),
                    'email' => $email,
                    'phone' => $phoneResult['national_number'] ?? $phoneResult['phone'],
                    'country_code_id' => $phoneResult['country_code_id'],
                    'status' => 'active',
                    'client_type' => 'chatwoot',
                    'contact_type' => 'lead',
                    'is_ai_active' => General::getGlobalAIStatus(),
                    'ai_followup' => true,
                    'chatwoot_id' => $chatwootContactId,
                    'account_id' => (new static())->getChatwootAccountId() ?? 1,
                    'additional_attributes' => $realContactData['additional_attributes'] ?? [],
                    'custom_attributes' => $realContactData['custom_attributes'] ?? [],
                    'avatar_url' => $realContactData['thumbnail'] ?? $realContactData['avatar_url'] ?? null,
                    'notes' => 'Auto-created from Chatwoot conversation sync',
                    'company_id' => $companyId,
                    'department_id' => $departmentId,
                    'lead_id' => $leadId,
                ]);

                Log::info('Created client from conversation data with proper name', [
                    'client_id' => $client->id,
                    'name' => $client->name,
                    'chatwoot_id' => $chatwootContactId,
                    'email' => $client->email,
                    'company_id' => $companyId,
                    'department_id' => $departmentId,
                    'lead_id' => $leadId
                ]);

                return $client->id;
            } catch (\Exception $e) {
                Log::error('Error creating client from conversation data: ' . $e->getMessage());
            }
        }

        return null;
    }

    /**
     * Ensure client has company_id and lead_id
     * Checks conversation data (inbox_id -> channel -> company_id) and generates lead_id if missing
     */
    protected static function ensureClientHasCompanyAndLeadId(\App\Models\Client $client, array $conversationData): void
    {
        // If client already has lead_id, skip
        if ($client->lead_id) {
            return;
        }

        $leadIdService = new LeadIdService();
        $channel = null;
        $departmentId = null;

        // Try to get channel from inbox_id in conversation data
        if (isset($conversationData['inbox_id'])) {
            $channel = Channel::where('chatwoot_inbox_id', $conversationData['inbox_id'])->first();
        }

        // If still no channel, try to get from client's conversations
        if (!$channel) {
            $conversation = self::where('clients_id', $client->id)
                ->whereNotNull('channel_id')
                ->with('channel')
                ->latest('last_activity_at')
                ->first();

            if ($conversation && $conversation->channel) {
                $channel = $conversation->channel;
            }
        }

        // If we found a channel, get department and generate lead_id
        if ($channel) {
            $departmentId = $leadIdService->getDepartmentIdFromChannel($channel);
            $leadId = $leadIdService->generateLeadIdFromChannel($channel);

            $updateData = [];
            if (!$client->company_id && $channel->company_id) {
                $updateData['company_id'] = $channel->company_id;
            }
            if (!$client->department_id && $departmentId) {
                $updateData['department_id'] = $departmentId;
            }
            if (!$client->lead_id && $leadId) {
                $updateData['lead_id'] = $leadId;
            }

            if (!empty($updateData)) {
                $client->update($updateData);

                Log::info('Updated client with department_id and lead_id', [
                    'client_id' => $client->id,
                    'company_id' => $updateData['company_id'] ?? $client->company_id,
                    'department_id' => $updateData['department_id'] ?? $client->department_id,
                    'lead_id' => $updateData['lead_id'] ?? $client->lead_id,
                    'source' => isset($conversationData['inbox_id']) ? 'conversation_data' : 'existing_conversation',
                ]);
            }
        }
    }

    // Lead ID generation moved to LeadIdService for department-based generation

    /**
     * Parse contact name into first and last name
     */
    protected static function parseContactName(?string $fullName): array
    {
        if (empty($fullName)) {
            return ['first_name' => 'Unknown', 'last_name' => 'Contact'];
        }

        $nameParts = explode(' ', trim($fullName), 2);

        return [
            'first_name' => $nameParts[0] ?? 'Unknown',
            'last_name' => $nameParts[1] ?? 'Contact'
        ];
    }

    /**
     * Extract user ID from conversation data (from assigned agent)
     */
    protected static function extractUserId(array $conversationData): ?int
    {
        $agentId = $conversationData['meta']['assignee']['id'] ??
                   $conversationData['assignee']['id'] ??
                   null;

        if (!$agentId) {
            return null;
        }

        // Check if the agent exists in our users table
        $existingUser = \App\Models\User::find($agentId);
        if ($existingUser) {
            return $agentId;
        }

        // If agent doesn't exist, create a new user
        return self::createOrFindAgentUser($conversationData);
    }

    /**
     * Create or find agent user from conversation data
     */
    protected static function createOrFindAgentUser(array $conversationData): ?int
    {
        $agentName = self::extractAssignedAgentName($conversationData);
        $agentEmail = self::extractAssignedAgentEmail($conversationData);
        $originalAgentId = $conversationData['meta']['assignee']['id'] ??
                          $conversationData['assignee']['id'] ??
                          null;

        if (!$agentName && !$agentEmail) {
            return null;
        }

        // Try to find existing user by email first
        if ($agentEmail) {
            $existingUser = \App\Models\User::where('email', $agentEmail)->first();
            if ($existingUser) {
                return $existingUser->id;
            }
        }

        // Create new user
        $userData = [
            'name' => $agentName ?: 'Agent ' . ($originalAgentId ?: 'Unknown'),
            'email' => $agentEmail ?: 'agent' . ($originalAgentId ?: uniqid()) . '@example.com',
            'username' => 'agent_' . ($originalAgentId ?: uniqid()),
            'status' => 'active',
            'password' => Hash::make('password123'), // Default password
        ];

        try {
            $user = \App\Models\User::create($userData);

            // Assign agent role if it exists
            if (\Spatie\Permission\Models\Role::where('name', 'agent')->exists()) {
                $user->assignRole('agent');
            }

            Log::info('Created new agent user', [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'original_agent_id' => $originalAgentId
            ]);

            return $user->id;
        } catch (\Exception $e) {
            Log::error('Failed to create agent user', [
                'error' => $e->getMessage(),
                'agent_name' => $agentName,
                'agent_email' => $agentEmail,
                'original_agent_id' => $originalAgentId
            ]);
            return null;
        }
    }

    /**
     * Map channel type to human readable name
     */
    protected static function mapChannelTypeToName(string $channelType): string
    {
        $mapping = [
            'Channel::Whatsapp' => 'WhatsApp',
            'Channel::FacebookPage' => 'Facebook',
            'Channel::Telegram' => 'Telegram',
            'Channel::TwitterProfile' => 'Twitter',
            'Channel::Email' => 'Email',
            'Channel::Api' => 'API',
            'Channel::WebWidget' => 'Website Chat',
            'whatsapp' => 'WhatsApp',
            'facebook' => 'Facebook',
            'telegram' => 'Telegram',
            'twitter' => 'Twitter',
            'email' => 'Email',
            'api' => 'API',
            'web_widget' => 'Website Chat',
        ];

        return $mapping[$channelType] ?? 'Unknown Channel';
    }

    /**
     * Scope for conversations with recent activity
     */
    public function scopeRecentlyActive($query, int $days = 7)
    {
        return $query->where('last_activity_at', '>=', now()->subDays($days));
    }

    /**
     * Scope for conversations by contact
     */
    public function scopeByContact($query, string $contact)
    {
        return $query->whereHas('client', function($q) use ($contact) {
            $q->where('name', 'like', "%{$contact}%")
              ->orWhere('email', $contact)
              ->orWhere('phone', 'like', "%{$contact}%")
              ->orWhere('first_name', 'like', "%{$contact}%")
              ->orWhere('last_name', 'like', "%{$contact}%");
        });
    }

    /**
     * Check if conversation needs AI processing
     *
     * Logic (Option A - Auto-update approach):
     * Since Global AI toggle auto-updates all clients' is_ai_active,
     * we only need to check the client's is_ai_active status.
     *
     * Cases:
     * - Global AI OFF → All clients have is_ai_active = FALSE → No AI response
     * - Global AI ON → All clients have is_ai_active = TRUE → AI responds
     * - Individual toggle can override by changing specific client's is_ai_active
     */
    public function needsAiProcessing(): bool
    {
        // Check if there's a client with AI enabled for this conversation
        $client = $this->getAssociatedClient();
        return $client && $client->is_ai_active;
    }

    /**
     * Get associated client for this conversation
     */
    public function getAssociatedClient()
    {
        // Use the direct relationship
        return $this->client;
    }

    // last 24 hours messages summary for a specific conversation
    public static function generateAllTimeSummaryForConversation(Conversation $conversation)
    {
        $messages = $conversation->messages()->get();

        // If there are no messages, return early (to avoid null or empty summary)
        if ($messages->isEmpty()) {
            return [
                'conversation_id' => $conversation->id,
                'messages' => [],
            ];
        }

        $messagesSummary = collect($messages)
            ->pluck('content')
            ->implode("\n\n");

        return [
            'conversation_id' => $conversation->id,
            'messages' => $messagesSummary,
        ];
    }

    // last 24 hours messages summary for a specific conversation
    public static function generateLast24HoursSummaryForConversation(Conversation $conversation)
    {
        // Reason for null: the returned value is a string, not an array/object;
        // the code expects an array/object with keys when accessing $conversation['messages'] or similar.

        $messages = $conversation->messages()
            ->where('created_at', '>=', now()->subHours(24))
            ->get();

        // If there are no messages, return early (to avoid null or empty summary)
        if ($messages->isEmpty()) {
            return [
                'conversation_id' => $conversation->id,
                'messages' => [],
            ];
        }


        $messagesSummary = collect($messages)
            ->pluck('content')
            ->implode("\n\n");

        return [
            'conversation_id' => $conversation->id,
            'messages' => $messagesSummary,
        ];
    }
    // last 24 hours messages summary for all conversations`
    public static function generateLast24HoursSummary()
    {
        // get all conversations with messages in the last 24 hours and get the latest 24 hours messages for each conversation
        $conversations = self::whereHas('messages', function ($query) {
            $query->where('created_at', '>=', now()->subHours(24));
        })
        ->select(['id'])
        ->with(['messages' => function ($query) {
            $query->where('created_at', '>=', now()->subHours(24))
                  ->select(['id', 'content', 'sender_type', 'conversation_id']);
        }])->get()
        ->map(function ($conversation) {
            $type = $conversation->messages->first()->sender_type === 'contact' ? 'User' : 'AI';
            return [
                'id' => $conversation->id,
                'messages' => $conversation->messages->map(function ($message) use ($type) {
                    return "{$type}: {$message->content}";
                })->implode("\n\n")
            ];
        });
        return $conversations;
    }

    //last_activity_at human differ
    public static function getLastActivityAtHumanDiffer($conversation)
    {
        $lastActivity = $conversation->last_activity_at;

        if (!$lastActivity) {
            return '';
        }

        // Convert to IST timezone
        $ist = new \DateTimeZone('Asia/Kolkata');
        $now = now()->setTimezone($ist);
        $lastActivityIST = $lastActivity->copy()->setTimezone($ist);

        $diffInSeconds = $lastActivityIST->diffInSeconds($now);
        $diffInHours = $lastActivityIST->diffInHours($now);

        // just now less then 1 min
        // if ($diffInSeconds < 10) {
        //     return 'just now';
        // }

        // Less than 24 hours - show time as "h:i A" in IST like 10:00 AM or 2:20 PM
        if ($diffInHours < 24) {
            return $lastActivityIST->format('h:i A');
        }

        // Yesterday
        if ($lastActivityIST->isYesterday()) {
            return 'yesterday';
        }

        // More than yesterday - show actual date (IST)
        // If same year, don't show year
        if ($lastActivityIST->year == $now->year) {
            return $lastActivityIST->format('d/m/Y'); // e.g., "28/11/2025"
        }

        // Different year - show with year
        return $lastActivityIST->format('d/m/Y'); // e.g., "28/11/2024"
    }

    /**
     * Pin this conversation.
     */
    public function pin(?int $userId = null): bool
    {
        return $this->update([
            'is_pinned' => true,
            'pinned_at' => now(),
            'pinned_by' => $userId ?? auth()->id(),
        ]);
    }

    /**
     * Unpin this conversation.
     */
    public function unpin(): bool
    {
        return $this->update([
            'is_pinned' => false,
            'pinned_at' => null,
            'pinned_by' => null,
        ]);
    }

    /**
     * Toggle pin status of this conversation.
     */
    public function togglePin(?int $userId = null): bool
    {
        if ($this->is_pinned) {
            return $this->unpin();
        }

        return $this->pin($userId);
    }

    /**
     * Toggle favorite status of this conversation.
     */
    public function toggleFavorite(): bool
    {
        return $this->update([
            'is_favorite' => !$this->is_favorite
        ]);
    }

    // In Conversation.php (the Conversation model)

public function lastIncomingMessage()
{
    return $this->hasOne(\App\Models\Message::class)
                ->where('message_type', 'incoming')
                ->whereNull('deleted_at')
                ->latestOfMany('chatwoot_created_at');
}

public function lastOutgoingMessage()
{
    return $this->hasOne(\App\Models\Message::class)
                ->where('message_type', 'outgoing')
                ->whereNull('deleted_at')
                ->latestOfMany('chatwoot_created_at');
}

// Latest message method
public function latestMessage()
{
    return $this->hasOne(\App\Models\Message::class)
        ->whereNull('deleted_at')
        ->latestOfMany('chatwoot_created_at');
}

}
