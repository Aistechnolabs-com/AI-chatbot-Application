<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ChatwootWebhookController;
use App\Http\Controllers\PeriskopeWebhookController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\CalendlyWebhookController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\FollowUpTimeController;
use App\Http\Controllers\BusinessHoursController;
use App\Http\Controllers\N8nMessageController;
use Illuminate\Support\Facades\Log;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Chatwoot Webhook Endpoints
Route::prefix('webhook')->group(function () {
    // Main Chatwoot webhooks - stores data AND creates follow-ups
    Route::post('/conversation', [ChatwootWebhookController::class, 'handleConversation']);
    Route::post('/contact', [ChatwootWebhookController::class, 'handleContact']);
    Route::post('/periskope', [PeriskopeWebhookController::class, 'handle']);

    // Calendly webhook
    Route::post('/calendly', [CalendlyWebhookController::class, 'handle']);
    Route::get('/calendly', function () {
        return response()->json(['status' => 'ok', 'message' => 'Calendly webhook endpoint is accessible']);
    });
});

// Calendly meeting check endpoint (for iframe integration)
Route::get('/check-calendly-meeting', [CalendlyWebhookController::class, 'checkMeeting'])->name('api.calendly.check');

// Reopen webhook group
Route::prefix('webhook')->group(function () {
    // Meeting webhooks (if needed)
    Route::post('/meeting/scheduled', [WebhookController::class, 'handleMeetingScheduled']);
    Route::post('/meeting/completed', [WebhookController::class, 'handleMeetingCompleted']);
});

// Evolution API WhatsApp Webhook (public, no CSRF)
Route::post('/webhooks/evolution', [\App\Http\Controllers\WhatsAppWebhookController::class, 'handle']);

// Telegram Bot API Webhook (public, no CSRF, per-channel)
Route::post('/webhooks/telegram/{channelId}', [\App\Http\Controllers\TelegramWebhookController::class, 'handle']);

// Test webhook endpoint for debugging
Route::post('/webhook/test', function (Request $request) {
    try {
        Log::info('Test webhook received', ['payload' => $request->all()]);

        return response()->json([
            'success' => true,
            'message' => 'Test webhook received successfully',
            'payload' => $request->all()
        ]);
    } catch (\Exception $e) {
        Log::error('Test webhook error: ' . $e->getMessage());
        return response()->json(['error' => $e->getMessage()], 500);
    }
});

// Simplified conversation webhook for debugging
Route::post('/webhook/conversation-debug', function (Request $request) {
    try {
        $payload = $request->all();
        $event = $payload['event'] ?? null;

        Log::info('Debug conversation webhook received', [
            'event' => $event,
            'payload_keys' => array_keys($payload)
        ]);

        // Try to create webhook payload record
        $webhookPayload = \App\Models\WebhookPayload::create([
            'webhook_id' => 9, // Conversation webhook ID
            'webhook_type' => 'conversation',
            'event_type' => $event ?? 'unknown',
            'payload' => $payload,
            'status' => 'pending',
            'source_ip' => $request->ip(),
            'received_at' => now(),
        ]);

        Log::info('Webhook payload created successfully', ['id' => $webhookPayload->id]);

        return response()->json([
            'success' => true,
            'message' => 'Debug webhook processed',
            'event' => $event,
            'webhook_id' => $webhookPayload->id
        ]);

    } catch (\Exception $e) {
        Log::error('Debug webhook error: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString()
        ]);
        return response()->json(['error' => $e->getMessage()], 500);
    }
});

// Follow-up Management API Routes
Route::prefix('follow-ups')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [FollowUpController::class, 'index']);
    Route::post('/', [FollowUpController::class, 'store']);
    Route::get('/stats', [FollowUpController::class, 'stats']);
    Route::get('/due', [FollowUpController::class, 'due']);
    Route::post('/process', [FollowUpController::class, 'process']);
    Route::post('/pause', [FollowUpController::class, 'pause']);
    Route::post('/resume', [FollowUpController::class, 'resume']);
    Route::post('/cancel', [FollowUpController::class, 'cancel']);
    Route::get('/client/{clientId}', [FollowUpController::class, 'byClient']);
    Route::get('/{followUp}', [FollowUpController::class, 'show']);
    Route::put('/{followUp}', [FollowUpController::class, 'update']);
    Route::delete('/{followUp}', [FollowUpController::class, 'destroy']);
});

