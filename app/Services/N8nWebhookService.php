<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;
use App\Models\Message;
use App\Models\Conversation;
use App\Models\N8nResponse;
use App\Services\ChatwootService;
use App\Models\Meeting;
use App\Services\MessageSendingService;
use App\Services\N8nMessageGroupingService;

class N8nWebhookService
{
    protected string $webhookUrl;
    protected int $timeout;
    protected array $headers;

    protected string $followupWebhookUrl;
    protected bool $useAiForFollowups;

    public function __construct()
    {
        $this->webhookUrl = config('services.n8n.webhook_url', env('N8N_WEBHOOK_URL'));
        $this->followupWebhookUrl = config('services.n8n.followup_webhook_url', $this->webhookUrl);
        $this->useAiForFollowups = config('services.n8n.use_ai_for_followups', false);
        // Increased timeout to 120 seconds for AI processing
        $this->timeout = config('services.n8n.timeout', 120);
        $this->headers = [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];

        // Add authentication headers if configured
        if ($apiKey = config('services.n8n.api_key', env('N8N_API_KEY'))) {
            $this->headers['Authorization'] = 'Bearer ' . $apiKey;
        }
    }

    /**
     * Send message to n8n webhook and get response
     */
    public function sendMessage(Message $message, Conversation $conversation): array
    {
        $groupingService = app(N8nMessageGroupingService::class);
        if ($groupingService->shouldGroup($message)) {
            return $groupingService->queueMessage($message, $conversation);
        }

        return $this->sendMessageChunkToN8n($message, $conversation);
    }

    /**
     * Send message chunk directly to n8n webhook (used by grouping service/job too).
     */
    public function sendMessageChunk(Message $message, Conversation $conversation, array $payloadOverrides = []): array
    {
        return $this->sendMessageChunkToN8n($message, $conversation, $payloadOverrides);
    }

    /**
     * Send message chunk to n8n webhook and return response.
     */
    protected function sendMessageChunkToN8n(Message $message, Conversation $conversation, array $payloadOverrides = []): array
    {
        $startTime = microtime(true);

        // Ensure conversation has client and user relationships loaded
        $this->loadConversationRelationships($conversation);

        $payload = $this->buildPayload($message, $conversation);

        // Determine webhook based on channel
        $channelName = $conversation->channel?->name ?? '';
        $isAllianceChannel = in_array($channelName, ['alliancerecruitmentagency', 'Alliance Recruitment Agency', 'crmagent01bot', 'Alliance Sales WhatsApp - Peri']);

        // Use Alliance webhook if it's an Alliance channel and configured
        if ($isAllianceChannel && config('services.n8n-alliance.webhook_url') && config('services.n8n-alliance.enabled', true)) {
            $webhookUrl = config('services.n8n-alliance.webhook_url');
            $headers = ['Content-Type' => 'application/json', 'Accept' => 'application/json'];
            if ($allianceApiKey = config('services.n8n-alliance.api_key')) {
                $headers['Authorization'] = 'Bearer ' . $allianceApiKey;
            }
            Log::info('Using Alliance n8n', ['channel' => $channelName]);
        } else {
            $webhookUrl = $this->webhookUrl;
            $headers = $this->headers;
        }

        // Create N8nResponse record
        $n8nResponse = $this->createN8nResponseRecord($message, $conversation, $payload, $webhookUrl);

        try {
            $response = Http::timeout($this->timeout)
                ->retry(2, 1000)
                ->withHeaders($headers)
                ->post($webhookUrl, $payload);

            $responseTime = (microtime(true) - $startTime) * 1000;

            if ($response->successful()) {
                return $this->handleSuccessfulResponse($response, $n8nResponse, $message, $conversation, $responseTime);
            }

            return $this->handleFailedResponse($response, $n8nResponse, $message, $responseTime);
        } catch (\Exception $e) {
            return $this->handleException($e, $n8nResponse, $message, $startTime);
        }
    }

