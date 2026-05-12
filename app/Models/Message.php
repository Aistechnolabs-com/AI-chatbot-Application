<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class Message extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'chatwoot_id',
        'conversation_id',
        'chatwoot_conversation_id',
        'integration_source',
        'integration_id',
        'instance_name',
        'content',
        'content_type',
        'message_type',
        'sender_type',
        'sender_id',
        'sender_user_id',
        'actual_sender_user_id',
        'sender_client_id',
        'receiver_type',
        'receiver_user_id',
        'receiver_client_id',
        'from_number',
        'to_number',
        'attachments',
        'metadata',
        'media_url',
        'media_path',
        'media_mime_type',
        'media_filename',
        'status',
        'error_details',
        'chatwoot_created_at',
        'chatwoot_updated_at',
        'created_by',
        'updated_by',
        'mark_as_read',
        'read_at',
        'read_by_user_id',
        'raw_payload',
        'parent_message_id',
        'quoted_message_payload',
        'deleted_at',
        'deleted_by',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'attachments' => 'array',
        'metadata' => 'array',
        'error_details' => 'array',
        'chatwoot_created_at' => 'datetime',
        'chatwoot_updated_at' => 'datetime',
        'mark_as_read' => 'boolean',
        'read_at' => 'datetime',
        'raw_payload' => 'array',
        'quoted_message_payload' => 'array',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the conversation that owns this message.
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Get the parent message that this message is replying to.
     */
    public function parentMessage(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'parent_message_id');
    }

    /**
     * Get the replies to this message.
     */
    public function replies(): HasMany
    {
        return $this->hasMany(Message::class, 'parent_message_id');
    }

    /**
     * Get the user who created this message record.
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated this message record.
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get the CRM user who sent this message (for outgoing messages).
     * This is the ATTRIBUTED sender (assigned agent or logged-in user).
     */
    public function senderUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    /**
     * Get the CRM user who ACTUALLY sent this message (for audit).
     * This tracks the real sender (Admin/Super Admin) when they send on behalf of agents.
     */
    public function actualSenderUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actual_sender_user_id');
    }

    /**
     * Get the CRM user who received this message (for incoming messages).
     */
    public function receiverUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_user_id');
    }

    /**
     * Get the user who read this message.
     */
    public function readByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'read_by_user_id');
    }

    /**
     * Get the user who deleted this message.
     */
    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * Get all attachments for this message (polymorphic).
     */
    public function messageAttachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /**
     * Get the sender client (for incoming messages from clients)
     */
    public function senderClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'sender_client_id');
    }

    /**
     * Get the receiver client (for outgoing messages to clients)
     */
    public function receiverClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'receiver_client_id');
    }

    /**
     * Scope a query to only include messages of a specific type.
     */
    public function scopeOfType($query, $messageType)
    {
        return $query->where('message_type', $messageType);
    }

    /**
     * Scope a query to only include messages from a specific sender type.
     */
    public function scopeFromSenderType($query, $senderType)
    {
        return $query->where('sender_type', $senderType);
    }

    /**
     * Get the n8n responses for this message.
     */
    public function n8nResponses(): HasMany
    {
        return $this->hasMany(N8nResponse::class);
    }

    /**
     * Scope a query to only include messages with a specific content type.
     */
    public function scopeWithContentType($query, $contentType)
    {
        return $query->where('content_type', $contentType);
    }

    /**
     * Scope a query to only include messages with a specific status.
     */
    public function scopeWithStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include messages from a specific channel.
     */
    public function scopeFromChannel($query, $channelName)
    {
        return $query->whereHas('conversation', function($q) use ($channelName) {
            $q->where('channel_name', $channelName);
        });
    }

    /**
     * Check if the message is incoming (from customer/contact).
     */
    public function getIsIncomingAttribute()
    {
        return $this->message_type === 'incoming';
    }

    /**
     * Check if the message is outgoing (from agent/user).
     */
    public function getIsOutgoingAttribute()
    {
        return $this->message_type === 'outgoing';
    }

    /**
     * Check if the message has attachments.
     */
    public function getHasAttachmentsAttribute()
    {
        return !empty($this->attachments);
    }

    /**
     * Get the attachment count.
     */
    public function getAttachmentCountAttribute()
    {
        return is_array($this->attachments) ? count($this->attachments) : 0;
    }

    /**
     * Get the first attachment.
     */
    public function getFirstAttachmentAttribute()
    {
        if (!$this->has_attachments) {
            return null;
        }

        return $this->attachments[0] ?? null;
    }

    /**
     * Get the message type label.
     */
    public function getMessageTypeLabelAttribute()
    {
        $labels = [
            'incoming' => 'Incoming',
            'outgoing' => 'Outgoing',
        ];

        return $labels[$this->message_type] ?? ucfirst($this->message_type);
    }

    /**
     * Get the content type label.
     */
    public function getContentTypeLabelAttribute()
    {
        $labels = [
            'text' => 'Text Message',
            'input_email' => 'Email Input',
            'cards' => 'Card Message',
            'input_select' => 'Selection',
            'image' => 'Image',
            'file' => 'File',
            'audio' => 'Audio',
            'video' => 'Video',
        ];

        return $labels[$this->content_type] ?? ucfirst($this->content_type);
    }

    /**
     * Get the sender type label.
     */
    public function getSenderTypeLabelAttribute()
    {
        $labels = [
            'contact' => 'Contact',
            'agent' => 'Agent',
            'bot' => 'Bot',
            'system' => 'System',
        ];

        return $labels[$this->sender_type] ?? ucfirst($this->sender_type);
    }

    /**
     * Get sender information dynamically based on sender type
     */
    public function getSenderAttribute()
    {
        if ($this->sender_type === 'contact' && $this->senderClient) {
            return $this->senderClient;
        } elseif ($this->sender_type === 'agent' && $this->senderUser) {
            return $this->senderUser;
        }

        return null;
    }

    /**
     * Get receiver information dynamically based on receiver type
     */
    public function getReceiverAttribute()
    {
        if ($this->receiver_type === 'client' && $this->receiverClient) {
            return $this->receiverClient;
        } elseif ($this->receiver_type === 'agent' && $this->receiverUser) {
            return $this->receiverUser;
        }

        return null;
    }

    /**
     * Get sender name from relationship, metadata, or group participant lookup.
     *
     * Resolution order:
     * 1. senderClient / senderUser relationship (existing CRM entities)
     * 2. metadata.sender_name (persisted from webhook payload)
     * 3. GroupParticipant lookup by from_number (for group chat messages)
     * 4. from_number as display fallback
     * 5. 'Unknown'
     */
    public function getSenderNameAttribute()
    {
        // 1. Try relationship-based name
        $sender = $this->sender;
        if ($sender) {
            $name = $sender->display_name ?? $sender->name ?? null;
            if ($name && $name !== 'Unknown') {
                return $name;
            }
        }

        // 2. Try metadata.sender_name (stored from webhook payload)
        $metadata = $this->metadata;
        if (is_array($metadata) && !empty($metadata['sender_name'])) {
            return $metadata['sender_name'];
        }

        // 3. For group chat messages, try GroupParticipant lookup by from_number
        $fromNumber = $this->from_number;
        $senderPhone = is_array($metadata) ? ($metadata['sender_phone_number'] ?? null) : null;
        $phoneToCheck = $fromNumber ?: $senderPhone;

        if ($phoneToCheck) {
            $conversation = $this->conversation;
            if ($conversation && $conversation->is_group_chat) {
                // Build phone variants for flexible matching (handles @c.us, @s.whatsapp.net, bare numbers)
                $cleanPhone = str_replace(['@c.us', '@s.whatsapp.net'], '', $phoneToCheck);
                $phoneVariants = array_unique(array_filter([
                    $phoneToCheck,
                    $cleanPhone,
                    $cleanPhone . '@c.us',
                    $cleanPhone . '@s.whatsapp.net',
                ]));

                $participant = GroupParticipant::where('conversation_id', $conversation->id)
                    ->whereIn('participant_phone', $phoneVariants)
                    ->first();

                if ($participant && $participant->participant_name) {
                    return $participant->participant_name;
                }
            }

            // 4. Use phone number as a readable fallback (strip @c.us suffix)
            $cleanPhone = str_replace(['@c.us', '@s.whatsapp.net'], '', $phoneToCheck);
            if ($cleanPhone) {
                return '+' . ltrim($cleanPhone, '+');
            }
        }

        return 'Unknown';
    }

    /**
     * Get sender email from relationship
     */
    public function getSenderEmailAttribute()
    {
        $sender = $this->sender;
        if ($sender) {
            return $sender->email;
        }
        return null;
    }

    /**
     * Get sender avatar from relationship
     */
    public function getSenderAvatarUrlAttribute()
    {
        $sender = $this->sender;
        if ($sender) {
            return $sender->avatar_url ?? null;
        }
        return null;
    }

    /**
     * Get channel information from conversation
     */
    public function getChannelNameAttribute()
    {
        return $this->conversation?->channel_name;
    }

    /**
     * Get channel type from conversation
     */
    public function getChannelTypeAttribute()
    {
        return $this->conversation?->channel_type;
    }

    /**
     * Get the status badge HTML.
     */
    public function getStatusBadgeAttribute()
    {
        $statusColors = [
            'sent' => 'info',
            'delivered' => 'primary',
            'read' => 'success',
            'failed' => 'danger',
        ];

        $color = $statusColors[$this->status] ?? 'secondary';
        $status = ucfirst($this->status);

        return "<span class='badge badge-{$color}'>{$status}</span>";
    }

    /**
     * Get the message preview (truncated content).
     */
    public function getPreviewAttribute()
    {
        if ($this->content_type === 'text' && $this->content) {
            return Str::limit($this->content, 100);
        }

        return $this->content_type_label;
    }

    /**
     * Create or update a message from Chatwoot webhook data or local message data
     */
    public static function createOrUpdateFromWebhook(array $messageData, Conversation $conversation): self
    {
        Log::info('Creating or updating message from webhook', ['messageData' => $messageData, 'conversation' => $conversation]);
        $senderType = self::extractSenderType($messageData);
        $messageType = self::normalizeMessageType($messageData['message_type'] ?? 'incoming');
        if ($messageType === 'incoming') {
            self::updatePreviousMessageStatusToRead($conversation->id);
        }
        $senderName = $messageData['sender']['name'] ?? null;

        // Check if this is an AI Assistant message and set sender_type accordingly
        if (self::isAiAssistantMessage($messageData)) {
            $senderType = 'AI Assistant';
        }

        // For outgoing messages from human agents, preserve the original sender information
        // if the message already exists (this is likely a Chatwoot confirmation webhook)
        $existingMessage = null;
        $preserveContent = false;
        if (isset($messageData['chatwoot_id']) && !empty($messageData['chatwoot_id'])) {
            $existingMessage = self::where('chatwoot_id', $messageData['chatwoot_id'])->first();
            if ($existingMessage && $existingMessage->message_type === 'outgoing' && $existingMessage->sender_type === 'agent') {
                // Preserve the original sender information from the CRM user
                $senderName = $existingMessage->sender_name;
                $senderType = $existingMessage->sender_type;
                Log::info('Preserving original sender info for outgoing agent message', [
                    'original_sender' => $senderName,
                    'chatwoot_sender' => $messageData['sender']['name'] ?? 'unknown'
                ]);

                // Preserve content if webhook has null content but message has template metadata
                // This happens with WhatsApp template messages where Chatwoot sends content: null
                if (empty($messageData['content']) && $existingMessage->content) {
                    // Check multiple places for template indicators
                    $hasTemplateParams = false;

                    // Check in additional_attributes (from webhook)
                    if (isset($messageData['additional_attributes']['template_params'])) {
                        $hasTemplateParams = true;
                    }

                    // Check in metadata (from webhook)
                    if (isset($messageData['metadata']['is_template_message']) && $messageData['metadata']['is_template_message']) {
                        $hasTemplateParams = true;
                    }

                    // Check in existing message metadata (we set this when creating locally)
                    $existingMetadata = is_array($existingMessage->metadata) ? $existingMessage->metadata : [];
                    if (isset($existingMetadata['is_template_message']) && $existingMetadata['is_template_message']) {
                        $hasTemplateParams = true;
                    }

                    // Also check if payload has template_params at top level (some webhook formats)
                    if (isset($messageData['template_params'])) {
                        $hasTemplateParams = true;
                    }

                    if ($hasTemplateParams) {
                        $preserveContent = true;
                        Log::info('Preserving template message content from existing message', [
                            'chatwoot_id' => $messageData['chatwoot_id'],
                            'existing_content' => $existingMessage->content,
                            'has_template_params' => true,
                            'additional_attributes' => isset($messageData['additional_attributes']) ? 'present' : 'missing',
                            'existing_metadata' => $existingMetadata
                        ]);
                    }
                }
            }
        }

        // Determine the unique key for updateOrCreate
        // If we have a chatwoot_id, use it; otherwise create a new message
        $uniqueKey = [];
        if (isset($messageData['chatwoot_id']) && !empty($messageData['chatwoot_id'])) {
            $uniqueKey = ['chatwoot_id' => $messageData['chatwoot_id']];
        } elseif (!empty($messageData['integration_id'])) {
            $uniqueKey = [
                'conversation_id' => $conversation->id,
                'integration_source' => $messageData['integration_source'] ?? 'chatwoot',
                'integration_id' => $messageData['integration_id'],
            ];
        } else {
            // For local messages without chatwoot_id, we'll create new ones
            // Use a combination of conversation_id, content, and timestamp to avoid duplicates
            $uniqueKey = [
                'conversation_id' => $conversation->id,
                'content' => $messageData['content'],
                'sender_type' => $senderType,
                'message_type' => $messageType
            ];
        }

        // Prepare metadata with additional Chatwoot data
        $metadata = $messageData['metadata'] ?? [];

        // ✅ PRESERVE formatting metadata from existing message when webhook updates it
        // Chatwoot doesn't know about our formatted_content, so we need to preserve it
        if ($existingMessage && !empty($existingMessage->metadata)) {
            $existingMeta = is_array($existingMessage->metadata) ? $existingMessage->metadata : [];

            // Preserve formatting fields if not explicitly provided in new data
            $formattingFields = ['has_formatting', 'formatted_content', 'original_html', 'formatting_version'];
            foreach ($formattingFields as $field) {
                if (isset($existingMeta[$field]) && !isset($metadata[$field])) {
                    $metadata[$field] = $existingMeta[$field];
                    Log::debug("Preserving formatting metadata field: {$field}");
                }
            }
        }

        // Store all additional Chatwoot fields in metadata
        $chatwootFields = [
            'content_attributes', 'private', 'source_id', 'inbox_id', 'account_id',
            'updated_at', 'external_source_ids', 'additional_attributes',
            'processed_message_content', 'sentiment'
        ];

        foreach ($chatwootFields as $field) {
            if (isset($messageData[$field])) {
                $metadata[$field] = $messageData[$field];
            }
        }

        // Extract template_params from additional_attributes if present (WhatsApp templates)
        if (isset($messageData['additional_attributes']['template_params'])) {
            $metadata['template_params'] = $messageData['additional_attributes']['template_params'];
            $metadata['is_template_message'] = true;
        }

        // Store sender phone number and name in metadata if available
        if (isset($messageData['sender']['phone_number'])) {
            $metadata['sender_phone_number'] = $messageData['sender']['phone_number'];
        }
        if (!empty($messageData['sender']['name'])) {
            $metadata['sender_name'] = $messageData['sender']['name'];
        }

        // Determine content to use - preserve from existing message if webhook has null content
        $content = $messageData['content'] ?? null;
        if (empty($content) && $preserveContent && $existingMessage && $existingMessage->content) {
            $content = $existingMessage->content;
            Log::info('Using preserved content from existing message', [
                'chatwoot_id' => $messageData['chatwoot_id'] ?? null,
                'content' => $content
            ]);
        }

        // Extract error details if message failed
        $errorDetails = null;
        if (isset($messageData['status']) && $messageData['status'] === 'failed') {
            $errorDetails = [];

            // Check for external_error field
            if (isset($messageData['external_error'])) {
                $errorDetails['external_error'] = $messageData['external_error'];
            }

            // Check for error in conversation additional_attributes
            if (isset($messageData['conversation']['additional_attributes']['external_error'])) {
                $errorDetails['conversation_error'] = $messageData['conversation']['additional_attributes']['external_error'];
            }

            // Check for error_code
            if (isset($messageData['error_code'])) {
                $errorDetails['error_code'] = $messageData['error_code'];
            }

            // Check for error_message
            if (isset($messageData['error_message'])) {
                $errorDetails['error_message'] = $messageData['error_message'];
            }

            // Store timestamp
            $errorDetails['error_timestamp'] = now()->toIso8601String();

            // If no specific error found, add generic message
            if (empty($errorDetails) || count($errorDetails) === 1) {
                $errorDetails['message'] = 'Message delivery failed. Check WhatsApp Business Manager for details.';
            }
        }

        return self::updateOrCreate(
            $uniqueKey,
            [
                'conversation_id' => $conversation->id,
                'chatwoot_conversation_id' => $conversation->chatwoot_id,
                'integration_source' => $messageData['integration_source'] ?? 'chatwoot',
                'integration_id' => $messageData['integration_id'] ?? ($messageData['chatwoot_id'] ?? null),
                'instance_name' => $messageData['instance_name'] ?? $conversation->instance_name,
                'content' => $content,
                'content_type' => $messageData['content_type'] ?? 'text',
                'message_type' => $messageType,
                'sender_type' => $senderType,
                'sender_id' => $messageData['sender_id'] ?? $messageData['sender']['id'] ?? null,
                'sender_user_id' => $messageData['sender_user_id'] ?? self::extractSenderUserId($messageData, $conversation),
                // ✅ PRESERVE existing actual_sender_user_id when updating from webhook
                'actual_sender_user_id' => $messageData['actual_sender_user_id'] ??
                    ($existingMessage ? $existingMessage->actual_sender_user_id : null),
                'sender_client_id' => self::extractSenderClientId($messageData, $conversation),
                'receiver_type' => self::extractReceiverType($messageData, $conversation),
                'receiver_user_id' => self::extractReceiverUserId($messageData, $conversation),
                'receiver_client_id' => self::extractReceiverClientId($messageData, $conversation),
                'from_number' => $messageData['from_number'] ?? $messageData['sender']['phone_number'] ?? $metadata['sender_phone_number'] ?? null,
                'to_number' => $messageData['to_number'] ?? null,
                'attachments' => $messageData['attachments'] ?? null,
                'media_url' => $messageData['media_url'] ?? null,
                'media_path' => $messageData['media_path'] ?? null,
                'media_mime_type' => $messageData['media_mime_type'] ?? null,
                'media_filename' => $messageData['media_filename'] ?? null,
                'metadata' => !empty($metadata) ? $metadata : null,
                'raw_payload' => $messageData['raw_payload'] ?? null,
                'parent_message_id' => $parentMessageId = ($messageData['parent_message_id'] ?? self::resolveParentMessageId($messageData)),
                'quoted_message_payload' => $messageData['quoted_message_payload'] ?? ($messageData['quoted_message'] ?? self::buildQuotedPayloadFromId($parentMessageId)),
                'status' => $messageData['status'] ?? 'sent',
                'error_details' => $errorDetails,
                'chatwoot_created_at' => isset($messageData['created_at']) ?
                    \Carbon\Carbon::parse($messageData['created_at'])->utc() : null,
                'chatwoot_updated_at' => null,
            ]
        );
    }

    /**
     * Resolve parent message ID from integration ID
     */
    protected static function resolveParentMessageId(array $messageData): ?int
    {
        $quotedId = $messageData['quoted_message_id'] ?? null;
        Log::info('🔍 Resolving parent message ID from quoted_message_id', [
            'quoted_message_id' => $quotedId,
            'has_quoted_payload' => isset($messageData['quoted_message_payload']) ? true : false,
        ]);
        
        if (!$quotedId) {
            Log::debug('No quoted_message_id found, returning null');
            return null;
        }

        // Periskope quoted_message_id is often just the suffix of our integration_id
        // Our integration_id is usually formatted as "true_phone_id" or "false_phone_id"
        $parentMessage = self::where('integration_id', $quotedId)
            ->orWhere('integration_id', 'LIKE', "%_$quotedId")
            ->first();
        
        if ($parentMessage) {
            Log::info('✅ Found parent message', [
                'parent_message_id' => $parentMessage->id,
                'parent_integration_id' => $parentMessage->integration_id,
                'searched_quoted_id' => $quotedId,
            ]);
            return $parentMessage->id;
        }

        // Fallback: match quoted ID against Periskope response unique_id stored in metadata
        $parentMessage = self::where('metadata->periskope_response->unique_id', $quotedId)->first();
        if (!$parentMessage) {
            $parentMessage = self::whereRaw(
                "JSON_UNQUOTE(JSON_EXTRACT(metadata, '$.periskope_response.unique_id')) = ?",
                [$quotedId]
            )->first();
        }

        if ($parentMessage) {
            Log::info('✅ Found parent message via metadata unique_id', [
                'parent_message_id' => $parentMessage->id,
                'parent_integration_id' => $parentMessage->integration_id,
                'searched_quoted_id' => $quotedId,
            ]);
            return $parentMessage->id;
        }

        Log::warning('⚠️ Could not find parent message for quoted_message_id', [
            'quoted_message_id' => $quotedId,
            'search_pattern' => "%_$quotedId",
        ]);
        return null;
    }

    /**
     * Build a payload representing a quoted message for replies from a message ID
     */
    protected static function buildQuotedPayloadFromId(?int $messageId): ?array
    {
        if (!$messageId) {
            return null;
        }

        $message = self::find($messageId);
        if (!$message) {
            return null;
        }

        return self::buildQuotedPayload($message);
    }

    /**
     * Build a payload representing a quoted message for replies
     */
    public static function buildQuotedPayload(self $message): array
    {
        // Extract just the message ID part (without true_/false_ prefix)
        $integrationId = $message->integration_id ?: $message->chatwoot_id;
        $actualMessageId = $integrationId;

        if ($integrationId && preg_match('/^(true|false)_(.+)$/', $integrationId, $matches)) {
            $actualMessageId = $matches[2];
        }

        return [
            'id' => $actualMessageId,
            'body' => $message->content,
            'sender' => $message->sender_name,
            'type' => $message->content_type,
            'sender_name' => $message->sender_name, // Compatibility with frontend
            'content' => $message->content, // Compatibility with frontend
            'media_type' => $message->content_type, // Compatibility with frontend
        ];
    }





    /**
     * Extract sender type from message data
     */
    protected static function extractSenderType(array $messageData): string
    {
        // Check explicit sender_type first
        if (isset($messageData['sender_type'])) {
            $senderType = $messageData['sender_type'];
            if (is_string($senderType)) {
                return strtolower($senderType);
            }
        }

        // Check sender array
        if (isset($messageData['sender']['type'])) {
            $type = $messageData['sender']['type'];
            return $type === 'user' ? 'agent' : strtolower($type);
        }

        // Fallback based on message type
        $messageType = self::normalizeMessageType($messageData['message_type'] ?? 'incoming');
        return $messageType === 'incoming' ? 'contact' : 'agent';
    }

    /**
     * Normalize message type (handle both string and numeric values)
     */
    protected static function normalizeMessageType($messageType): string
    {
        if (is_numeric($messageType)) {
            return $messageType == 0 ? 'incoming' : 'outgoing';
        }

        return is_string($messageType) ? $messageType : 'incoming';
    }

    /**
     * Check if this is an AI Assistant message by sender type
     */
    public static function isAiAssistantMessage(array $messageData): bool
    {
        $senderType = $messageData['sender']['type'] ?? null;
        $messageType = self::normalizeMessageType($messageData['message_type'] ?? 'incoming');

        // Only consider it an AI message if explicitly marked as AI Assistant in sender type
        // Don't rely on sender name as 'AIS SuperAdmin' could be a human agent
        return $messageType === 'outgoing' && $senderType === 'AI Assistant';
    }

    /**
     * Scope for AI Assistant messages
     */
    public function scopeAiAssistant($query)
    {
        return $query->whereIn('sender_name', ['AI Assistant', 'AIS SuperAdmin'])
                    ->where('message_type', 'outgoing');
    }


    /**
     * Scope for client messages (incoming from contacts)
     */
    public function scopeFromClient($query)
    {
        return $query->where('message_type', 'incoming')
                    ->where('sender_type', 'contact');
    }


    /**
     * Mark message as read
     */
    public function markAsRead(): bool
    {
        return $this->update(['status' => 'read']);
    }

    /**
     * Mark multiple messages as read
     */
    public static function markMultipleAsRead(array $messageIds): int
    {
        return self::whereIn('id', $messageIds)->update(['status' => 'read']);
    }

    /**
     * Mark all conversation messages as read
     */
    public static function markConversationAsRead(int $conversationId): int
    {
        return self::where('conversation_id', $conversationId)
                   ->where('message_type', 'incoming')
                   ->where('status', '!=', 'read')
                   ->update(['status' => 'read']);
    }

    /**
     * Get unread count for a conversation.
     * Returns ALL unread incoming messages from contacts.
     *
     * @param int $conversationId
     * @return int
     */
    public static function getUnreadCountForConversation(int $conversationId): int
    {
        return self::where('conversation_id', $conversationId)
                    ->where('message_type', 'incoming')
                    ->where('sender_type', 'contact')
                    ->where('mark_as_read', false)
                    ->count();
    }

    /**
     * Mark ALL messages as read for a conversation.
     * When any user opens a conversation, ALL unread messages are marked as read.
     *
     * @param int $conversationId
     * @param int $userId The user who is marking messages as read
     * @return int Number of messages marked as read
     */
    public static function markMessagesAsRead(int $conversationId, int $userId): int
    {
        return self::where('conversation_id', $conversationId)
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
     * Extract sender user ID from message data
     */
    protected static function extractSenderUserId(array $messageData, Conversation $conversation): ?int
    {
        // For outgoing messages, try to find the CRM user
        $messageType = self::normalizeMessageType($messageData['message_type'] ?? 'incoming');

        if ($messageType === 'outgoing') {
            // Check if there's an assigned user
            if ($conversation->user_id) {
                return $conversation->user_id;
            }
        }

        return null;
    }

    /**
     * Extract receiver user ID from message data
     */
    protected static function extractReceiverUserId(array $messageData, Conversation $conversation): ?int
    {
        // For incoming messages, the receiver is the assigned user
        $messageType = self::normalizeMessageType($messageData['message_type'] ?? 'incoming');

        if ($messageType === 'incoming') {
            // Check if there's a user_id in the conversation
            if ($conversation->user_id) {
                return $conversation->user_id;
            }
        }

        return null;
    }

    /**
     * Extract sender client ID from message data
     */
    protected static function extractSenderClientId(array $messageData, Conversation $conversation): ?int
    {
        $messageType = self::normalizeMessageType($messageData['message_type'] ?? 'incoming');
        $senderType = self::extractSenderType($messageData);

        // For incoming messages from contacts/clients
        if ($messageType === 'incoming' && $senderType === 'contact') {
            return $conversation->clients_id;
        }

        return null;
    }

    /**
     * Extract receiver client ID from message data
     */
    protected static function extractReceiverClientId(array $messageData, Conversation $conversation): ?int
    {
        $messageType = self::normalizeMessageType($messageData['message_type'] ?? 'incoming');
        $senderType = self::extractSenderType($messageData);

        // For outgoing messages to clients
        if ($messageType === 'outgoing' && $senderType === 'agent') {
            return $conversation->clients_id;
        }

        return null;
    }

    /**
     * Extract receiver type from message data
     */
    protected static function extractReceiverType(array $messageData, Conversation $conversation): ?string
    {
        $messageType = self::normalizeMessageType($messageData['message_type'] ?? 'incoming');
        $senderType = self::extractSenderType($messageData);

        if ($messageType === 'incoming' && $senderType === 'contact') {
            return 'agent'; // Client sending to agent
        } elseif ($messageType === 'outgoing' && $senderType === 'agent') {
            return 'client'; // Agent sending to client
        }

        return 'agent'; // Default to agent
    }

    //update the status to delivered for the previous message if the message is incoming
    public static function updatePreviousMessageStatusToRead(int $conversationId)
    {
        // Optimized: directly update all relevant messages in a single query
        $updatedRows = self::where('conversation_id', $conversationId)
            ->where('message_type', 'outgoing')
            ->where('status', 'sent')
            ->update(['status' => 'read']);

        Log::info('Updated previous outgoing messages to read', [
            'conversation_id' => $conversationId,
            'updated_rows' => $updatedRows,
        ]);
    }

    /**
     * Scope to exclude deleted messages
     */
    public function scopeNotDeleted($query)
    {
        return $query->whereNull('deleted_at');
    }

    /**
     * Scope to include only deleted messages
     */
    public function scopeOnlyDeleted($query)
    {
        return $query->whereNotNull('deleted_at');
    }

    /**
     * Scope to include deleted messages
     */
    public function scopeWithDeleted($query)
    {
        // This doesn't filter anything - just for clarity
        return $query;
    }

    /**
     * Check if message is deleted
     */
    public function isDeleted(): bool
    {
        return !is_null($this->deleted_at);
    }

    /**
     * Check if message is a system message (cannot be deleted)
     */
    public function isSystemMessage(): bool
    {
        return in_array($this->sender_type, ['system', 'bot', 'AI Assistant']);
    }

    /**
     * Check if user can delete this message
     */
    public function canBeDeletedBy(User $user): bool
    {
        // Already deleted
        if ($this->isDeleted()) {
            return false;
        }

        // Cannot delete system messages
        if ($this->isSystemMessage()) {
            return false;
        }

        // SuperAdmin can delete any message
        if ($user->isSuperAdmin()) {
            return true;
        }

        // Admin can delete messages in channels they have access to
        if ($user->isAdmin()) {
            return \DB::table('admin_channel_access')
                ->where('admin_id', $user->id)
                ->where('channel_id', $this->conversation->channel_id)
                ->exists();
        }

        // Agent can only delete their own messages (use actual_sender_user_id for who really sent it)
        if ($user->isAgent()) {
            return $this->actual_sender_user_id === $user->id;
        }

        return false;
    }

    /**
     * Soft delete the message
     */
    public function softDeleteMessage(User $deletedBy): bool
    {
        if ($this->isDeleted()) {
            return false;
        }

        $this->deleted_at = now();
        $this->deleted_by = $deletedBy->id;
        return $this->save();
    }

}