// Business Hours Management API Routes
Route::prefix('business-hours')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [BusinessHoursController::class, 'index']);
    Route::post('/', [BusinessHoursController::class, 'store']);
    Route::get('/inbox/{inboxId}', [BusinessHoursController::class, 'byInbox']);
    Route::get('/inbox/{inboxId}/weekly', [BusinessHoursController::class, 'weeklySchedule']);
    Route::get('/status', [BusinessHoursController::class, 'checkCurrentStatus']);
    Route::post('/bulk-update', [BusinessHoursController::class, 'bulkUpdate']);
    Route::get('/{businessHours}', [BusinessHoursController::class, 'show']);
    Route::put('/{businessHours}', [BusinessHoursController::class, 'update']);
    Route::delete('/{businessHours}', [BusinessHoursController::class, 'destroy']);
    Route::post('/{businessHours}/toggle', [BusinessHoursController::class, 'toggleActive']);
});

// Follow-up Times Management API Routes
Route::prefix('follow-up-times')->middleware('auth:sanctum')->group(function () {
    Route::get('/', [FollowUpTimeController::class, 'index']);
    Route::post('/', [FollowUpTimeController::class, 'store']);
    Route::get('/sequence', [FollowUpTimeController::class, 'sequence']);
    Route::get('/options', [FollowUpTimeController::class, 'options']);
    Route::get('/stats', [FollowUpTimeController::class, 'stats']);
    Route::post('/bulk-update-order', [FollowUpTimeController::class, 'bulkUpdateOrder']);
    Route::get('/{followUpTime}', [FollowUpTimeController::class, 'show']);
    Route::put('/{followUpTime}', [FollowUpTimeController::class, 'update']);
    Route::delete('/{followUpTime}', [FollowUpTimeController::class, 'destroy']);
    Route::post('/{followUpTime}/toggle', [FollowUpTimeController::class, 'toggleActive']);
});

// Tags API Routes (For AI Integration)
Route::prefix('tags')->group(function () {
    // Public endpoint for AI to get all active tags
    Route::get('/ai', [\App\Http\Controllers\TagController::class, 'getForAI']);

    // Authenticated routes
    Route::middleware('auth:sanctum')->group(function () {
        // Assign/remove tags from conversations
        Route::post('/assign', [\App\Http\Controllers\TagController::class, 'assignToConversation']);
        Route::post('/remove', [\App\Http\Controllers\TagController::class, 'removeFromConversation']);
    });
});

// n8n Integration API Routes
Route::prefix('n8n')->group(function () {
    Route::post('/save-client', [N8nMessageController::class, 'saveClient']);
    Route::post('/save-meeting', [N8nMessageController::class, 'saveMeeting']);
    // Test n8n connection (no auth required for testing)
    Route::get('/test-connection', [N8nMessageController::class, 'testConnection']);

    // Authenticated routes
    Route::middleware('auth:sanctum')->group(function () {
        // Send message to n8n
        Route::post('/send', [N8nMessageController::class, 'sendToN8n']);

        // Trigger n8n for a specific message
        Route::post('/trigger/{messageId}', [N8nMessageController::class, 'triggerN8n']);

        // Debug extraction
        Route::post('/debug-extraction', [N8nMessageController::class, 'debugExtraction']);

        // Test complete flow
        Route::post('/test-complete-flow', [N8nMessageController::class, 'testCompleteFlow']);

        // Test with simulated response
        Route::post('/test-simulated-response', [N8nMessageController::class, 'testWithSimulatedResponse']);

        // Toggle mock responses
        Route::post('/toggle-mock-responses', [N8nMessageController::class, 'toggleMockResponses']);

        // Client AI management
        Route::post('/toggle-client-ai', [N8nMessageController::class, 'toggleClientAi']);
        Route::get('/client-ai-status', [N8nMessageController::class, 'getClientAiStatus']);

        // Get n8n responses
        Route::get('/responses/conversation/{conversationId}', [N8nMessageController::class, 'getConversationResponses']);
        Route::get('/responses/message/{messageId}', [N8nMessageController::class, 'getMessageResponses']);
    });
});