    /**
     * Resolve n8n webhook URL and headers based on conversation/channel.
     */
    protected function resolveWebhookConfig(Conversation $conversation): array
    {
        $channelName = $conversation->channel?->name ?? '';
        $isAllianceChannel = in_array($channelName, ['alliancerecruitmentagency', 'Alliance Recruitment Agency', 'crmagent01bot']);

        if ($isAllianceChannel && config('services.n8n-alliance.webhook_url') && config('services.n8n-alliance.enabled', true)) {
            $webhookUrl = config('services.n8n-alliance.webhook_url');
            $headers = ['Content-Type' => 'application/json', 'Accept' => 'application/json'];
            if ($allianceApiKey = config('services.n8n-alliance.api_key')) {
                $headers['Authorization'] = 'Bearer ' . $allianceApiKey;
            }
            Log::info('Using Alliance n8n', ['channel' => $channelName]);

            return [$webhookUrl, $headers];
        }

        return [$this->webhookUrl, $this->headers];
    }

    /**
     * Load conversation relationships if not loaded
     */
    protected function loadConversationRelationships(Conversation $conversation): void
    {
        if (!$conversation->relationLoaded('client')) {
            $conversation->load('client');
        }
        if (!$conversation->relationLoaded('user')) {
            $conversation->load('user');
        }
    }

    /**
     * Create N8nResponse record
     */
    protected function createN8nResponseRecord(Message $message, Conversation $conversation, array $payload, string $webhookUrl = null): N8nResponse
    {
        return N8nResponse::create([
            'message_id' => $message->id,
            'conversation_id' => $conversation->id,
            'request_payload' => $payload,
            'request_url' => $webhookUrl ?? $this->webhookUrl,
            'request_sent_at' => now(),
            'success' => false,
        ]);
    }

    /**
     * Handle successful n8n response
     */
    protected function handleSuccessfulResponse($response, N8nResponse $n8nResponse, Message $message, Conversation $conversation, float $responseTime): array
    {
        $responseData = $response->json();

        Log::info('n8n response data received', [
            'message_id' => $message->id,
            'n8n_response_id' => $n8nResponse->id,
            'response_type' => gettype($responseData)
        ]);

        // Extract content first
        $extractedContent = $this->extractResponseContent($responseData);

        // Update N8nResponse with successful response and extracted content
        $n8nResponse->update([
            'success' => true,
            'status_code' => $response->status(),
            'response_data' => $responseData,
            'raw_response' => $response->body(),
            'response_time_ms' => round($responseTime),
        ]);

        // Warn if n8n returns EVENT_RECEIVED
        if ($extractedContent === 'EVENT_RECEIVED') {
            Log::warning('n8n workflow returning EVENT_RECEIVED instead of dynamic response', [
                'message_id' => $message->id,
                'note' => 'n8n workflow needs to be configured to return actual responses'
            ]);
        }

        $clientResponse = null;
        if ($extractedContent) {
            $n8nResponse->markAsProcessed($extractedContent);
            // Send response back to client (already extracted, no need to extract again)
            $clientResponse = $this->sendExtractedContentToClient($extractedContent, $conversation, $n8nResponse);
        } else {
            Log::warning('Could not extract content from n8n response', [
                'message_id' => $message->id,
                'n8n_response_id' => $n8nResponse->id
            ]);
        }

        return [
            'success' => true,
            'status_code' => $response->status(),
            'response' => $responseData,
            'n8n_response_id' => $n8nResponse->id,
            'response_time_ms' => round($responseTime),
            'extracted_content' => $extractedContent,
            'client_response' => $clientResponse,
        ];
    }

    /**
     * Handle failed n8n response
     */
    protected function handleFailedResponse($response, N8nResponse $n8nResponse, Message $message, float $responseTime): array
    {
        $n8nResponse->update([
            'success' => false,
            'status_code' => $response->status(),
            'raw_response' => $response->body(),
            'error_message' => 'HTTP request failed with status ' . $response->status(),
            'response_time_ms' => round($responseTime),
        ]);

        Log::error('n8n webhook request failed', [
            'message_id' => $message->id,
            'n8n_response_id' => $n8nResponse->id,
            'status_code' => $response->status()
        ]);

        return [
            'success' => false,
            'status_code' => $response->status(),
            'error' => 'HTTP request failed',
            'n8n_response_id' => $n8nResponse->id,
            'response_time_ms' => round($responseTime),
        ];
    }

