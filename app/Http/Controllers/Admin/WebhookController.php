<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebhookPayload;
use Illuminate\Http\Request;
use Carbon\Carbon;

class WebhookController extends Controller
{
    public function index()
    {
        // Static webhook data - in a real application, this would come from database
        $webhooks = [
            'conversation' => [
                'name' => 'Conversation Webhook',
                'url' => url('/api/webhook/conversation'),
                'description' => 'Receives conversation_created, conversation_updated, message_created events from Chatwoot',
                'events' => ['conversation_created', 'conversation_updated', 'message_created'],
                'payloads_count' => WebhookPayload::where('webhook_type', 'conversation')->count(),
                'last_received' => WebhookPayload::where('webhook_type', 'conversation')->latest()->first()?->created_at?->diffForHumans() ?? 'Never',
            ],
            'contact' => [
                'name' => 'Contact Webhook',
                'url' => url('/api/webhook/contact'),
                'description' => 'Receives contact_created, contact_updated events from Chatwoot',
                'events' => ['contact_created', 'contact_updated'],
                'payloads_count' => WebhookPayload::where('webhook_type', 'contact')->count(),
                'last_received' => WebhookPayload::where('webhook_type', 'contact')->latest()->first()?->created_at?->diffForHumans() ?? 'Never',
            ]
        ];

        return view('admin.webhooks.index', compact('webhooks'));
    }

    /**
     * Display payloads for a specific webhook type
     */
    public function payloads($type)
    {
        $webhookData = [
            'conversation' => [
                'name' => 'Conversation Webhook',
                'url' => url('/api/webhook/conversation'),
                'description' => 'Receives conversation events from Chatwoot',
                'events' => ['conversation_created', 'conversation_updated', 'message_created'],
            ],
            'contact' => [
                'name' => 'Contact Webhook',
                'url' => url('/api/webhook/contact'),
                'description' => 'Receives contact events from Chatwoot',
                'events' => ['contact_created', 'contact_updated'],
            ],
        ];

        if (!isset($webhookData[$type])) {
            abort(404);
        }

        $webhookData = $webhookData[$type];
        $payloads = WebhookPayload::where('webhook_type', $type)->latest()->paginate(20);

        return view('admin.webhooks.payloads', compact('webhookData', 'payloads'));
    }
}
