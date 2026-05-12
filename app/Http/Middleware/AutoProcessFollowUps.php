<?php

namespace App\Http\Middleware;

use App\Services\AutomatedFollowUpService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AutoProcessFollowUps
{
    protected AutomatedFollowUpService $followUpService;

    public function __construct(AutomatedFollowUpService $followUpService)
    {
        $this->followUpService = $followUpService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Process the request first
        $response = $next($request);

        // Only process follow-ups on certain conditions to avoid overloading
        if ($this->shouldProcessFollowUps($request)) {
            try {
                // Run follow-up processing in the background (non-blocking)
                $this->processFollowUpsAsync();
            } catch (\Exception $e) {
                // Log error but don't affect the main request
                Log::error('Error in auto follow-up processing: ' . $e->getMessage());
            }
        }

        return $response;
    }

    /**
     * Determine if follow-ups should be processed for this request
     */
    protected function shouldProcessFollowUps(Request $request): bool
    {
        // Check if middleware-based automation is enabled
        $middlewareEnabled = Cache::get('followup_middleware_enabled', false);
        $automationRunning = Cache::get('followup_automation_status') === 'running';

        // Only process if automation is running and middleware mode is enabled
        if (!$automationRunning || !$middlewareEnabled) {
            return false;
        }

        // Don't process on AJAX requests or API calls
        if ($request->ajax() || $request->is('api/*') || $request->is('*/api/*')) {
            return false;
        }

        // Don't process on asset requests
        if ($request->is('*.css', '*.js', '*.png', '*.jpg', '*.jpeg', '*.gif', '*.svg', '*.ico')) {
            return false;
        }

        // Check if we've processed recently (rate limiting)
        $lastProcessed = Cache::get('followup_last_processed');
        if ($lastProcessed && now()->diffInMinutes($lastProcessed) < 1) {
            return false;
        }

        // Check if there are any due follow-ups
        $cacheKey = 'followup_due_count';
        $dueCount = Cache::remember($cacheKey, 60, function () {
            return \App\Models\FollowUp::pending()
                ->where('follow_up_time', '<=', now())
                ->count();
        });

        return $dueCount > 0;
    }

    /**
     * Process follow-ups asynchronously (non-blocking)
     */
    protected function processFollowUpsAsync(): void
    {
        // Use a lock to prevent multiple concurrent requests from processing follow-ups
        $lockKey = 'followup_processing_lock';
        $lockSeconds = 60; // Max lock time

        if (Cache::add($lockKey, true, $lockSeconds)) {
            try {
                // Use Laravel's queue system if available, otherwise process directly
                if (config('queue.default') !== 'sync') {
                    // Dispatch a job to process follow-ups
                    \App\Jobs\ProcessFollowUpsJob::dispatch();
                } else {
                    // Process directly but limit execution time
                    $this->processFollowUpsWithTimeout();
                }

                // Update last processed time
                Cache::put('followup_last_processed', now(), 300); // 5 minutes
            } finally {
                // Release the lock
                Cache::forget($lockKey);
            }
        }
    }

    /**
     * Process follow-ups with a timeout to prevent long-running requests
     */
    protected function processFollowUpsWithTimeout(): void
    {
        // Set a maximum execution time of 30 seconds for follow-up processing
        $maxExecutionTime = 30;
        $startTime = time();

        try {
            // Get a limited number of due follow-ups to prevent long execution
            $dueFollowUps = \App\Models\FollowUp::pending()
                ->where('follow_up_time', '<=', now())
                ->with(['client', 'conversation'])
                ->limit(5) // Process max 5 at a time
                ->get();

            $processed = 0;

            foreach ($dueFollowUps as $followUp) {
                // Check if we're approaching the timeout
                if (time() - $startTime >= $maxExecutionTime) {
                    Log::info('Follow-up processing stopped due to timeout', [
                        'processed' => $processed,
                        'remaining' => $dueFollowUps->count() - $processed
                    ]);
                    break;
                }

                try {
                    // Process individual follow-up
                    $result = $this->processIndividualFollowUp($followUp);
                    if ($result) {
                        $processed++;
                    }
                } catch (\Exception $e) {
                    Log::error('Error processing individual follow-up: ' . $e->getMessage(), [
                        'follow_up_id' => $followUp->id
                    ]);
                }
            }

            if ($processed > 0) {
                Log::info('Auto-processed follow-ups via middleware', [
                    'processed' => $processed,
                    'execution_time' => time() - $startTime
                ]);
            }

        } catch (\Exception $e) {
            Log::error('Error in timeout-limited follow-up processing: ' . $e->getMessage());
        }
    }

    /**
     * Process an individual follow-up (simplified version)
     */
    protected function processIndividualFollowUp(\App\Models\FollowUp $followUp): bool
    {
        try {
            // Skip if client has a scheduled meeting
            if ($this->hasScheduledMeeting($followUp->client_id)) {
                return false;
            }

            // Skip if conversation doesn't exist
            if (!$followUp->conversation) {
                return false;
            }

            // Get message template
            $message = $this->getFollowUpMessage($followUp);

            // Send message via Chatwoot
            $chatwootService = app(\App\Services\ChatwootService::class);
            $messageSent = $chatwootService->sendMessage(
                $followUp->conversation->chatwoot_id,
                $message
            );

            if (!$messageSent) {
                return false;
            }

            // Schedule next follow-up or mark as completed
            $this->scheduleNextFollowUp($followUp);

            return true;

        } catch (\Exception $e) {
            Log::error('Error in individual follow-up processing: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get follow-up message (simplified version)
     */
    protected function getFollowUpMessage(\App\Models\FollowUp $followUp): string
    {
        try {
            // Check if this is a WhatsApp or Facebook Page conversation and get WhatsApp template
            if ($this->isWhatsAppConversation($followUp)) {
                Log::info('Middleware: Using WhatsApp template for channel', [
                    'follow_up_id' => $followUp->id,
                    'channel_type' => $followUp->conversation->channel_type ?? 'unknown'
                ]);

                $whatsappMessage = $this->getWhatsAppTemplate($followUp);
                if ($whatsappMessage) {
                    return $whatsappMessage;
                }
            }

            // Try to get from custom templates first (for non-WhatsApp channels)
            try {
                $templateCode = 'followup_' . str_replace('followup', '', $followUp->follow_up_order);
                Log::info('Middleware: Checking custom template', [
                    'follow_up_id' => $followUp->id,
                    'template_code' => $templateCode
                ]);

                $customTemplate = \App\Models\CustomFollowupTemplate::where('short_code', $templateCode)
                    ->where('is_active', true)
                    ->first();

                if ($customTemplate) {
                    Log::info('Middleware: Using custom template', [
                        'follow_up_id' => $followUp->id,
                        'template_code' => $templateCode,
                        'content_preview' => substr($customTemplate->content, 0, 50) . '...'
                    ]);
                    $message = $customTemplate->content;
                } else {
                    Log::warning('Middleware: No custom template found, using fallback', [
                        'follow_up_id' => $followUp->id,
                        'template_code' => $templateCode
                    ]);
                    // NO FALLBACK - This should never happen if templates exist
                    Log::error('Middleware: CRITICAL - Custom template not found!', [
                        'follow_up_id' => $followUp->id,
                        'template_code' => $templateCode
                    ]);
                    $message = 'Custom template not found for ' . $templateCode;
                }
            } catch (\Exception $e) {
                Log::error('Middleware: Error loading custom template: ' . $e->getMessage());
                // NO FALLBACK - Force use of custom templates only
                Log::error('Middleware: CRITICAL - Exception in custom template loading: ' . $e->getMessage());
                $message = 'Custom template system error';
            }

            // Replace template variables
            return $this->replaceTemplateVariables($message, $followUp);

        } catch (\Exception $e) {
            Log::error('Middleware: Error getting follow-up message: ' . $e->getMessage());
            return 'Hi! We wanted to follow up on your inquiry. Please let us know if you need any assistance.';
        }
    }

    /**
     * Replace template variables in the message
     */
    protected function replaceTemplateVariables(string $template, \App\Models\FollowUp $followUp): string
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
     * Check if the conversation is WhatsApp or Facebook Page type
     */
    protected function isWhatsAppConversation(\App\Models\FollowUp $followUp): bool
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
    protected function getWhatsAppTemplate(\App\Models\FollowUp $followUp): ?string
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
                Log::info('Middleware: No template found for Facebook Page inbox, trying WhatsApp inbox templates', [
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

                Log::info('Middleware: WhatsApp template used for follow-up', [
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

            Log::info('Middleware: No WhatsApp template found for follow-up', [
                'follow_up_id' => $followUp->id,
                'follow_up_order' => $followUp->follow_up_order,
                'inbox_id' => $followUp->inbox_id
            ]);

            return null;

        } catch (\Exception $e) {
            Log::error('Middleware: Error getting WhatsApp template: ' . $e->getMessage(), [
                'follow_up_id' => $followUp->id,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Process WhatsApp template parameters with dynamic client data
     */
    protected function processWhatsAppTemplateParameters(\App\Models\WhatsappTemplate $template, \App\Models\FollowUp $followUp): string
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
            $message = preg_replace('/\{\{\s*' . preg_quote($key, '/') . '\s*\}\}/', $value, $message);
        }

        return $message;
    }

    /**
     * Schedule next follow-up (simplified version)
     */
    protected function scheduleNextFollowUp(\App\Models\FollowUp $followUp): void
    {
        try {
            // Get next follow-up configuration
            $currentFollowUpTime = \App\Models\FollowUpTime::where('key', $followUp->follow_up_time_key)->first();

            if (!$currentFollowUpTime) {
                $followUp->update(['status' => 'completed']);
                return;
            }

            $nextFollowUpTime = $currentFollowUpTime->getNextFollowUpTime();

            if (!$nextFollowUpTime) {
                $followUp->update(['status' => 'completed']);
                return;
            }

            // Calculate next follow-up time (simplified)
            $totalMinutes = ($nextFollowUpTime->hours * 60) + $nextFollowUpTime->minutes;
            $nextDateTime = now()->addMinutes($totalMinutes);

            // Update follow-up
            $followUp->update([
                'follow_up_time' => $nextDateTime,
                'follow_up_order' => $nextFollowUpTime->key,
                'follow_up_time_key' => $nextFollowUpTime->key,
                'status' => 'pending'
            ]);

        } catch (\Exception $e) {
            Log::error('Error scheduling next follow-up: ' . $e->getMessage());
            $followUp->update(['status' => 'completed']);
        }
    }

    /**
     * Check if client has a scheduled meeting
     */
    protected function hasScheduledMeeting(int $clientId): bool
    {
        try {
            return \App\Models\Meeting::where('client_id', $clientId)
                ->where('meeting_status', 'scheduled')
                ->where('meeting_date', '>=', now())
                ->exists();
        } catch (\Exception $e) {
            return false;
        }
    }
}