    /**
     * Handle exception during n8n request
     */
    protected function handleException(\Exception $e, N8nResponse $n8nResponse, Message $message, float $startTime): array
    {
        $responseTime = (microtime(true) - $startTime) * 1000;

        $errorMessage = $e->getMessage();
        $isTimeout = str_contains($errorMessage, 'timed out') || str_contains($errorMessage, 'cURL error 28');

        $n8nResponse->update([
            'success' => false,
            'error_message' => $errorMessage,
            'response_time_ms' => round($responseTime),
        ]);

        $logData = [
            'message_id' => $message->id,
            'n8n_response_id' => $n8nResponse->id,
            'error' => $errorMessage,
            'response_time_ms' => round($responseTime),
            'webhook_url' => $this->webhookUrl,
            'timeout_seconds' => $this->timeout,
        ];

        if ($isTimeout) {
            $logData['error_type'] = 'TIMEOUT';
            $logData['troubleshooting'] = [
                '1. Check if N8N workflow is responding',
                '2. Check N8N execution logs for errors',
                '3. Verify AI Agent tools are configured correctly',
                '4. Consider increasing timeout in .env (N8N_TIMEOUT)',
                '5. Check N8N server status and connectivity',
            ];
        }

        Log::error('Exception occurred while sending to n8n webhook', $logData);

        return [
            'success' => false,
            'error' => $errorMessage,
            'exception' => get_class($e),
            'n8n_response_id' => $n8nResponse->id,
            'response_time_ms' => round($responseTime),
            'is_timeout' => $isTimeout,
        ];
    }

    /**
     * Build payload for n8n webhook
     */
    protected function buildPayload(Message $message, Conversation $conversation, array $overrides = []): array
    {
        Log::info('Building payload for n8n webhook', [
            'conversation' => $conversation->toArray()
        ]);

        // get meeting data for the client
        $meetingData = Meeting::where('client_id', $conversation->clients_id)->first();
        if($meetingData){
            $meetingData = $meetingData->toArray();
        }else{
            $meetingData = [];
        }

        //client name - message content with all messages in the conversation incoming or outgoing i need send to n8n ai
        // Get last 800 messages in conversation (excluding 'system') to prevent payload bloat
        // This improves performance and reduces timeout risk
        // $history = Message::where('conversation_id', $conversation->id)
        //     ->where('sender_type', '!=', 'system')
        //     ->orderBy('created_at', 'desc')
        //     ->limit(800)
        //     ->get()
        //     ->reverse()
        //     ->map(function ($msg) {
        //         $type = $msg->sender_type === 'contact' ? 'User' : 'AI';
        //         return "{$type}: {$msg->content}";
        //     })
        //     ->implode("\n\n");
        $messageContent = $overrides['content_override'] ?? $message->content;
        $groupedMessageIds = $overrides['grouped_message_ids'] ?? null;
        $groupedMessageCount = $overrides['grouped_message_count'] ?? null;

        return [
            'event' => 'client_message_received',
            'timestamp' => now()->toISOString(),
            // 'history' => $history,
            'meeting' => $meetingData,
            'client' => [
                'id' => $conversation->clients_id,
                'name' => $conversation->client?->name,
                'email' => $conversation->client?->email,
                'phone' => $conversation->client?->formatted_phone ?? $conversation->client?->phone,
            ],
            'message' => [
                // 'id' => $message->id,
                // 'chatwoot_id' => $message->chatwoot_id,
                'content' => $messageContent,
                // 'content_type' => $message->content_type,
                'message_type' => $message->message_type,
                // 'sender_type' => $message->sender_type,
                // 'sender_name' => $message->sender_name,
                // 'sender_email' => $message->sender_email,
                // 'attachments' => $message->attachments,
                // 'metadata' => $message->metadata,
                // 'created_at' => $message->created_at->toISOString(),
                // 'chatwoot_created_at' => $message->chatwoot_created_at?->toISOString(),
                'is_grouped' => !empty($groupedMessageIds),
                'grouped_message_ids' => $groupedMessageIds,
                'grouped_message_count' => $groupedMessageCount,
                'grouping_window_seconds' => $overrides['grouping_window_seconds'] ?? null,
            ],
            'conversation' => [
                'id' => $conversation->id,
                // 'chatwoot_id' => $conversation->chatwoot_id,
                // 'display_id' => $conversation->display_id,
                // 'status' => $conversation->status,
                // 'priority' => $conversation->priority,
                // 'channel_name' => $conversation->channel_name,
                // 'channel_type' => $conversation->channel_type,
                // 'clients_id' => $conversation->clients_id,
                // 'contact_name' => $conversation->client?->display_name ?? 'Unknown Contact',
                // 'contact_email' => $conversation->client?->email,
                // 'contact_phone' => $conversation->client?->phone,
                // 'user_id' => $conversation->user_id,
                // 'assigned_agent_name' => $conversation->user?->name,
                // 'assigned_agent_email' => $conversation->user?->email,
                // 'last_activity_at' => $conversation->last_activity_at?->toISOString(),
            ],
            'crm' => [
                'system' => 'ais-crm-agent',
                'version' => '1.0',
                'webhook_source' => 'chatwoot'
            ]
        ];
    }

