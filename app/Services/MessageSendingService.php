<?php

namespace App\Services;

use App\Helpers\SummaryFormatter;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\ChatwootService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MessageSendingService
{
    protected ChatwootService $chatwootService;
    protected PeriskopeService $periskopeService;

    public function __construct(ChatwootService $chatwootService, PeriskopeService $periskopeService)
    {
        $this->chatwootService = $chatwootService;
        $this->periskopeService = $periskopeService;
    }

    /**
     * Send a message from the chat interface (agent/user)
     */
    public function sendUserMessage(Conversation $conversation, string $content, array $options = []): array
    {
        try {
            if ($conversation->integration_source === 'periskope') {
                return $this->sendPeriskopeMessage($conversation, $content, $options);
            }

            if ($conversation->integration_source === 'telegram') {
                return $this->sendTelegramMessage($conversation, $content, $options);
            }

            // Determine sender information
            $senderName = $options['sender_name'] ?? (Auth::check() ? Auth::user()->name : 'Agent');
            $senderEmail = $options['sender_email'] ?? (Auth::check() ? Auth::user()->email : null);
            $senderId = $options['sender_id'] ?? (Auth::check() ? Auth::id() : null);
            $senderUserId = $options['sender_user_id'] ?? (Auth::check() ? Auth::id() : null);
            $actualSenderUserId = $options['actual_sender_user_id'] ?? (Auth::check() ? Auth::id() : null);
            $senderType = $options['sender_type'] ?? 'agent';

            Log::info('Sending user message via chat interface', [
                'conversation_id' => $conversation->id,
                'chatwoot_id' => $conversation->chatwoot_id,
                'sender_type' => $senderType,
                'sender_name' => $senderName,
                'attributed_user_id' => $senderUserId,
                'actual_sender_user_id' => $actualSenderUserId,
                'content_length' => strlen($content),
                'attachments_count' => count($options['attachments'] ?? [])
            ]);

            // Send message to Chatwoot (with channel type for proper formatting)
            $chatwootResponse = $this->chatwootService->sendMessage(
                $conversation->chatwoot_id,
                $content,
                'outgoing',
                $options['attachments'] ?? null,
                $options['channel_type'] ?? null  // ✅ Pass channel type for Telegram HTML formatting
            );

            if (!$chatwootResponse['success']) {
                Log::error('Failed to send user message via Chatwoot API', [
                    'conversation_id' => $conversation->id,
                    'chatwoot_id' => $conversation->chatwoot_id,
                    'sender_type' => $senderType,
                    'error' => $chatwootResponse['error'] ?? 'Unknown error',
                    'full_chatwoot_response' => $chatwootResponse,  // Full response details
                    'had_attachments' => isset($options['attachments']) && !empty($options['attachments']),
                    'attachments_count' => isset($options['attachments']) ? count($options['attachments']) : 0
                ]);

                return [
                    'success' => false,
                    'error' => 'Failed to send message via Chatwoot API: ' . ($chatwootResponse['error'] ?? 'Unknown error'),
                    'chatwoot_details' => $chatwootResponse  // Include for frontend debugging
                ];
            }

            // Update conversation's last activity
            $conversation->updateLastActivity();

            // Extract Chatwoot response data
            $chatwootMessage = $chatwootResponse['message'] ?? [];

            // Create message in local database with complete Chatwoot data
            $messageData = [
                'content' => $content,
                'chatwoot_id' => $chatwootMessage['id'] ?? $chatwootResponse['message_id'],
                'message_type' => 'outgoing',
                'attachments' => $options['attachments'] ?? null,
                'sender' => [
                    'id' => $senderId,
                    'name' => $senderName,
                    'email' => $senderEmail,
                    'type' => $senderType
                ],
                'sender_user_id' => $senderUserId,  // Attributed user (assigned agent or current user)
                'actual_sender_user_id' => $actualSenderUserId,  // Actual sender (for audit)
                'content_type' => $chatwootMessage['content_type'] ?? 'text',
                'status' => $chatwootMessage['status'] ?? 'sent',
                'created_at' => isset($chatwootMessage['created_at']) ?
                    date('Y-m-d H:i:s', $chatwootMessage['created_at']) : null,
                'inbox_id' => $chatwootMessage['inbox_id'] ?? null,
                'conversation_id' => $chatwootMessage['conversation_id'] ?? null,
                'private' => $chatwootMessage['private'] ?? false,
                'source_id' => $chatwootMessage['source_id'] ?? null,
                'content_attributes' => $chatwootMessage['content_attributes'] ?? [],
                'metadata' => $options['metadata'] ?? []  // ✅ Preserve formatted_content and other metadata
            ];

            $message = Message::createOrUpdateFromWebhook($messageData, $conversation);

            // Refresh the message from database to ensure all fields are loaded
            $message->refresh();

            Log::info('User message sent successfully to Chatwoot and stored in database', [
                'message_id' => $message->id,
                'conversation_id' => $conversation->id,
                'chatwoot_id' => $chatwootMessage['id'] ?? $chatwootResponse['message_id'],
                'sender_type' => $senderType,
                'status' => $message->status
            ]);

            // Load attachments relationship before firing events
            $message->load('messageAttachments');

            // Fire events for real-time updates (unless suppressed for attachment handling)
            if (!isset($options['suppress_event']) || !$options['suppress_event']) {
                event(new \App\Events\ConversationMessageSent($message));
            }

            // Return success
            return [
                'success' => true,
                'message' => [
                    'id' => $message->id,
                    'content' => $content,
                    'sender' => [
                        'name' => $senderName,
                        'email' => $senderEmail,
                        'type' => $senderType
                    ],
                    'message_type' => 'outgoing',
                    'created_at' => $message->created_at->toISOString()
                ],
                'chatwoot_sent' => true,
                'sender_type' => $senderType
            ];

        } catch (\Exception $e) {
            Log::error('Error in sendUserMessage', [
                'conversation_id' => $conversation->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'error' => 'Failed to send message: ' . $e->getMessage()
            ];
        }
    }

    private function sendPeriskopeMessage(Conversation $conversation, string $content, array $options = []): array
    {
        $senderName = $options['sender_name'] ?? (Auth::check() ? Auth::user()->name : 'Agent');
        $senderEmail = $options['sender_email'] ?? (Auth::check() ? Auth::user()->email : null);
        $senderId = $options['sender_id'] ?? (Auth::check() ? Auth::id() : null);
        $senderUserId = $options['sender_user_id'] ?? (Auth::check() ? Auth::id() : null);
        $actualSenderUserId = $options['actual_sender_user_id'] ?? (Auth::check() ? Auth::id() : null);

        $channel = $conversation->channel;
        $periskopeAccount = $this->periskopeService->getAccountForChannel($channel);

        $sendUrl = $periskopeAccount['send_url'] ?? null;
        $apiToken = $periskopeAccount['api_key'] ?? null;
        $headerPhoneRaw = $periskopeAccount['phone'] ?? null;
        $headerPhone = $this->cleanWhatsAppNumber($headerPhoneRaw);

        $rawTo = $conversation->contact_phone ?? $conversation->client?->phone;
        $toNumber = $this->cleanWhatsAppNumber($rawTo);

        $chatId = $conversation->integration_id ?: $rawTo;
        if ($chatId && !str_contains($chatId, '@')) {
            $chatId = $chatId . '@c.us';
        }

        // Build payload - check if we have attachments
        $attachments = $options['attachments'] ?? [];
        $hasAttachments = !empty($attachments);
        $skipMulti = $options['periskope_skip_multi'] ?? false;

        // Multiple attachments → delegate to multi handler (sends each one separately)
        // Text, if present, is sent as caption on the FIRST attachment.
        if ($hasAttachments && count($attachments) > 1 && !$skipMulti) {
            return $this->sendPeriskopeMessageWithAttachments($conversation, $content, $attachments, $options);
        }

        $payload = [
            'chat_id' => $chatId,
            'message' => $content, // Text becomes the caption when media is present
        ];

        // Add reply reference if parent_message_id is provided
        if (isset($options['parent_message_id'])) {
            $parentMessage = Message::find($options['parent_message_id']);
            if ($parentMessage && $parentMessage->integration_id) {
                // Extract just the message ID part (without true_/false_ prefix)
                // Periskope expects the actual message ID, not our internal integration_id format
                $integrationId = $parentMessage->integration_id;
                $actualMessageId = $integrationId;

                if (Str::startsWith($integrationId, 'periskope_local_')) {
                    $metadataUniqueId = data_get($parentMessage->metadata, 'periskope_response.unique_id');
                    if ($metadataUniqueId) {
                        $actualMessageId = $metadataUniqueId;
                        Log::info('💬 Periskope reply: Using metadata unique_id for quoted_message_id', [
                            'parent_message_id' => $options['parent_message_id'],
                            'parent_integration_id' => $integrationId,
                            'metadata_unique_id' => $metadataUniqueId,
                        ]);
                    }
                }

                if ($actualMessageId === $integrationId) {
                    $payloadUniqueId = data_get($parentMessage->raw_payload, 'data.unique_id')
                        ?: data_get($parentMessage->raw_payload, 'data.id.id');
                    if ($payloadUniqueId) {
                        $actualMessageId = $payloadUniqueId;
                        Log::info('💬 Periskope reply: Using raw payload unique_id for quoted_message_id', [
                            'parent_message_id' => $options['parent_message_id'],
                            'parent_integration_id' => $integrationId,
                            'payload_unique_id' => $payloadUniqueId,
                        ]);
                    }
                }

                if ($actualMessageId === $integrationId) {
                    $segments = explode('_', $integrationId);
                    $actualMessageId = end($segments) ?: $integrationId;
                }

                $payload['quoted_message_id'] = $actualMessageId;
                // Compatibility fields: Periskope API may expect other reply keys depending on version.
                $payload['reply_to'] = $actualMessageId;
                $payload['context'] = ['message_id' => $actualMessageId];
                $payload['quoted_message'] = ['id' => $actualMessageId];
                Log::info('💬 Periskope reply: Adding quoted_message_id to payload', [
                    'parent_message_id' => $options['parent_message_id'],
                    'parent_integration_id' => $integrationId,
                    'extracted_message_id' => $actualMessageId,
                    'payload_quoted_message_id' => $payload['quoted_message_id'],
                ]);
            } else {
                Log::warning('💬 Periskope reply: Could not find parent message integration_id', [
                    'parent_message_id' => $options['parent_message_id'],
                    'parent_found' => $parentMessage ? true : false,
                    'parent_integration_id' => $parentMessage?->integration_id,
                ]);
            }
        } else {
            Log::debug('💬 No parent_message_id provided in options', [
                'options_keys' => array_keys($options),
            ]);
        }

        // Add media to payload if attachments exist
        // Periskope/WhatsApp supports text + media together: text becomes caption
        if ($hasAttachments) {
            $firstAttachment = $attachments[0] ?? null;
            if ($firstAttachment) {
                $mediaPayload = $this->buildPeriskopeMediaPayload($firstAttachment);
                if ($mediaPayload) {
                    $payload['media'] = $mediaPayload;
                    // Keep $payload['message'] intact — it becomes the caption
                }
            }
        }

        // Determine content type based on attachments
        $contentType = $options['content_type'] ?? 'text';
        if ($hasAttachments && isset($attachments[0]['mime_type'])) {
            $contentType = $this->getContentTypeFromMime($attachments[0]['mime_type']);
        }

        $messageData = [
            'integration_source' => 'periskope',
            'integration_id' => $options['integration_id'] ?? ('periskope_local_' . Str::uuid()),
            'content' => $content,
            'content_type' => $contentType,
            'message_type' => 'outgoing',
            'sender' => [
                'id' => $senderId,
                'name' => $senderName,
                'email' => $senderEmail,
                'type' => 'agent',
            ],
            'sender_user_id' => $senderUserId,
            'actual_sender_user_id' => $actualSenderUserId,
            'status' => 'sending',
            'created_at' => now()->toDateTimeString(),
            'metadata' => array_merge($options['metadata'] ?? [], [
                'client_msg_id' => $options['client_msg_id'] ?? null
            ]),
            'attachments' => $attachments,
            'parent_message_id' => $options['parent_message_id'] ?? null,
            'quoted_message_payload' => isset($options['parent_message_id']) ? $this->buildQuotedMessagePayload($options['parent_message_id']) : null,
        ];

        // Log reply-related fields for debugging
        if (isset($options['parent_message_id'])) {
            Log::info('📝 Message reply data prepared for database', [
                'parent_message_id' => $messageData['parent_message_id'],
                'has_quoted_payload' => $messageData['quoted_message_payload'] ? true : false,
                'quoted_payload_preview' => $messageData['quoted_message_payload'] ? json_encode(array_slice($messageData['quoted_message_payload'], 0, 3)) : null,
            ]);
        }

        if (!$sendUrl || !$apiToken) {
            $messageData['status'] = 'failed';
            $messageData['metadata'] = array_merge($messageData['metadata'] ?? [], [
                'periskope_error' => 'Periskope send not configured (periskope_send_url/periskope_api_token).',
            ]);

            $message = Message::createOrUpdateFromWebhook($messageData, $conversation);
            $message->refresh();
            $message->load('messageAttachments');

            Log::warning('Periskope send skipped - missing config', [
                'conversation_id' => $conversation->id,
                'channel_id' => $channel?->id,
                'has_send_url' => !empty($sendUrl),
                'has_api_token' => !empty($apiToken),
            ]);

            return [
                'success' => false,
                'error' => 'Periskope send not configured. Set periskope_send_url and periskope_api_token on the channel.',
                'message' => [
                    'id' => $message->id,
                    'content' => $message->content,
                    'message_type' => $message->message_type,
                    'created_at' => $message->created_at->toISOString(),
                ],
                'external_sent' => false,
                'chatwoot_sent' => false,
                'sender_type' => $options['sender_type'] ?? 'ai',
            ];
        }

        Log::info('Periskope send attempt', [
            'conversation_id' => $conversation->id,
            'channel_id' => $channel?->id,
            'send_url' => $sendUrl,
            'account_id' => $periskopeAccount['id'] ?? null,
            'to' => $toNumber,
            'chat_id' => $chatId,
            'header_phone' => $headerPhone,
            'header_phone_raw' => $headerPhoneRaw,
        ]);

        $message = Message::createOrUpdateFromWebhook($messageData, $conversation);

        $message->refresh();
        $message->load('messageAttachments');
        if (empty($options['suppress_event'])) {
            event(new \App\Events\ConversationMessageSent($message));
        }

        $sendStatus = 'sent';
        $externalSent = false;
        $externalError = null;
        $response = null;

        if ($sendUrl && $apiToken) {
            try {
                $headers = [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $apiToken,
                ];

                if (!empty($headerPhone)) {
                    $headers['x-phone'] = $headerPhone;
                }

                $rawBody = json_encode($payload);

                Log::info('Periskope send payload', [
                    'conversation_id' => $conversation->id,
                    'channel_id' => $channel?->id,
                    'payload_keys' => array_keys($payload),
                    'chat_id' => $payload['chat_id'] ?? null,
                    'header_phone' => $headerPhone,
                    // 'raw_body' => $rawBody, // ❌ REMOVED: Prevent memory exhaustion with large base64 media
                ]);

                $response = Http::withHeaders($headers)
                    ->withBody($rawBody, 'application/json')
                    ->post($sendUrl);

                $responseBody = $response->body();
                if ($response->successful()) {
                    $externalSent = true;
                    Log::info('Periskope send success', [
                        'conversation_id' => $conversation->id,
                        'channel_id' => $channel?->id,
                        'status' => $response->status(),
                        'response' => $responseBody,
                    ]);
                } else {
                    $sendStatus = 'failed';
                    $externalError = $responseBody;
                    Log::warning('Periskope send failed', [
                        'conversation_id' => $conversation->id,
                        'channel_id' => $channel?->id,
                        'status' => $response->status(),
                        'response' => $responseBody,
                    ]);
                }
            } catch (\Exception $e) {
                $sendStatus = 'failed';
                $externalError = $e->getMessage();
                Log::error('Periskope send exception', [
                    'conversation_id' => $conversation->id,
                    'channel_id' => $channel?->id,
                    'error' => $e->getMessage(),
                ]);
            }
        } else {
            $sendStatus = 'failed';
            $externalError = 'Periskope send not configured (periskope_send_url/periskope_api_token).';
        }

        $metadata = is_array($message->metadata) ? $message->metadata : [];
        $periskopeResponse = null;
        if ($response) {
            $periskopeResponse = $response->json() ?? $response->body();
        }
        // Clean up payload before storing in metadata to save space and prevent memory issues
        $storagePayload = $payload;
        if (isset($storagePayload['media']['filedata'])) {
            unset($storagePayload['media']['filedata']); // ❌ Remove base64 data before DB storage
        }

        $metadata = array_merge($metadata, [
            'periskope_payload' => $storagePayload,
            'periskope_sent' => $externalSent,
            'periskope_error' => $externalError,
            'periskope_response' => $periskopeResponse,
        ]);

        $message->update([
            'status' => $sendStatus,
            'metadata' => $metadata,
        ]);

        return [
            'success' => true,
            'error' => null,
            'message' => [
                'id' => $message->id,
                'content' => $message->content,
                'message_type' => $message->message_type,
                'created_at' => $message->created_at->toISOString(),
            ],
            'external_sent' => true,
            'chatwoot_sent' => false, // Periskope doesn't use Chatwoot
            'sender_type' => $options['sender_type'] ?? 'ai',
        ];
    }

    /**
     * Send multiple Periskope attachments as separate messages (one attachment per message).
     * When text content is present, it is sent as the caption on the FIRST attachment.
     * Remaining attachments are sent without text (matching WhatsApp behavior).
     */
    /**
     * Send multiple Periskope attachments as a single consolidated message in our CRM,
     * but as separate messages to the Periskope API (as required by WhatsApp).
     */
    private function sendPeriskopeMessageWithAttachments(
        Conversation $conversation,
        string $content,
        array $attachments,
        array $options = []
    ): array {
        $hasContent = !empty(trim($content));

        Log::info('Periskope: Consolidating multiple attachments into one message', [
            'conversation_id' => $conversation->id,
            'attachments_count' => count($attachments),
        ]);

        // 1. Deduplicate attachments
        $uniqueAttachments = [];
        $seenKeys = [];
        foreach ($attachments as $att) {
            $key = $att['_attachment_key'] ?? md5(($att['_temp_original_name'] ?? $att['filename'] ?? '') . ($att['file_size'] ?? 0));
            if (!isset($seenKeys[$key])) {
                $seenKeys[$key] = true;
                $uniqueAttachments[] = $att;
            }
        }

        if (empty($uniqueAttachments)) {
            return ['success' => false, 'error' => 'No unique attachments to send'];
        }

        // 2. Create the SINGLE message record with ALL attachments in our DB
        // We call sendPeriskopeMessage with periskope_skip_multi=true.
        // This will send the FIRST attachment + caption to Periskope and create the DB record.
        $primaryOptions = $options;
        $primaryOptions['attachments'] = $uniqueAttachments; // Save all in DB
        $primaryOptions['periskope_skip_multi'] = true;
        $primaryOptions['suppress_event'] = true; // We'll fire it after we're fully done

        $response = $this->sendPeriskopeMessage($conversation, $content, $primaryOptions);

        if (!$response['success']) {
            return $response;
        }

        $mainMessage = Message::find($response['message']['id']);
        
        // ✅ FIX: Create attachment records IMMEDIATELY in DB to prevent race condition with webhooks
        // This ensures exists() is true when the first webhook arrives, preventing duplicate records.
        foreach ($uniqueAttachments as $att) {
            try {
                \App\Models\Attachment::create([
                    'filename' => $att['_temp_filename'] ?? basename($att['file_path'] ?? ''),
                    'original_filename' => $att['_temp_original_name'] ?? $att['filename'] ?? 'unknown',
                    'file_path' => $att['_temp_filepath'] ?? $att['file_path'] ?? '',
                    'file_type' => $att['file_type'] ?? 'file',
                    'file_size' => $att['file_size'] ?? 0,
                    'mime_type' => $att['mime_type'] ?? 'application/octet-stream',
                    'attachable_type' => \App\Models\Message::class,
                    'attachable_id' => $mainMessage->id,
                    'uploaded_by' => $options['actual_sender_user_id'] ?? Auth::id(),
                    'is_public' => false,
                ]);
            } catch (\Exception $e) {
                Log::error('Periskope: Failed to create initial attachment record', [
                    'message_id' => $mainMessage->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        $allQueueIds = [];
        
        $firstResult = $mainMessage->metadata['periskope_response'] ?? null;
        if (isset($firstResult['queue_id'])) {
            $allQueueIds[] = $firstResult['queue_id'];
        }

        // 3. Send remaining attachments to Periskope individually
        $periskopeAccount = $this->periskopeService->getAccountForChannel($conversation->channel);
        $sendUrl = $periskopeAccount['send_url'] ?? null;
        $apiToken = $periskopeAccount['api_key'] ?? null;
        $headerPhone = $this->cleanWhatsAppNumber($periskopeAccount['phone'] ?? null);
        
        $chatId = $conversation->integration_id ?: ($conversation->contact_phone ?? $conversation->client?->phone);
        if ($chatId && !str_contains($chatId, '@')) $chatId .= '@c.us';

        for ($i = 1; $i < count($uniqueAttachments); $i++) {
            $att = $uniqueAttachments[$i];
            $mediaPayload = $this->buildPeriskopeMediaPayload($att);
            
            if (!$mediaPayload) continue;

            $payload = [
                'chat_id' => $chatId,
                'message' => '', // Subsequent attachments have no caption
                'media' => $mediaPayload,
            ];

            try {
                $res = Http::withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $apiToken,
                    'x-phone' => $headerPhone
                ])->post($sendUrl, $payload);

                if ($res->successful()) {
                    $data = $res->json();
                    if (isset($data['queue_id'])) {
                        $allQueueIds[] = $data['queue_id'];
                        
                        // ✅ FIX: Update metadata IMMEDIATELY so webhooks can match even if the loop is still running
                        $currentMetadata = $mainMessage->metadata;
                        $currentMetadata['periskope_all_sent_ids'] = $allQueueIds;
                        $mainMessage->update(['metadata' => $currentMetadata]);
                    }
                }
            } catch (\Exception $e) {
                Log::error('Periskope: Failed to send subsequent attachment', [
                    'message_id' => $mainMessage->id,
                    'index' => $i,
                    'error' => $e->getMessage()
                ]);
            }
            
            usleep(300000); // 300ms gap
        }

        // 4. Final metadata sync (ensure everything is consistent)
        $metadata = $mainMessage->metadata;
        $metadata['periskope_all_sent_ids'] = $allQueueIds;
        $mainMessage->update(['metadata' => $metadata]);

        // Fire event now that everything is sent
        event(new \App\Events\ConversationMessageSent($mainMessage));

        return [
            'success' => true,
            'message' => [
                'id' => $mainMessage->id,
                'content' => $mainMessage->content,
                'message_type' => 'outgoing',
                'created_at' => $mainMessage->created_at->toISOString(),
                'attachments' => $mainMessage->messageAttachments->map(fn($a) => [
                    'id' => $a->id,
                    'filename' => $a->original_filename,
                    'file_type' => $a->file_type,
                    'preview_url' => $a->preview_url,
                ])->toArray()
            ],
            'periskope_multi_message' => true, // ✅ Tell controller we handled attachments to prevent duplicates
            'chatwoot_sent' => false,
            'sender_type' => 'agent'
        ];
    }

    private function cleanWhatsAppNumber(?string $value): ?string


    {
        if (!$value) {
            return $value;
        }

        return str_replace(['@s.whatsapp.net', '@g.us', '@lid', '@c.us'], '', $value);
    }

    /**
     * Build Periskope media payload from attachment data
     *
     * Periskope Media API format:
     * {
     *   "type": "image|video|audio|document",
     *   "url": "https://example.com/file.jpg",
     *   "filedata": "",  // base64 encoded file data (optional if url provided)
     *   "filename": ""   // filename for documents
     * }
     */
    private function buildPeriskopeMediaPayload(array $attachment): ?array
    {
        // Check multiple possible URL keys - CRM stores URLs in different fields
        $url = $attachment['url']
            ?? $attachment['data_url']
            ?? $attachment['file_url']
            ?? $attachment['download_url']  // CRM uses this
            ?? $attachment['preview_url']   // CRM also uses this
            ?? null;

        $mimeType = $attachment['mime_type'] ?? $attachment['content_type'] ?? $attachment['type'] ?? null;
        $filename = $attachment['filename'] ?? $attachment['file_name'] ?? $attachment['name'] ?? '';
        $filedata = $attachment['filedata'] ?? $attachment['base64'] ?? $attachment['data'] ?? '';

        // If we have a local file path but no full URL, construct the full URL
        $localFilePath = $attachment['file_path'] ?? null;
        if (empty($url) && !empty($localFilePath)) {
            $url = url('storage/' . $localFilePath);
        }

        // Determine media type from mime type
        $mediaType = $this->getPeriskopeMediaType($mimeType);

        // We need either a URL or base64 file data
        if (empty($url) && empty($filedata)) {
            Log::warning('Periskope media: No URL or filedata provided', [
                'attachment_keys' => array_keys($attachment),
                'attachment_data' => $attachment,
            ]);
            return null;
        }

        // If the URL is a localhost/local URL that Periskope can't access,
        // read the file from local storage and send as base64 filedata instead
        if (!empty($url) && empty($filedata) && $this->isLocalUrl($url)) {
            Log::info('Periskope media: URL is localhost, converting to base64 filedata', [
                'url' => $url,
                'file_path' => $localFilePath,
            ]);

            $fileContent = null;

            // Try to read from local storage path first
            if (!empty($localFilePath) && Storage::disk('public')->exists($localFilePath)) {
                $fileContent = Storage::disk('public')->get($localFilePath);
            } else {
                // Try to extract storage path from the URL
                $urlPath = parse_url($url, PHP_URL_PATH);
                if ($urlPath && str_contains($urlPath, '/storage/')) {
                    $storagePath = substr($urlPath, strpos($urlPath, '/storage/') + strlen('/storage/'));
                    if (Storage::disk('public')->exists($storagePath)) {
                        $fileContent = Storage::disk('public')->get($storagePath);
                    }
                }
            }

            if ($fileContent) {
                $filedata = base64_encode($fileContent);
                $url = ''; // Clear URL since we're using filedata
                Log::info('Periskope media: File read from local storage, encoded as base64', [
                    'filedata_length' => strlen($filedata),
                    'filename' => $filename,
                ]);
            } else {
                Log::warning('Periskope media: Could not read local file for base64 encoding', [
                    'url' => $url,
                    'file_path' => $localFilePath,
                ]);
            }
        }

        $media = [
            'type' => $mediaType,
            'url' => $url ?? '',
            'filedata' => $filedata,
            'filename' => $filename,
        ];

        Log::info('Periskope media payload built', [
            'media_type' => $mediaType,
            'has_url' => !empty($url),
            'url' => !empty($filedata) ? '(using base64 filedata instead)' : $url,
            'has_filedata' => !empty($filedata),
            'filename' => $filename,
            'mime_type' => $mimeType,
        ]);

        return $media;
    }

    /**
     * Check if a URL is a localhost/local URL that external services can't access
     */
    private function isLocalUrl(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!$host) {
            return false;
        }

        $localHosts = ['localhost', '127.0.0.1', '0.0.0.0', '::1'];
        if (in_array($host, $localHosts)) {
            return true;
        }

        // Also check for private IP ranges (192.168.x.x, 10.x.x.x, 172.16-31.x.x)
        if (
            filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_RES_RANGE | FILTER_FLAG_NO_PRIV_RANGE) === false
            && filter_var($host, FILTER_VALIDATE_IP) !== false
        ) {
            return true;
        }

        return false;
    }

    /**
     * Map MIME type to Periskope media type
     */
    private function getPeriskopeMediaType(?string $mimeType): string
    {
        if (!$mimeType) {
            return 'document';
        }

        $mimeType = strtolower($mimeType);

        if (str_starts_with($mimeType, 'image/')) {
            return 'image';
        }

        if (str_starts_with($mimeType, 'video/')) {
            return 'video';
        }

        if (str_starts_with($mimeType, 'audio/')) {
            return 'audio';
        }

        // Everything else is a document
        return 'document';
    }

    /**
     * Get content type from MIME type for message storage
     */
    private function getContentTypeFromMime(?string $mimeType): string
    {
        if (!$mimeType) {
            return 'file';
        }

        $mimeType = strtolower($mimeType);

        if (str_starts_with($mimeType, 'image/')) {
            return 'image';
        }

        if (str_starts_with($mimeType, 'video/')) {
            return 'video';
        }

        if (str_starts_with($mimeType, 'audio/')) {
            return 'audio';
        }

        return 'file';
    }

    /**
     * Send an AI response
     */
    public function sendAiResponse(Conversation $conversation, string $content): array
    {
        try {
            Log::info('Sending AI response via chat interface', [
                'conversation_id' => $conversation->id,
                'content_length' => strlen($content)
            ]);

            if ($conversation->integration_source === 'periskope') {
                return $this->sendPeriskopeMessage($conversation, $content, [
                    'sender_name' => 'AI Assistant',
                    'sender_type' => 'ai',
                    'metadata' => [
                        'ai_response' => true,
                    ],
                ]);
            }

            // Send message to Chatwoot (only 3 parameters: conversationId, message, messageType)
            $chatwootResponse = $this->chatwootService->sendMessage(
                $conversation->chatwoot_id,
                $content,
                'outgoing'
            );

            if (!$chatwootResponse['success']) {
                Log::error('Failed to send AI response via Chatwoot API', [
                    'conversation_id' => $conversation->id,
                    'chatwoot_id' => $conversation->chatwoot_id,
                    'error' => $chatwootResponse['error'] ?? 'Unknown error'
                ]);

                return [
                    'success' => false,
                    'error' => 'Failed to send AI response via Chatwoot API: ' . ($chatwootResponse['error'] ?? 'Unknown error')
                ];
            }

            // Update conversation's last activity
            $conversation->updateLastActivity();

            // Extract Chatwoot response data
            $chatwootMessage = $chatwootResponse['message'] ?? [];

            // Create message in local database with complete Chatwoot data
            $messageData = [
                'content' => $content,
                'chatwoot_id' => $chatwootMessage['id'] ?? $chatwootResponse['message_id'],
                'message_type' => 'outgoing',
                'sender' => [
                    'id' => $chatwootMessage['sender']['id'] ?? null,
                    'name' => $chatwootMessage['sender']['name'] ?? 'AI Assistant',
                    'email' => $chatwootMessage['sender']['email'] ?? null,
                    'type' => 'AI Assistant'
                ],
                'content_type' => $chatwootMessage['content_type'] ?? 'text',
                'status' => $chatwootMessage['status'] ?? 'sent',
                'created_at' => isset($chatwootMessage['created_at']) ?
                    date('Y-m-d H:i:s', $chatwootMessage['created_at']) : null,
                'inbox_id' => $chatwootMessage['inbox_id'] ?? null,
                'conversation_id' => $chatwootMessage['conversation_id'] ?? null,
                'private' => $chatwootMessage['private'] ?? false,
                'source_id' => $chatwootMessage['source_id'] ?? null,
                'content_attributes' => $chatwootMessage['content_attributes'] ?? []
            ];

            $message = Message::createOrUpdateFromWebhook($messageData, $conversation);

            // Refresh the message from database to ensure all fields are loaded
            $message->refresh();

            // Load attachments relationship before firing events
            $message->load('messageAttachments');

            // Fire events for real-time updates
            event(new \App\Events\ConversationMessageSent($message));

            // Send notification for AI responses
            // event(new \App\Events\NewMessageNotification($message, $conversation->user_id));

            Log::info('AI response sent successfully to Chatwoot and stored in database', [
                'conversation_id' => $conversation->id,
                'chatwoot_id' => $chatwootMessage['id'] ?? $chatwootResponse['message_id'],
                'message_id' => $message->id,
                'sender_type' => 'AI Assistant',
                'status' => $message->status
            ]);

            // Return success
            return [
                'success' => true,
                'message' => [
                    'id' => $message->id,
                    'content' => $content,
                    'sender' => [
                        'name' => 'AI Assistant',
                        'email' => null,
                        'type' => 'AI Assistant'
                    ],
                    'message_type' => 'outgoing',
                    'created_at' => $message->created_at->toISOString()
                ],
                'chatwoot_sent' => true,
                'sender_type' => 'AI Assistant'
            ];

        } catch (\Exception $e) {
            Log::error('Error in sendAiResponse', [
                'conversation_id' => $conversation->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'error' => 'Failed to send AI response: ' . $e->getMessage()
            ];
        }
    }


    /**
     * Get formatted message data for API response
     */
    public function formatMessageForResponse(Message $message): array
    {
        return [
            'id' => $message->id,
            'chatwoot_id' => $message->chatwoot_id,
            'content' => $message->content,
            'content_type' => $message->content_type,
            'message_type' => $message->message_type,
            'sender' => [
                'name' => $message->sender_name,
                'email' => $message->sender_email,
                'type' => $message->sender_type,
                'avatar' => $message->sender_avatar_url
            ],
            'attachments' => $message->attachments,
            'status' => $message->status,
            'created_at' => $message->created_at->toISOString(),
            'metadata' => $message->metadata
        ];
    }
    /**
     * Send a message via Telegram Bot API.
     */
    private function sendTelegramMessage(Conversation $conversation, string $content, array $options = []): array
    {
        $senderName = $options['sender_name'] ?? (Auth::check() ? Auth::user()->name : 'Agent');
        $senderEmail = $options['sender_email'] ?? (Auth::check() ? Auth::user()->email : null);
        $senderId = $options['sender_id'] ?? (Auth::check() ? Auth::id() : null);
        $senderUserId = $options['sender_user_id'] ?? (Auth::check() ? Auth::id() : null);
        $actualSenderUserId = $options['actual_sender_user_id'] ?? (Auth::check() ? Auth::id() : null);

        $channel = $conversation->channel;
        $chatId = $conversation->integration_id; // Telegram chat_id stored as integration_id

        if (!$channel || !$chatId) {
            Log::error('Telegram send failed - missing channel or chat_id', [
                'conversation_id' => $conversation->id,
                'has_channel' => !!$channel,
                'chat_id' => $chatId,
            ]);
            return [
                'success' => false,
                'error' => 'Missing Telegram channel or chat_id',
            ];
        }

        $telegramService = app(TelegramService::class);
        $attachments = $options['attachments'] ?? [];
        $hasAttachments = !empty($attachments);
        [$telegramContent, $telegramSendOptions] = $this->buildTelegramTextPayload($content, $options['metadata'] ?? []);

        // Create local message record first (status: sending)
        $messageData = [
            'integration_source' => 'telegram',
            'integration_id' => 'tg_' . $chatId . '_out_' . Str::uuid(),
            'content' => $content,
            'content_type' => $options['content_type'] ?? 'text',
            'message_type' => 'outgoing',
            'sender' => [
                'id' => $senderId,
                'name' => $senderName,
                'email' => $senderEmail,
                'type' => 'agent',
            ],
            'sender_user_id' => $senderUserId,
            'actual_sender_user_id' => $actualSenderUserId,
            'status' => 'sending',
            'created_at' => now()->toDateTimeString(),
            'metadata' => $options['metadata'] ?? [],
        ];

        $message = Message::createOrUpdateFromWebhook($messageData, $conversation);

        // Send via Telegram API
        $telegramResponse = null;
        $telegramResponses = [];
        $sendSuccess = false;

        try {
            if ($hasAttachments) {
                // Send each attachment as a separate Telegram message
                foreach ($attachments as $index => $attachment) {
                    // Support multiple URL keys used across the app
                    $fileUrl = $attachment['url']
                        ?? $attachment['file_url']
                        ?? $attachment['data_url']
                        ?? $attachment['download_url']
                        ?? $attachment['preview_url']
                        ?? null;

                    $mimeType = $attachment['mime_type'] ?? '';
                    // Only include caption/content on the first media message to avoid clutter
                    $caption = $index === 0 && !empty($telegramContent) ? $telegramContent : null;
                    $captionOptions = $caption ? $telegramSendOptions : [];

                    if ($fileUrl) {
                        if (str_contains($mimeType, 'image')) {
                            $telegramResponse = $telegramService->sendPhoto($channel, $chatId, $fileUrl, $caption, $captionOptions);
                        } elseif (str_contains($mimeType, 'video')) {
                            $telegramResponse = $telegramService->sendVideo($channel, $chatId, $fileUrl, $caption, $captionOptions);
                        } elseif (str_contains($mimeType, 'audio')) {
                            $telegramResponse = $telegramService->sendAudio($channel, $chatId, $fileUrl, $caption, $captionOptions);
                        } else {
                            $telegramResponse = $telegramService->sendDocument($channel, $chatId, $fileUrl, $caption, $captionOptions);
                        }

                        if ($telegramResponse !== null) {
                            $telegramResponses[] = $telegramResponse;
                        }
                    }
                }
            } else {
                // Send text message
                $telegramResponse = $telegramService->sendMessage($channel, $chatId, $telegramContent, $telegramSendOptions);
                if ($telegramResponse !== null) {
                    $telegramResponses[] = $telegramResponse;
                }
            }

            $sendSuccess = !empty($telegramResponses);
        } catch (\Exception $e) {
            Log::error('Telegram API send error', [
                'conversation_id' => $conversation->id,
                'error' => $e->getMessage(),
            ]);
        }

        // Update message status
        $newStatus = $sendSuccess ? 'sent' : 'failed';
        $metadata = $message->metadata ?? [];

        if ($sendSuccess && !empty($telegramResponses)) {
            // Use the first Telegram message for primary linkage
            $primaryResponse = $telegramResponses[0];
            $primaryMessageId = $primaryResponse['message_id'] ?? null;

            $metadata['telegram_message_id'] = $primaryMessageId;
            $metadata['telegram_chat_id'] = $chatId;
            $metadata['telegram_message_ids'] = array_values(array_filter(array_map(
                fn($resp) => $resp['message_id'] ?? null,
                $telegramResponses
            )));

            // Update integration_id with the real message ID from Telegram
            $realIntegrationId = $primaryMessageId ? "tg_{$chatId}_{$primaryMessageId}" : $message->integration_id;
            $message->update([
                'status' => $newStatus,
                'integration_id' => $realIntegrationId,
                'metadata' => $metadata,
            ]);
        } else {
            $metadata['telegram_error'] = 'Failed to send via Telegram API';
            $message->update([
                'status' => $newStatus,
                'metadata' => $metadata,
            ]);
        }

        $message->refresh();

        // Update conversation's last activity
        $conversation->updateLastActivity();

        // Fire real-time events
        $message->load('messageAttachments');
        if (!isset($options['suppress_event']) || !$options['suppress_event']) {
            event(new \App\Events\ConversationMessageSent($message));
        }

        Log::info('Telegram message sent', [
            'conversation_id' => $conversation->id,
            'message_id' => $message->id,
            'telegram_success' => $sendSuccess,
            'telegram_message_id' => $telegramResponse['message_id'] ?? null,
        ]);

        return [
            'success' => $sendSuccess,
            'message' => [
                'id' => $message->id,
                'content' => $content,
                'sender' => [
                    'name' => $senderName,
                    'email' => $senderEmail,
                    'type' => 'agent',
                ],
                'message_type' => 'outgoing',
                'created_at' => $message->created_at->toISOString(),
            ],
            'external_sent' => $sendSuccess,
            'chatwoot_sent' => false,
            'sender_type' => $options['sender_type'] ?? 'agent',
            'error' => $sendSuccess ? null : 'Failed to send via Telegram API',
        ];
    }

    private function buildTelegramTextPayload(string $content, array $metadata = []): array
    {
        $formattedHtml = $metadata['original_html'] ?? $metadata['formatted_content'] ?? null;

        if (!empty($metadata['has_formatting']) && $formattedHtml) {
            $telegramHtml = SummaryFormatter::formatEditorHtmlForTelegram($formattedHtml);

            if ($telegramHtml !== '') {
                return [$telegramHtml, ['parse_mode' => 'HTML']];
            }
        }

        return [$content, []];
    }

    /**
     * Build a payload representing a quoted message for replies
     */
    protected function buildQuotedMessagePayload(int $messageId): ?array
    {
        $message = Message::find($messageId);
        if (!$message) {
            return null;
        }

        return Message::buildQuotedPayload($message);
    }
}
