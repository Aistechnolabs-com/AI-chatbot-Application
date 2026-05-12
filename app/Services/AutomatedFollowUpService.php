<?php

namespace App\Services;

use App\Models\FollowUp;
use App\Models\FollowUpTime;
use App\Models\Conversation;
use App\Models\Client;
use App\Models\Meeting;
use App\Services\ChatwootService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AutomatedFollowUpService
{
    protected ChatwootService $chatwootService;

    public function __construct(ChatwootService $chatwootService)
    {
        $this->chatwootService = $chatwootService;
    }

    /**
     * Process due follow-ups - this runs continuously without cron
     */
    public function processDueFollowUps(): array
    {
        Log::info('DEBUG: AutomatedFollowUpService.processDueFollowUps() called');
        file_put_contents('/tmp/debug_followup.log', date('Y-m-d H:i:s') . ' - AutomatedFollowUpService.processDueFollowUps() called' . PHP_EOL, FILE_APPEND);

        $processedCount = 0;
        $errorCount = 0;
        $errors = [];

        try {
            // Get all pending follow-ups that are due and the client has AI followup enabled
            $dueFollowUps = FollowUp::pending()
                ->where('follow_up_time', '<=', now())
                ->with(['client', 'conversation'])
                ->whereHas('client', function($query) {
                    $query->where('ai_followup', true);
                })
                ->get();

            foreach ($dueFollowUps as $followUp) {
                try {
                    // Skip if client has a scheduled meeting
                    // if ($this->hasScheduledMeeting($followUp->client_id)) {
                    //     Log::info('Skipping follow-up - client has scheduled meeting', [
                    //         'follow_up_id' => $followUp->id,
                    //         'client_id' => $followUp->client_id
                    //     ]);
                    //     continue;
                    // }

                    // Skip if conversation doesn't exist
                    // if (!$followUp->conversation) {
                    //     Log::warning('Skipping follow-up - conversation not found', [
                    //         'follow_up_id' => $followUp->id,
                    //         'conversation_id' => $followUp->conversation_id
                    //     ]);
                    //     continue;
                    // }

                    // Process the follow-up
                    $result = $this->processFollowUp($followUp);

                    if ($result) {
                        $processedCount++;
                        Log::info('Follow-up processed successfully', [
                            'follow_up_id' => $followUp->id,
                            'client_name' => $followUp->client->full_name ?? 'Unknown',
                            'follow_up_order' => $followUp->follow_up_order
                        ]);
                    } else {
                        $errorCount++;
                        $errors[] = "Failed to process follow-up ID: {$followUp->id}";
                    }

                } catch (\Exception $e) {
                    $errorCount++;
                    $error = "Error processing follow-up ID {$followUp->id}: " . $e->getMessage();
                    $errors[] = $error;
                    Log::error($error, ['trace' => $e->getTraceAsString()]);
                }
            }

            $result = [
                'processed' => $processedCount,
                'errors' => $errorCount,
                'error_details' => $errors,
                'message' => "Processed {$processedCount} follow-ups with {$errorCount} errors"
            ];

            Log::info('Follow-up processing completed', $result);
            return $result;

        } catch (\Exception $e) {
            Log::error('Error in follow-up processing: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'processed' => $processedCount,
                'errors' => $errorCount + 1,
                'error_details' => array_merge($errors, [$e->getMessage()]),
                'message' => 'Processing failed with exception'
            ];
        }
    }

    /**
     * Process a single follow-up
     */
    protected function processFollowUp(FollowUp $followUp): bool
    {
        try {
            // Check if conversation is archived
            if ($followUp->conversation && $followUp->conversation->status === 'archived') {
                Log::info('Skipping follow-up - conversation is archived', [
                    'follow_up_id' => $followUp->id,
                    'conversation_id' => $followUp->conversation->id,
                    'conversation_status' => $followUp->conversation->status
                ]);
                return false;
            }

            // Check if client has AI followup enabled BEFORE making any n8n calls
            if (!$followUp->client->ai_followup) {
                Log::info('Client has AI followup disabled, skipping follow-up processing', [
                    'follow_up_id' => $followUp->id,
                    'client_id' => $followUp->client->id
                ]);
                return false;
            }

            // Get the appropriate message template
            $message = $this->getFollowUpMessage($followUp);
            if (!$message) {
                Log::info('No message found, skipping processing', [
                    'follow_up_id' => $followUp->id
                ]);
                return false;
            }

            // Check if N8N AI is enabled for follow-ups
            if (!config('services.n8n.use_ai_for_followups', false)) {
                Log::info('N8N AI is disabled, skipping N8N template selection', [
                    'follow_up_id' => $followUp->id
                ]);
                return false;
            }

            // Send the message via Chatwoot
            $result = $this->chatwootService->sendMessage(
                $followUp->conversation->chatwoot_id,
                $message
            );

            if (!$result['success']) {
                Log::error('Failed to send follow-up message', [
                    'follow_up_id' => $followUp->id,
                    'conversation_id' => $followUp->conversation->chatwoot_id,
                    'error' => $result['error'] ?? 'Unknown error'
                ]);

                // If authentication failed even after retry, mark the follow-up as failed
                // but don't mark as completed - it will be retried in the next cycle
                Log::warning('Follow-up message will be retried in next cycle', [
                    'follow_up_id' => $followUp->id,
                    'next_attempt' => now()->addMinutes(5)->toDateTimeString()
                ]);

                return false;
            }

            Log::info('Follow-up message sent successfully', [
                'follow_up_id' => $followUp->id,
                'conversation_id' => $followUp->conversation->chatwoot_id,
                'message_id' => $result['message_id'] ?? 'unknown'
            ]);

            // Schedule next follow-up or mark as completed
            $this->scheduleNextFollowUp($followUp);

            return true;

        } catch (\Exception $e) {
            Log::error('Error processing individual follow-up: ' . $e->getMessage(), [
                'follow_up_id' => $followUp->id
            ]);
            return false;
        }
    }

    /**
     * Get follow-up message from templates or default
     */
    protected function getFollowUpMessage(FollowUp $followUp): string
    {
        try {
            Log::info('DEBUG: getFollowUpMessage called', [
                'follow_up_id' => $followUp->id,
                'channel_type' => $followUp->conversation->channel_type ?? 'unknown',
                'inbox_id' => $followUp->inbox_id
            ]);
            file_put_contents('/tmp/debug_followup.log', date('Y-m-d H:i:s') . ' - getFollowUpMessage called for follow-up ' . $followUp->id . ', channel: ' . ($followUp->conversation->channel_type ?? 'unknown') . PHP_EOL, FILE_APPEND);

            // Try N8N AI template selection first if enabled
            $n8nTemplate = $this->tryN8nTemplateSelection($followUp);
            if ($n8nTemplate) {
                // If N8N returned template_code only, fetch template from database
                if (empty($n8nTemplate['template']) && !empty($n8nTemplate['template_code'])) {
                    Log::info('N8N selected template code, fetching from database', [
                        'follow_up_id' => $followUp->id,
                        'template_code' => $n8nTemplate['template_code'],
                        'reason' => $n8nTemplate['reason'] ?? 'none'
                    ]);

                    if($this->isWhatsAppConversation($followUp)){
                        Log::info('WhatsApp template found, fetching from database', [
                            'follow_up_id' => $followUp->id,
                            'template_id' => $n8nTemplate['template_code'],
                        ]);
                        $whatsappTemplate = \App\Models\WhatsappTemplate::where('id', $n8nTemplate['template_code'])
                            ->where('status', 'APPROVED')
                            ->first();

                        if($whatsappTemplate){
                            Log::info('WhatsApp template retrieved successfully', [
                                'follow_up_id' => $followUp->id,
                                'template_id' => $whatsappTemplate->id,
                                'template_name' => $whatsappTemplate->name,
                            ]);
                            // Use processWhatsAppTemplateParameters instead of replaceTemplateVariables
                            return $this->processWhatsAppTemplateParameters($whatsappTemplate, $followUp);
                        } else {
                            Log::warning('WhatsApp template not found or not approved', [
                                'follow_up_id' => $followUp->id,
                                'template_id' => $n8nTemplate['template_code'],
                            ]);
                            // Continue to fallback
                        }
                    }else{
                        // Fetch template from database
                        $customTemplate = \App\Models\CustomFollowupTemplate::where('short_code', $n8nTemplate['template_code'])
                        ->where('is_active', true)
                        ->first();

                        if ($customTemplate) {
                        return $this->replaceTemplateVariables($customTemplate->content, $followUp);
                        }
                    }

                    Log::warning('N8N selected template not found in database', [
                        'template_code' => $n8nTemplate['template_code']
                    ]);
                    // Continue to fallback
                } else {
                    // N8N returned full template text
                    Log::info('Using N8N AI-selected template for follow-up', [
                        'follow_up_id' => $followUp->id,
                        'template_code' => $n8nTemplate['template_code'] ?? 'unknown',
                        'reason' => $n8nTemplate['reason'] ?? 'none'
                    ]);
                    return $n8nTemplate['template'];
                }
            }

            Log::info('No N8N template selected, continuing to fallback logic', [
                'follow_up_id' => $followUp->id
            ]);

            // Check if this is a WhatsApp or Facebook Page conversation and get WhatsApp template
            $isWhatsApp = $this->isWhatsAppConversation($followUp);
            Log::info('DEBUG: WhatsApp check result', [
                'follow_up_id' => $followUp->id,
                'is_whatsapp' => $isWhatsApp ? 'YES' : 'NO'
            ]);

            if ($isWhatsApp) {
                Log::info('Using WhatsApp template for channel', [
                    'follow_up_id' => $followUp->id,
                    'channel_type' => $followUp->conversation->channel_type ?? 'unknown'
                ]);

                $whatsappMessage = $this->getWhatsAppTemplate($followUp);
                if ($whatsappMessage) {
                    Log::info('DEBUG: WhatsApp template found and returned', [
                        'follow_up_id' => $followUp->id,
                        'message_length' => strlen($whatsappMessage)
                    ]);
                    file_put_contents('/tmp/debug_followup.log', date('Y-m-d H:i:s') . ' - WhatsApp template found and returned for follow-up ' . $followUp->id . ', length: ' . strlen($whatsappMessage) . PHP_EOL, FILE_APPEND);
                    return $whatsappMessage;
                } else {
                    Log::info('DEBUG: No WhatsApp template found, falling back', [
                        'follow_up_id' => $followUp->id
                    ]);
                }
            } else {
                Log::info('DEBUG: Not a WhatsApp/Facebook conversation', [
                    'follow_up_id' => $followUp->id,
                    'channel_type' => $followUp->conversation->channel_type ?? 'unknown'
                ]);
            }

            Log::info('DEBUG: About to try Chatwoot templates', [
                'follow_up_id' => $followUp->id
            ]);


            // Try to get from Chatwoot templates (for non-WhatsApp channels)
            try {
                $templateCode = 'followup_' . str_replace('followup', '', $followUp->follow_up_order);
                Log::info('DEBUG: About to call getTemplateByShortCode', [
                    'follow_up_id' => $followUp->id,
                    'template_code' => $templateCode,
                    'follow_up_order' => $followUp->follow_up_order
                ]);
                $template = $this->chatwootService->getTemplateByShortCode($templateCode);

                Log::info('DEBUG: getTemplateByShortCode result', [
                    'follow_up_id' => $followUp->id,
                    'template_code' => $templateCode,
                    'template_found' => $template ? 'YES' : 'NO',
                    'template_content_preview' => $template ? substr($template['content'] ?? '', 0, 50) . '...' : 'N/A'
                ]);

                if ($template && isset($template['content'])) {
                    // Replace variables if any
                    $message = $this->replaceTemplateVariables($template['content'], $followUp);
                    Log::info('Using Chatwoot template for follow-up', [
                        'follow_up_id' => $followUp->id,
                        'template_code' => $templateCode,
                        'message_preview' => substr($message, 0, 50) . '...'
                    ]);
                    return $message;
                } else {
                    Log::warning('DEBUG: Template not found, falling back to default messages', [
                        'follow_up_id' => $followUp->id,
                        'template_code' => $templateCode
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('ERROR in template retrieval section', [
                    'follow_up_id' => $followUp->id,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }

            // Force use of custom templates - NO hardcoded fallback
            $templateCode = 'followup_' . str_replace('followup', '', $followUp->follow_up_order);
            $customTemplate = \App\Models\CustomFollowupTemplate::where('short_code', $templateCode)
                ->where('is_active', true)
                ->first();

            if ($customTemplate) {
                return $this->replaceTemplateVariables($customTemplate->content, $followUp);
            }

            Log::error('CRITICAL: No custom template found for follow-up', [
                'follow_up_id' => $followUp->id,
                'template_code' => $templateCode
            ]);
            return 'Custom template not found for ' . $templateCode;

        } catch (\Exception $e) {
            Log::error('Error getting follow-up message: ' . $e->getMessage(), [
                'follow_up_id' => $followUp->id,
                'exception_trace' => $e->getTraceAsString(),
                'follow_up_order' => $followUp->follow_up_order ?? 'unknown'
            ]);
            return 'Hi! We wanted to follow up on your inquiry. Please let us know if you need any assistance.';
        }
    }

    /**
     * Try to get template selection from N8N AI
     * Returns the selected template or null if N8N is disabled/unavailable
     */
    protected function tryN8nTemplateSelection(FollowUp $followUp): ?array
    {
        try {


            // Get all available templates for this follow-up
            $availableTemplates = $this->getAvailableTemplatesForN8n($followUp);

            if (empty($availableTemplates)) {
                Log::warning('No templates available for N8N selection', [
                    'follow_up_id' => $followUp->id
                ]);
                return null;
            }

            // Call N8N service to select the best template
            $n8nService = app(N8nWebhookService::class);
            $result = $n8nService->selectFollowupTemplate($followUp, $availableTemplates);

            if ($result && $result['success']) {
                return $result;
            }

            Log::info('N8N template selection returned no result, falling back to normal flow', [
                'follow_up_id' => $followUp->id
            ]);
            return null;

        } catch (\Exception $e) {
            Log::error('Error in N8N template selection, falling back to normal flow', [
                'follow_up_id' => $followUp->id,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Get all available templates for N8N to choose from
     * Includes both custom templates and WhatsApp templates if applicable
     */
    protected function getAvailableTemplatesForN8n(FollowUp $followUp): array
    {
        $templates = [];

        try {
            // If WhatsApp conversation, also include WhatsApp templates
            if ($this->isWhatsAppConversation($followUp)) {
                $whatsappTemplates = \App\Models\WhatsappTemplate::where('status', 'APPROVED')
                    ->where('inbox_id', $followUp->inbox_id)
                    ->orderBy('followup_priority', 'asc')
                    ->get();

                foreach ($whatsappTemplates as $template) {

                    $templates[] = [
                        'code' => $template->id,
                        'title' => $template->name,
                        'content' => $this->processWhatsAppTemplateParameters($template, $followUp),
                        'type' => 'whatsapp',
                    ];
                }
                Log::info('Available WhatsApp templates for N8N selection', [
                    'follow_up_id' => $followUp->id,
                    'template_count' => count($templates),
                ]);
            }else{
                // Get custom templates
                $customTemplates = \App\Models\CustomFollowupTemplate::active()->ordered()->get();
                foreach ($customTemplates as $template) {
                    $templates[] = [
                        'code' => $template->short_code,
                        'title' => $template->title,
                        'content' => $this->replaceTemplateVariables($template->content, $followUp),
                        'type' => 'custom',
                    ];
                }

                Log::info('Available custom templates for N8N selection', [
                    'follow_up_id' => $followUp->id,
                    'template_count' => count($templates),
                ]);
            }


        } catch (\Exception $e) {
            Log::error('Error getting available templates for N8N', [
                'follow_up_id' => $followUp->id,
                'error' => $e->getMessage()
            ]);
        }

        return $templates;
    }

    /**
     * Check if the conversation is WhatsApp or Facebook Page type
     * Both channel types use WhatsApp templates for follow-ups
     */
    protected function isWhatsAppConversation(FollowUp $followUp): bool
    {
        if (!$followUp->conversation) {
            return false;
        }

        return str_contains($followUp->conversation->channel_type ?? '', 'Channel::Whatsapp') ||
               str_contains($followUp->conversation->channel_type ?? '', 'Channel::FacebookPage');
    }

    /**
     * Get WhatsApp template for the follow-up order
     */
    protected function getWhatsAppTemplate(FollowUp $followUp): ?string
    {
        try {
            // For Facebook Page channels, also check WhatsApp inbox templates if none found for current inbox
            $query = \App\Models\WhatsappTemplate::where('is_active_for_followups', true)
                ->where($followUp->follow_up_order . '_enabled', true)
                ->where('status', 'APPROVED')
                ->orderBy('followup_priority', 'asc')
                ->orderBy('usage_count', 'asc');

            // First try to get templates for the current inbox
            $template = (clone $query)->where('inbox_id', $followUp->inbox_id)->first();

            // If no template found and this is a Facebook Page, try WhatsApp inbox templates (inbox_id = 3)
            if (!$template && str_contains($followUp->conversation->channel_type ?? '', 'Channel::FacebookPage')) {
                Log::info('No template found for Facebook Page inbox, trying WhatsApp inbox templates', [
                    'follow_up_id' => $followUp->id,
                    'facebook_inbox_id' => $followUp->inbox_id
                ]);

                $template = (clone $query)->where('inbox_id', 3)->first(); // WhatsApp inbox
            }

            if ($template) {
                // Track usage
                $template->increment('usage_count');
                $template->update(['last_used_at' => now()]);

                // Process template parameters
                $message = $this->processWhatsAppTemplateParameters($template, $followUp);

                Log::info('WhatsApp template used for follow-up', [
                    'follow_up_id' => $followUp->id,
                    'template_id' => $template->id,
                    'template_name' => $template->name,
                    'follow_up_order' => $followUp->follow_up_order,
                    'follow_up_inbox_id' => $followUp->inbox_id,
                    'template_inbox_id' => $template->inbox_id,
                    'channel_type' => $followUp->conversation->channel_type ?? 'unknown'
                ]);

                return $message;
            }

            Log::info('No WhatsApp template found for follow-up', [
                'follow_up_id' => $followUp->id,
                'follow_up_order' => $followUp->follow_up_order,
                'inbox_id' => $followUp->inbox_id
            ]);

            return null;

        } catch (\Exception $e) {
            Log::error('Error getting WhatsApp template for follow-up', [
                'follow_up_id' => $followUp->id,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Process WhatsApp template parameters with dynamic client data
     */
    protected function processWhatsAppTemplateParameters(\App\Models\WhatsappTemplate $template, FollowUp $followUp): string
    {
        $message = $template->body_text;

        // Get client data for parameter substitution
        $client = $followUp->client;
        if (!$client) {
            return $message; // Return template as-is if no client data
        }

        // WhatsApp template parameter mappings
        $parameters = [
            'name' => $client->first_name ?? 'there',
            'topic' => 'Our Project.',
            'client_name' => $client->first_name ?? 'there',
            'first_name' => $client->first_name ?? 'there',
            'last_name' => $client->last_name ?? '',
            'full_name' => trim(($client->first_name ?? '') . ' ' . ($client->last_name ?? '')),
            'client_full_name' => trim(($client->first_name ?? '') . ' ' . ($client->last_name ?? '')),
            'email' => $client->email ?? '',
            'phone' => $client->phone ?? '',
            'company' => '',
            'follow_up_number' => str_replace('followup', '', $followUp->follow_up_order),
            'company_name' => config('app.name', 'Our Team'),
            'current_time' => now()->setTimezone('Asia/Kolkata')->format('g:i A'),
            'current_date' => now()->setTimezone('Asia/Kolkata')->format('M d, Y'),
        ];

        // Replace template parameters (handle both {{param}} and {{ param }} formats)
        foreach ($parameters as $key => $value) {
            $message = str_replace('{{' . $key . '}}', $value, $message);
            $message = str_replace('{{ ' . $key . ' }}', $value, $message);
        }

        return $message;
    }

    /**
     * Replace template variables with actual values
     */
    protected function replaceTemplateVariables(string $template, FollowUp $followUp): string
    {
        $variables = [
            '{{client_name}}' => $followUp->client->first_name ?? 'there',
            '{{client_full_name}}' => $followUp->client->full_name ?? 'valued customer',
            '{{follow_up_number}}' => str_replace('followup', '', $followUp->follow_up_order),
            '{{company_name}}' => config('app.name', 'Our Team'),
            '{{current_time}}' => now()->setTimezone('Asia/Kolkata')->format('g:i A'),
            '{{current_date}}' => now()->setTimezone('Asia/Kolkata')->format('M d, Y'),
        ];

        return str_replace(array_keys($variables), array_values($variables), $template);
    }

    /**
     * Get default follow-up messages from custom templates
     */
    protected function getDefaultFollowUpMessages(): array
    {
        try {
            // Get custom templates from database
            $customTemplates = \App\Models\CustomFollowupTemplate::active()->ordered()->get();

            if ($customTemplates->isNotEmpty()) {
                $messages = [];
                foreach ($customTemplates as $template) {
                    $key = str_replace('followup_', 'followup', $template->short_code);
                    $messages[$key] = $template->content;
                }
                return $messages;
            }
        } catch (\Exception $e) {
            Log::warning('Failed to load custom follow-up templates in AutomatedFollowUpService: ' . $e->getMessage());
        }

        // NO FALLBACK - Force use of custom templates only
        Log::error('CRITICAL: Custom follow-up templates not found in database!');
        return [];
    }

    /**
     * Schedule next follow-up or mark current as completed
     */
    protected function scheduleNextFollowUp(FollowUp $followUp): void
    {
        try {
            // Get next follow-up configuration
            $nextFollowUpTime = $this->getNextFollowUpTimeConfig($followUp);

            if (!$nextFollowUpTime) {
                // No more follow-ups, mark as completed
                $followUp->update(['status' => 'completed']);
                Log::info('Follow-up sequence completed', ['follow_up_id' => $followUp->id]);
                return;
            }

            // Calculate next follow-up time
            $nextFollowUpDateTime = $this->calculateNextFollowUpTime($followUp, $nextFollowUpTime);

            // Update current follow-up
            $followUp->update([
                'follow_up_time' => $nextFollowUpDateTime,
                'follow_up_order' => $nextFollowUpTime->key,
                'follow_up_time_key' => $nextFollowUpTime->key,
                'status' => 'pending'
            ]);

            Log::info('Next follow-up scheduled', [
                'follow_up_id' => $followUp->id,
                'next_order' => $nextFollowUpTime->key,
                'next_time' => $nextFollowUpDateTime->toDateTimeString()
            ]);

        } catch (\Exception $e) {
            Log::error('Error scheduling next follow-up: ' . $e->getMessage(), [
                'follow_up_id' => $followUp->id
            ]);
            // Mark as completed on error to prevent infinite loops
            $followUp->update(['status' => 'completed']);
        }
    }

    /**
     * Get next follow-up time configuration
     */
    protected function getNextFollowUpTimeConfig(FollowUp $followUp): ?FollowUpTime
    {
        try {
            $currentFollowUpTime = FollowUpTime::where('key', $followUp->follow_up_time_key)->first();

            if (!$currentFollowUpTime) {
                Log::warning('Current follow-up time config not found', [
                    'key' => $followUp->follow_up_time_key
                ]);
                return null;
            }

            return $currentFollowUpTime->getNextFollowUpTime();

        } catch (\Exception $e) {
            Log::error('Error getting next follow-up config: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Calculate next follow-up time based on business hours
     */
    protected function calculateNextFollowUpTime(FollowUp $followUp, FollowUpTime $nextFollowUpTime): Carbon
    {
        try {
            $now = now();
            $nowIST = $now->copy()->setTimezone('Asia/Kolkata');

            // Calculate total minutes for next follow-up
            $totalMinutes = ($nextFollowUpTime->hours * 60) + $nextFollowUpTime->minutes;

            // Add the interval to current time
            $nextFollowUpTimeIST = $nowIST->copy()->addMinutes($totalMinutes);

            // Convert back to UTC for storage
            return $nextFollowUpTimeIST->copy()->utc();

        } catch (\Exception $e) {
            Log::error('Error calculating next follow-up time: ' . $e->getMessage());
            // Fallback: add interval to current time
            return now()->addMinutes(($nextFollowUpTime->hours * 60) + $nextFollowUpTime->minutes);
        }
    }

    /**
     * Check if client has a scheduled meeting
     */
    // protected function hasScheduledMeeting(int $clientId): bool
    // {
    //     try {
    //         return Meeting::where('client_id', $clientId)
    //             ->where('meeting_status', 'scheduled')
    //             ->where('meeting_date', '>=', now())
    //             ->exists();
    //     } catch (\Exception $e) {
    //         Log::error('Error checking for scheduled meetings: ' . $e->getMessage());
    //         return false;
    //     }
    // }

    /**
     * Start continuous processing (for non-cron environments)
     */
    public function startContinuousProcessing(): void
    {
        Log::info('Starting continuous follow-up processing');

        while (true) {
            try {
                // Process due follow-ups
                $this->processDueFollowUps();

                // Wait 60 seconds before next check
                sleep(60);

            } catch (\Exception $e) {
                Log::error('Error in continuous processing loop: ' . $e->getMessage());
                // Wait a bit before retrying to prevent rapid error loops
                sleep(30);
            }
        }
    }

    /**
     * Run single processing cycle (for testing or manual execution)
     */
    public function runOnce(): array
    {
        return $this->processDueFollowUps();
    }

    /**
     * Get statistics about pending follow-ups
     */
    public function getFollowUpStats(): array
    {
        try {
            $stats = [
                'total_pending' => FollowUp::pending()->count(),
                'due_now' => FollowUp::pending()->where('follow_up_time', '<=', now())->count(),
                'due_today' => FollowUp::pending()->whereDate('follow_up_time', today())->count(),
                'by_order' => []
            ];

            // Get counts by follow-up order
            $orderCounts = FollowUp::pending()
                ->selectRaw('follow_up_order, count(*) as count')
                ->groupBy('follow_up_order')
                ->pluck('count', 'follow_up_order')
                ->toArray();

            $stats['by_order'] = $orderCounts;

            return $stats;

        } catch (\Exception $e) {
            Log::error('Error getting follow-up stats: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }
}