    /**
     * Test n8n webhook connectivity
     */
    public function testConnection(): array
    {
        try {
            $testPayload = [
                'event' => 'connection_test',
                'timestamp' => now()->toISOString(),
                'test' => true
            ];

            $response = Http::timeout($this->timeout)
                ->withHeaders($this->headers)
                ->post($this->webhookUrl, $testPayload);

            return [
                'success' => $response->successful(),
                'status_code' => $response->status(),
                'response' => $response->json(),
                'webhook_url' => $this->webhookUrl
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'webhook_url' => $this->webhookUrl
            ];
        }
    }

    /**
     * Send response back to client via Chatwoot and store as message
     * Legacy method - extracts content first
     */
    public function sendResponseToClient($n8nResponse, Conversation $conversation, N8nResponse $n8nResponseRecord = null): array
    {
        $responseContent = $this->extractResponseContent($n8nResponse);

        if (empty($responseContent)) {
            Log::warning('No response content found in n8n response', [
                'conversation_id' => $conversation->id
            ]);
            return ['success' => false, 'error' => 'No response content'];
        }

        return $this->sendExtractedContentToClient($responseContent, $conversation, $n8nResponseRecord);
    }

    /**
     * Send already-extracted content to client (avoids re-extraction)
     */
    protected function sendExtractedContentToClient(string $responseContent, Conversation $conversation, N8nResponse $n8nResponseRecord = null): array
    {
        try {
            Log::info('Sending n8n response to client', [
                'conversation_id' => $conversation->id,
                'response_length' => strlen($responseContent)
            ]);

            // Use the unified MessageSendingService for consistency
            $messageSendingService = app(MessageSendingService::class);
            $result = $messageSendingService->sendAiResponse($conversation, $responseContent);

            if (!$result['success']) {
                Log::error('Failed to send AI response', [
                    'conversation_id' => $conversation->id,
                    'error' => $result['error']
                ]);
                return [
                    'success' => false,
                    'error' => $result['error'],
                    'content' => $responseContent
                ];
            }

            $aiMessage = $result['message'];

            // Mark n8n response as sent to client
            if ($n8nResponseRecord) {
                $n8nResponseRecord->markAsSentToClient();
            }

            Log::info('n8n response sent successfully to client', [
                'conversation_id' => $conversation->id,
                'message_id' => $aiMessage['id'],
                'sender_type' => $result['sender_type']
            ]);

            return [
                'success' => true,
                'message' => 'Response sent to client successfully',
                'content' => $responseContent,
                'ai_message_id' => $aiMessage['id'],
                'chatwoot_sent' => $result['chatwoot_sent'],
                'sender_type' => $result['sender_type']
            ];

        } catch (\Exception $e) {
            Log::error('Failed to send response to client', [
                'conversation_id' => $conversation->id,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }


    /**
     * Extract response content from n8n response
     */
    protected function extractResponseContent($n8nResponse): ?string
    {
        // If it's a simple string response (common for n8n webhooks)
        if (is_string($n8nResponse)) {
            return $n8nResponse;
        }

        // If it's not an array, we can't process it further
        if (!is_array($n8nResponse)) {
            return null;
        }

        // Handle array responses from n8n (like [{"output": "response"}])
        if (isset($n8nResponse[0]) && is_array($n8nResponse[0])) {
            // Check for "output" field in first array element
            if (isset($n8nResponse[0]['output']) && is_string($n8nResponse[0]['output'])) {
                return $n8nResponse[0]['output'];
            }
            // Check other common fields in first array element
            if (isset($n8nResponse[0]['response']) && is_string($n8nResponse[0]['response'])) {
                return $n8nResponse[0]['response'];
            }
            if (isset($n8nResponse[0]['message']) && is_string($n8nResponse[0]['message'])) {
                return $n8nResponse[0]['message'];
            }
        }

        // Check common response structures for direct array responses
        if (isset($n8nResponse['output'])) {
            return is_string($n8nResponse['output']) ? $n8nResponse['output'] : null;
        }

        if (isset($n8nResponse['response'])) {
            return is_string($n8nResponse['response']) ? $n8nResponse['response'] : null;
        }

        if (isset($n8nResponse['message'])) {
            return is_string($n8nResponse['message']) ? $n8nResponse['message'] : null;
        }

        if (isset($n8nResponse['content'])) {
            return is_string($n8nResponse['content']) ? $n8nResponse['content'] : null;
        }

        if (isset($n8nResponse['reply'])) {
            return is_string($n8nResponse['reply']) ? $n8nResponse['reply'] : null;
        }

        return null;
    }

    /**
     * Test extraction method for debugging
     */
    public function testExtraction($n8nResponse): ?string
    {
        return $this->extractResponseContent($n8nResponse);
    }

    /**
     * Check if AI should be used for follow-up template selection
     */
    public function shouldUseAiForFollowups(): bool
    {
        return $this->useAiForFollowups && config('services.n8n.enabled', true);
    }

    /**
     * Send available templates to N8N and get AI-selected template
     *
     * @param \App\Models\FollowUp $followUp
     * @param array $availableTemplates Array of templates with their content
     * @return array|null Returns ['success' => bool, 'template' => string, 'template_code' => string] or null on failure
     */
    public function selectFollowupTemplate($followUp, array $availableTemplates): ?array
    {
        if (!$this->shouldUseAiForFollowups()) {
            Log::info('N8N AI for follow-ups is disabled, skipping template selection');
            return null;
        }

        $startTime = microtime(true);

        try {
            // Build payload for template selection
            $payload = $this->buildFollowupTemplatePayload($followUp, $availableTemplates);

            Log::info('Sending follow-up templates to N8N for AI selection', [
                'follow_up_id' => $followUp->id,
                'follow_up_order' => $followUp->follow_up_order,
                'template_count' => count($availableTemplates),
                'webhook_url' => $this->followupWebhookUrl
            ]);

            $response = Http::timeout($this->timeout)
                ->retry(2, 1000)
                ->withHeaders($this->headers)
                ->post($this->followupWebhookUrl, $payload);

            $responseTime = (microtime(true) - $startTime) * 1000;

            if ($response->successful()) {
                $responseData = $response->json();

                Log::info('N8N template selection response received', [
                    'follow_up_id' => $followUp->id,
                    'response_time_ms' => round($responseTime),
                    'response_type' => gettype($responseData)
                ]);

                // Extract selected template from response
                $selectedTemplate = $this->extractSelectedTemplate($responseData);

                if ($selectedTemplate) {
                    // VALIDATION: Ensure the AI selected a template that actually exists
                    $templateCode = $selectedTemplate['template_code'] ?? null;

                    if ($templateCode) {
                        // Check if the selected template code exists in available templates
                        $templateExists = collect($availableTemplates)->contains('code', $templateCode);

                        // add default template if template does not exist
                        if (!$templateExists) {
                            if($followUp->conversation->channel_type == 'whatsapp') {
                                // first template for whatsapp from database
                                $templateExists = $templateExists || \App\Models\WhatsappTemplate::where('status', 'APPROVED')->first();
                                log::info(' General template exists', ['template_exists' => $templateExists]);
                                if($templateExists){
                                    $templateCode = 'general_temp_ais';
                                }
                            }else{
                                // first template for other channels from database
                                $templateExists = $templateExists || \App\Models\CustomFollowupTemplate::where('is_active', true)->first();
                                log::info(' Followup 1 template exists', ['template_exists' => $templateExists]);
                                if($templateExists){
                                    $templateCode = 'followup_1';
                                }
                            }
                        }

                        if (!$templateExists) {
                            Log::error('N8N AI selected a template that does not exist in available templates', [
                                'follow_up_id' => $followUp->id,
                                'selected_template_code' => $templateCode,
                                'available_template_codes' => array_column($availableTemplates, 'code'),
                                'reason' => $selectedTemplate['reason'] ?? 'none'
                            ]);

                            // Don't use invalid template - return null to fallback to normal flow
                            return null;
                        }
                    }

                    Log::info('N8N selected template for follow-up', [
                        'follow_up_id' => $followUp->id,
                        'template_code' => $selectedTemplate['template_code'] ?? 'unknown',
                        'template_length' => strlen($selectedTemplate['template'] ?? ''),
                        'response_time_ms' => round($responseTime),
                        'validation' => $templateCode ? 'passed' : 'no_code_provided'
                    ]);

                    return [
                        'success' => true,
                        'template' => $selectedTemplate['template'],
                        'template_code' => $selectedTemplate['template_code'] ?? null,
                        'reason' => $selectedTemplate['reason'] ?? null,
                        'response_time_ms' => round($responseTime)
                    ];
                } else {
                    Log::warning('Could not extract selected template from N8N response', [
                        'follow_up_id' => $followUp->id,
                        'response_data' => $responseData
                    ]);
                    return null;
                }
            } else {
                Log::error('N8N template selection request failed', [
                    'follow_up_id' => $followUp->id,
                    'status_code' => $response->status(),
                    'response_time_ms' => round($responseTime)
                ]);
                return null;
            }

        } catch (\Exception $e) {
            $responseTime = (microtime(true) - $startTime) * 1000;

            Log::error('Exception during N8N template selection', [
                'follow_up_id' => $followUp->id,
                'error' => $e->getMessage(),
                'response_time_ms' => round($responseTime)
            ]);

            return null;
        }
    }

    /**
     * Build payload for follow-up template selection
     */
    protected function buildFollowupTemplatePayload($followUp, array $availableTemplates): array
    {
        // Get conversation history (last 20 messages to keep payload reasonable)
        $messages = Message::where('conversation_id', $followUp->conversation_id)
            ->where('sender_type', '!=', 'system')
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get()
            ->reverse();

        // Build history as string
        $history = $messages->map(function ($msg) {
            $type = $msg->sender_type === 'contact' ? 'User' : 'AI';
            return "{$type}: {$msg->content}";
        })->implode("\n\n");

        // Get last user message and last AI response
        $lastUserMessage = $messages->where('sender_type', 'contact')->last();
        $lastAiResponse = $messages->where('sender_type', '!=', 'contact')->last();

        // Calculate hours since last contact
        $hoursSinceContact = $followUp->client_last_message_time
            ? now()->diffInHours($followUp->client_last_message_time)
            : 0;

        // Convert templates array to object format (keyed by code)
        $templatesObject = [];
        foreach ($availableTemplates as $template) {
            $templatesObject[$template['code']] = [
                'title' => $template['title'],
                'content' => $template['content'],
                'type' => $template['type'],
                'order' => $template['order'] ?? null
            ];
        }
        // Get conversation tags and convert to object format
        $conversation = Conversation::find($followUp->conversation_id);
        $tagsObject = new \stdClass();

        if ($conversation && $conversation->tags && $conversation->tags->count() > 0) {
            foreach ($conversation->tags as $tag) {
                $tagsObject->{$tag->name} = [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'description' => $tag->description ?? '',
                ];
            }
        }

        return [
            'event' => 'followup_template_selection',
            'timestamp' => now()->toISOString(),
            'history' => $history,
            'last_user_message' => $lastUserMessage?->content ?? '',
            'last_ai_response' => $lastAiResponse?->content ?? '',
            'hours_since_contact' => $hoursSinceContact,
            'tags' => $tagsObject, // Object with tag names as keys
            'follow_up' => [
                'id' => $followUp->id,
                'order' => $followUp->follow_up_order,
                'order_number' => str_replace('followup', '', $followUp->follow_up_order),
                'scheduled_time' => $followUp->follow_up_time?->toISOString(),
                'client_last_message_time' => $followUp->client_last_message_time?->toISOString(),
            ],
            'client' => [
                'id' => $followUp->client_id,
                'name' => $followUp->client?->full_name ?? 'Unknown',
                'first_name' => $followUp->client?->first_name,
                'last_name' => $followUp->client?->last_name,
                'email' => $followUp->client?->email,
                'phone' => $followUp->client?->phone,
            ],
            'conversation' => [
                'id' => $followUp->conversation_id,
                'chatwoot_id' => $followUp->conversation?->chatwoot_id,
                'status' => $followUp->conversation?->status,
                'channel_type' => $followUp->conversation?->channel_type,
                'channel_name' => $followUp->conversation?->channel_name,
            ],
            'available_templates' => $templatesObject,
            'templates_array' => $availableTemplates, // Keep array version for compatibility
            'template_count' => count($availableTemplates),
            'crm' => [
                'system' => 'ais-crm-agent',
                'version' => '1.0',
                'feature' => 'ai_followup_template_selection'
            ]
        ];
    }

    /**
     * Extract selected template from N8N response
     * Supports multiple response formats including AI Agent structured responses
     */
    protected function extractSelectedTemplate($n8nResponse): ?array
    {
        // If it's a simple string response, assume it's the template
        if (is_string($n8nResponse)) {
            return [
                'template' => $n8nResponse,
                'template_code' => null,
                'reason' => null
            ];
        }

        if (!is_array($n8nResponse)) {
            return null;
        }

        // Handle array responses from n8n (like [{"message": {...}, "decision": {...}}])
        if (isset($n8nResponse[0]) && is_array($n8nResponse[0])) {
            $firstElement = $n8nResponse[0];

            // Check for AI Agent structured response with template selection
            if (isset($firstElement['message']) && is_array($firstElement['message'])) {
                // N8N should return template_code to select from database
                if (isset($firstElement['message']['template_code']) && is_string($firstElement['message']['template_code'])) {
                    return [
                        'template' => null, // Will be fetched from database
                        'template_code' => $firstElement['message']['template_code'],
                        'reason' => $firstElement['decision']['reasoning'] ?? $firstElement['analysis']['key_points'] ?? null,
                        'selected_by_ai' => true
                    ];
                }

                // Fallback: If AI sent personalized_message (old behavior)
                if (isset($firstElement['message']['personalized_message']) && is_string($firstElement['message']['personalized_message'])) {
                    return [
                        'template' => $firstElement['message']['personalized_message'],
                        'template_code' => $firstElement['message']['template_code'] ?? $firstElement['decision']['selected_template'] ?? null,
                        'reason' => $firstElement['decision']['reasoning'] ?? $firstElement['analysis']['key_points'] ?? null,
                        'selected_by_ai' => true
                    ];
                }
            }

            // Check for template in first array element
            if (isset($firstElement['template']) && is_string($firstElement['template'])) {
                return [
                    'template' => $firstElement['template'],
                    'template_code' => $firstElement['template_code'] ?? $firstElement['selected_template'] ?? null,
                    'reason' => $firstElement['reason'] ?? $firstElement['selection_reason'] ?? null
                ];
            }

            // Check for selected_template field
            if (isset($firstElement['selected_template']) && is_string($firstElement['selected_template'])) {
                return [
                    'template' => $firstElement['selected_template'],
                    'template_code' => $firstElement['template_code'] ?? null,
                    'reason' => $firstElement['reason'] ?? null
                ];
            }
        }

        // Check for AI Agent structured response at root level
        if (isset($n8nResponse['message']) && is_array($n8nResponse['message'])) {
            // N8N should return template_code to select from database
            if (isset($n8nResponse['message']['template_code']) && is_string($n8nResponse['message']['template_code'])) {
                return [
                    'template' => null, // Will be fetched from database
                    'template_code' => $n8nResponse['message']['template_code'],
                    'reason' => $n8nResponse['decision']['reasoning'] ?? $n8nResponse['analysis']['key_points'] ?? null,
                    'selected_by_ai' => true
                ];
            }

            // Fallback: If AI sent personalized_message
            if (isset($n8nResponse['message']['personalized_message']) && is_string($n8nResponse['message']['personalized_message'])) {
                return [
                    'template' => $n8nResponse['message']['personalized_message'],
                    'template_code' => $n8nResponse['message']['template_code'] ?? $n8nResponse['decision']['selected_template'] ?? null,
                    'reason' => $n8nResponse['decision']['reasoning'] ?? $n8nResponse['analysis']['key_points'] ?? null,
                    'selected_by_ai' => true
                ];
            }
        }

        // Check direct object response
        if (isset($n8nResponse['template']) && is_string($n8nResponse['template'])) {
            return [
                'template' => $n8nResponse['template'],
                'template_code' => $n8nResponse['template_code'] ?? $n8nResponse['selected_template'] ?? null,
                'reason' => $n8nResponse['reason'] ?? $n8nResponse['selection_reason'] ?? null
            ];
        }

        // Check for selected_template field
        if (isset($n8nResponse['selected_template']) && is_string($n8nResponse['selected_template'])) {
            return [
                'template' => $n8nResponse['selected_template'],
                'template_code' => $n8nResponse['template_code'] ?? null,
                'reason' => $n8nResponse['reason'] ?? null
            ];
        }

        // Try other common field names (but NOT 'message' as it might be an object)
        $commonFields = ['content', 'response', 'output', 'text', 'personalized_message'];
        foreach ($commonFields as $field) {
            if (isset($n8nResponse[$field]) && is_string($n8nResponse[$field])) {
                return [
                    'template' => $n8nResponse[$field],
                    'template_code' => $n8nResponse['template_code'] ?? null,
                    'reason' => $n8nResponse['reason'] ?? null
                ];
            }
        }

        return null;
    }

    // send conversation to n8n for summary
    public function sendConversationToN8n($conversation)
    {
        $url = 'https://aisn8n.aistechnolabs.pro/webhook/ai-summary';
        try {
            $payload = $this->buildConversationSummaryPayload($conversation);
            $response = Http::timeout($this->timeout)
                ->retry(2, 1000)
                ->withHeaders($this->headers)
                ->post($url, $payload);
            return $response->json();
        }
        catch (\Exception $e) {
            Log::error('Error sending conversation to n8n: ' . $e->getMessage());
            return false;
        }
    }

    // build payload for conversation summary
    protected function buildConversationSummaryPayload($conversation)
    {
        return [
            'event' => 'last_24_hours_summary',
            'timestamp' => now()->toISOString(),
            'conversation' => $conversation,
            'crm' => [
                'system' => 'ais-crm-agent',
                'version' => '1.0',
                'feature' => 'last_24_hours_summary'
            ]
        ];
    }
}
