<?php

namespace App\Services;

use App\Models\FollowUp;
use App\Models\FollowUpTime;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Client;
use App\Models\Meeting;
use App\Services\ChatwootService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class FollowUpService
{
    /**
     * Create a new follow-up when a client sends a message.
     */
    public function createFollowUpFromMessage(array $messageData): ?FollowUp
    {
        try {
            // Extract necessary data
            $conversationId = $messageData['conversation_id'];
            $inboxId = $messageData['inbox_id'];
            $accountId = $messageData['account_id'] ?? null;
            $channelId = $messageData['channel_id'];

            // Get client ID from the conversation's clients_id field
            $conversation = Conversation::with('client')->find($conversationId);
            if (!$conversation || !$conversation->clients_id) {
                Log::warning('No conversation or client found for follow-up creation', [
                    'conversation_id' => $conversationId,
                    'clients_id' => $conversation?->clients_id
                ]);
                return null;
            }

            $clientId = $conversation->clients_id;

            // Check if there's already a pending follow-up for this client
            $existingFollowUp = FollowUp::where('client_id', $clientId)
                ->where('status', 'pending')
                ->first();

            if ($existingFollowUp) {
                // Reset the follow-up cycle
                return $this->resetFollowUpCycle($existingFollowUp, $messageData);
            }

            // Calculate first follow-up time
            $messageTime = Carbon::parse($messageData['created_at'] ?? now());
            // Get the first follow-up time configuration
            $firstFollowUpTime = FollowUpTime::active()->ordered()->first();
            if (!$firstFollowUpTime) {
                throw new \Exception('No active follow-up times configured');
            }

            $followUpTime = $this->calculateFirstFollowUpTime($messageTime, $firstFollowUpTime);

            // Create new follow-up
            $followUp = FollowUp::create([
                'client_id' => $clientId,
                'conversation_id' => $conversationId,
                'inbox_id' => $inboxId,
                'account_id' => $accountId,
                'follow_up_time' => $followUpTime,
                'follow_up_order' => 'followup1', // Keep for backward compatibility
                'follow_up_time_key' => $firstFollowUpTime->key,
                'client_last_message_time' => $messageTime,
                'channel_id' => $channelId,
                'status' => 'pending',
                'is_meeting_scheduled' => false,
            ]);

            Log::info('Follow-up created', [
                'follow_up_id' => $followUp->id,
                'client_id' => $clientId,
                'follow_up_time' => $followUpTime->toDateTimeString(),
            ]);

            return $followUp;

        } catch (\Exception $e) {
            Log::error('Failed to create follow-up from message', [
                'error' => $e->getMessage(),
                'message_data' => $messageData,
            ]);

            return null;
        }
    }

    /**
     * Reset follow-up cycle when client responds.
     */
    public function resetFollowUpCycle(FollowUp $followUp, array $messageData): FollowUp
    {
        $messageTime = Carbon::parse($messageData['created_at'] ?? now());

        // Calculate new first follow-up time
        // Get the first follow-up time configuration
        $firstFollowUpTime = FollowUpTime::active()->ordered()->first();
        $newFollowUpTime = $this->calculateFirstFollowUpTime($messageTime, $firstFollowUpTime);

        $followUp->update([
            'follow_up_time' => $newFollowUpTime,
            'follow_up_order' => 'followup1',
            'follow_up_time_key' => $firstFollowUpTime?->key ?? 'followup1',
            'client_last_message_time' => $messageTime,
            'status' => 'pending',
        ]);

        Log::info('Follow-up cycle reset', [
            'follow_up_id' => $followUp->id,
            'new_follow_up_time' => $newFollowUpTime->toDateTimeString(),
        ]);

        return $followUp;
    }

    /**
     * Process due follow-ups.
     */
    public function processDueFollowUps(): int
    {
        $processedCount = 0;

        // Get all due follow-ups that are not paused
        $dueFollowUps = FollowUp::due()
            ->notPaused()
            ->with(['client', 'conversation'])
            ->get();

        foreach ($dueFollowUps as $followUp) {
            try {
                // Check if conversation is archived
                if ($followUp->conversation && $followUp->conversation->status === 'archived') {
                    Log::info('Skipping follow-up - conversation is archived', [
                        'follow_up_id' => $followUp->id,
                        'conversation_id' => $followUp->conversation->id,
                        'conversation_status' => $followUp->conversation->status
                    ]);
                    continue;
                }

                // Check if client has a scheduled meeting
                if ($this->hasScheduledMeeting($followUp->client_id)) {
                    $followUp->pauseForMeeting();
                    Log::info('Follow-up paused due to scheduled meeting', [
                        'follow_up_id' => $followUp->id,
                        'client_id' => $followUp->client_id,
                    ]);
                    continue;
                }

                // Send follow-up message
                $this->sendFollowUpMessage($followUp);

                // Schedule next follow-up or mark as completed
                $this->scheduleNextFollowUp($followUp);

                $processedCount++;

            } catch (\Exception $e) {
                Log::error('Failed to process follow-up', [
                    'follow_up_id' => $followUp->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Processed due follow-ups', ['count' => $processedCount]);

        return $processedCount;
    }

    /**
     * Pause follow-ups when a meeting is scheduled.
     */
    public function pauseFollowUpsForMeeting(int $clientId, int $meetingId): void
    {
        $followUps = FollowUp::where('client_id', $clientId)
            ->where('status', 'pending')
            ->get();

        foreach ($followUps as $followUp) {
            $followUp->pauseForMeeting();
        }

        // Update meeting to indicate follow-ups are paused
        $meeting = Meeting::find($meetingId);
        if ($meeting) {
            $meeting->pauseFollowUps();
        }

        Log::info('Follow-ups paused for meeting', [
            'client_id' => $clientId,
            'meeting_id' => $meetingId,
            'paused_count' => $followUps->count(),
        ]);
    }

    /**
     * Resume follow-ups after meeting completion.
     */
    public function resumeFollowUpsAfterMeeting(int $clientId, int $meetingId): void
    {
        $followUps = FollowUp::where('client_id', $clientId)
            ->where('status', 'paused')
            ->where('is_meeting_scheduled', true)
            ->get();

        foreach ($followUps as $followUp) {
            $followUp->resumeAfterMeeting();
        }

        // Update meeting to indicate follow-ups are resumed
        $meeting = Meeting::find($meetingId);
        if ($meeting) {
            $meeting->resumeFollowUps();
        }

        Log::info('Follow-ups resumed after meeting', [
            'client_id' => $clientId,
            'meeting_id' => $meetingId,
            'resumed_count' => $followUps->count(),
        ]);
    }

    /**
     * Calculate first follow-up time.
     */
    protected function calculateFirstFollowUpTime(Carbon $messageTime, FollowUpTime $followUpTime = null): Carbon
    {
        // Get the interval minutes
        $intervalMinutes = $followUpTime ? $followUpTime->total_minutes : FollowUp::FOLLOW_UP_INTERVALS['followup1'];

        // Calculate follow-up time by adding interval to message time
        return $messageTime->copy()->addMinutes($intervalMinutes);
    }

    /**
     * Get or create client from message data.
     * @deprecated This method is no longer used. Clients are now managed via conversation relationships.
     */
    protected function getOrCreateClientFromMessage(array $messageData): ?int
    {
        // This method is deprecated and should not be used.
        // Client creation is now handled by the ChatwootWebhookController
        // via the conversation's clients_id relationship.
        Log::warning('Deprecated method getOrCreateClientFromMessage called', [
            'message_data' => $messageData
        ]);

        return null;
    }

    /**
     * Check if client has a scheduled meeting.
     */
    protected function hasScheduledMeeting(int $clientId): bool
    {
        return Meeting::where('client_id', $clientId)
            ->where('meeting_status', 'scheduled')
            ->where('meeting_date', '>=', now())
            ->exists();
    }

    /**
     * Send follow-up message via appropriate channel.
     */
        protected function sendFollowUpMessage(FollowUp $followUp): void
    {
        try {
            if (!$followUp->conversation) {
                $followUp->markFailed('Conversation not found');
                Log::error('Cannot send follow-up message - conversation not found', [
                    'follow_up_id' => $followUp->id
                ]);
                return;
            }

            $message = $this->generateFollowUpMessage($followUp);

            // Use ChatwootService to send the message
            $chatwootService = app(ChatwootService::class);
            $success = $chatwootService->sendMessage(
                $followUp->conversation->chatwoot_id,
                $message
            );

            if ($success) {
                // Mark as completed and create history record
                $followUp->markCompleted($message, [
                    'reason' => 'Follow-up ' . $followUp->follow_up_order . ' sent successfully via ' . ($followUp->channel_type ?? 'chatwoot'),
                    'chatwoot_conversation_id' => $followUp->conversation->chatwoot_id,
                    'template_used' => $followUp->follow_up_order . '_template',
                    'processing_method' => 'automated_system',
                    'sent_via' => 'chatwoot_api',
                    'client_timezone' => 'IST',
                    'follow_up_sequence' => $followUp->getOrderSequence(),
                    'processing_timestamp' => now()->toDateTimeString()
                ]);

                Log::info('Follow-up message sent successfully', [
                    'follow_up_id' => $followUp->id,
                    'client_id' => $followUp->client_id,
                    'channel_id' => $followUp->channel_id,
                    'conversation_id' => $followUp->conversation->chatwoot_id,
                ]);
            } else {
                $followUp->markFailed('Failed to send message via Chatwoot API', [
                    'reason' => 'Follow-up ' . $followUp->follow_up_order . ' failed to send via Chatwoot API',
                    'chatwoot_conversation_id' => $followUp->conversation->chatwoot_id,
                    'processing_method' => 'automated_system',
                    'failure_point' => 'chatwoot_api_call',
                    'client_timezone' => 'IST',
                    'retry_attempted' => false,
                    'processing_timestamp' => now()->toDateTimeString()
                ]);
                Log::error('Failed to send follow-up message', [
                    'follow_up_id' => $followUp->id,
                    'conversation_id' => $followUp->conversation->chatwoot_id,
                ]);
            }
        } catch (\Exception $e) {
            $followUp->markFailed('Exception: ' . $e->getMessage(), [
                'reason' => 'Follow-up ' . $followUp->follow_up_order . ' failed due to system exception',
                'exception_message' => $e->getMessage(),
                'exception_file' => $e->getFile(),
                'exception_line' => $e->getLine(),
                'processing_method' => 'automated_system',
                'failure_point' => 'system_exception',
                'client_timezone' => 'IST',
                'processing_timestamp' => now()->toDateTimeString()
            ]);
            Log::error('Error sending follow-up message: ' . $e->getMessage(), [
                'follow_up_id' => $followUp->id,
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Generate follow-up message based on follow-up order using custom templates.
     */
    protected function generateFollowUpMessage(FollowUp $followUp): string
    {
        try {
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

                    // Fetch template from database
                    $customTemplate = \App\Models\CustomFollowupTemplate::where('short_code', $n8nTemplate['template_code'])
                        ->where('is_active', true)
                        ->first();

                    if ($customTemplate) {
                        return $customTemplate->content;
                    }

                    Log::warning('N8N selected template not found in database', [
                        'template_code' => $n8nTemplate['template_code']
                    ]);
                    // Continue to fallback
                } else {
                    // N8N returned full template text
                    Log::info('Using N8N AI-selected template for follow-up in FollowUpService', [
                        'follow_up_id' => $followUp->id,
                        'template_code' => $n8nTemplate['template_code'] ?? 'unknown',
                        'reason' => $n8nTemplate['reason'] ?? 'none'
                    ]);
                    return $n8nTemplate['template'];
                }
            }

            // Try to get custom template first
            $templateCode = 'followup_' . str_replace('followup', '', $followUp->follow_up_order);
            $customTemplate = \App\Models\CustomFollowupTemplate::where('short_code', $templateCode)
                ->where('is_active', true)
                ->first();

            if ($customTemplate) {
                return $customTemplate->content;
            }
        } catch (\Exception $e) {
            Log::warning('Failed to load custom template in FollowUpService: ' . $e->getMessage());
        }

        // NO FALLBACK - Force use of custom templates only
        Log::error('CRITICAL: Custom template not found in FollowUpService', [
            'follow_up_order' => $followUp->follow_up_order,
            'template_code' => $templateCode ?? 'unknown'
        ]);
        return 'Custom template not found for ' . ($templateCode ?? 'unknown');
    }

    /**
     * Try to get template selection from N8N AI
     * Returns the selected template or null if N8N is disabled/unavailable
     */
    protected function tryN8nTemplateSelection(FollowUp $followUp): ?array
    {
        try {
            // Check if N8N AI is enabled for follow-ups
            if (!config('services.n8n.use_ai_for_followups', false)) {
                return null;
            }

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
            Log::error('Error in N8N template selection in FollowUpService, falling back to normal flow', [
                'follow_up_id' => $followUp->id,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Get all available templates for N8N to choose from
     */
    protected function getAvailableTemplatesForN8n(FollowUp $followUp): array
    {
        $templates = [];

        try {
            // Get custom templates
            $customTemplates = \App\Models\CustomFollowupTemplate::active()->ordered()->get();
            foreach ($customTemplates as $template) {
                $templates[] = [
                    'code' => $template->short_code,
                    'title' => $template->title,
                    'content' => $template->content,
                    'type' => 'custom',
                    'order' => $template->order
                ];
            }

            Log::info('Available templates for N8N selection in FollowUpService', [
                'follow_up_id' => $followUp->id,
                'template_count' => count($templates)
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting available templates for N8N in FollowUpService', [
                'follow_up_id' => $followUp->id,
                'error' => $e->getMessage()
            ]);
        }

        return $templates;
    }

    /**
     * Schedule next follow-up or mark current as completed.
     */
    protected function scheduleNextFollowUp(FollowUp $followUp): void
    {
        // Skip scheduling if current follow-up failed or if it's already marked as completed
        if ($followUp->status === 'failed') {
            Log::info('Skipping next follow-up - current one failed', ['follow_up_id' => $followUp->id]);
            return;
        }

        // Check if this is the last follow-up in the sequence
        if ($followUp->isLastFollowUp()) {
            Log::info('Follow-up cycle completed - no more follow-ups to schedule', [
                'follow_up_id' => $followUp->id,
                'client_id' => $followUp->client_id,
                'final_order' => $followUp->follow_up_order
            ]);
            return;
        }

        // Get next follow-up time configuration
        $nextFollowUpTimeConfig = $followUp->getNextFollowUpTimeConfig();

        if (!$nextFollowUpTimeConfig) {
            Log::info('No next follow-up configuration found - cycle completed', ['follow_up_id' => $followUp->id]);
            return;
        }

        // Calculate next follow-up time
        $nextTime = now()->addMinutes($nextFollowUpTimeConfig->total_minutes);

        // Create new follow-up entry (this creates a separate record, not updating the current one)
        $newFollowUp = FollowUp::create([
            'client_id' => $followUp->client_id,
            'conversation_id' => $followUp->conversation_id,
            'inbox_id' => $followUp->inbox_id,
            'account_id' => $followUp->account_id,
            'follow_up_time' => $nextTime,
            'follow_up_order' => $nextFollowUpTimeConfig->key,
            'follow_up_time_key' => $nextFollowUpTimeConfig->key,
            'follow_up_time_id' => $nextFollowUpTimeConfig->id,
            'client_last_message_time' => $followUp->client_last_message_time,
            'channel_id' => $followUp->channel_id,
            'channel_type' => $followUp->channel_type,
            'status' => 'pending',
            'is_meeting_scheduled' => false,
        ]);

        Log::info('Next follow-up scheduled', [
            'completed_follow_up_id' => $followUp->id,
            'completed_follow_up_order' => $followUp->follow_up_order,
            'new_follow_up_id' => $newFollowUp->id,
            'next_order' => $nextFollowUpTimeConfig->key,
            'next_time' => $nextTime->toDateTimeString(),
            'client_id' => $followUp->client_id,
        ]);
    }

    /**
     * Get follow-up statistics.
     */
    public function getFollowUpStats(): array
    {
        return [
            'total_pending' => FollowUp::where('status', 'pending')
                ->whereHas('client', function ($q) {
                    $q->where('ai_followup', true);
                })
                ->whereHas('conversation', function($query) {
                    $query->where('status', '!=', 'archived');
                })
                ->count(),
            'total_due' => FollowUp::due()
                ->whereHas('client', function ($q) {
                    $q->where('ai_followup', true);
                })
                ->whereHas('conversation', function($query) {
                    $query->where('status', '!=', 'archived');
                })
                ->count(),
            'total_paused' => FollowUp::where('status', 'paused')
                ->whereHas('client', function ($q) {
                    $q->where('ai_followup', true);
                })
                ->whereHas('conversation', function($query) {
                    $query->where('status', '!=', 'archived');
                })
                ->count(),
            'total_completed' => FollowUp::where('status', 'completed')
                ->whereHas('client', function ($q) {
                    $q->where('ai_followup', true);
                })
                ->whereHas('conversation', function($query) {
                    $query->where('status', '!=', 'archived');
                })
                ->count(),
            'by_order' => FollowUp::selectRaw('follow_up_order, count(*) as count')
                ->where('status', 'pending')
                ->whereHas('client', function ($q) {
                    $q->where('ai_followup', true);
                })
                ->groupBy('follow_up_order')
                ->pluck('count', 'follow_up_order')
                ->toArray(),
        ];
    }

    /**
     * Clean up old completed follow-ups.
     */
    public function cleanupOldFollowUps(int $daysOld = 30): int
    {
        $deletedCount = FollowUp::where('status', 'completed')
            ->where('updated_at', '<', now()->subDays($daysOld))
            ->delete();

        Log::info('Cleaned up old follow-ups', ['deleted_count' => $deletedCount]);

        return $deletedCount;
    }
}
