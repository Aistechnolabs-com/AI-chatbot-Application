<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'chatwoot' => [
        'host' => env('CHATWOOT_HOST', 'https://aisagent.aistechnolabs.com'), // For authentication
        'api_host' => env('CHATWOOT_API_HOST', 'https://aisagent.aistechnolabs.com/api'), // For API calls
        'api_version' => env('CHATWOOT_API_VERSION', 'v1'),
        'account_id' => env('CHATWOOT_ACCOUNT_ID', '3'),
        'email' => env('CHATWOOT_EMAIL', 'nik@aistechnolabs.com'),
        'password' => env('CHATWOOT_PASSWORD', 'Admin@123'),
        'api_access_token' => env('CHATWOOT_API_KEY', '3ZRJmecx8tHrwXJmkSGTUT57'), // Platform API key for server-to-server communication
    ],

    'n8n' => [
        'webhook_url' => env('N8N_WEBHOOK_URL'),
        'api_key' => env('N8N_API_KEY'),
        'timeout' => env('N8N_TIMEOUT', 30),
        'enabled' => env('N8N_ENABLED', true),
        'group_incoming_messages' => env('N8N_GROUP_INCOMING_MESSAGES', true),
        'message_grouping_wait_seconds' => env('N8N_MESSAGE_GROUPING_WAIT_SECONDS', 15),
        'use_mock_responses' => env('N8N_USE_MOCK_RESPONSES', false),
        'use_ai_for_followups' => env('N8N_USE_AI_FOR_FOLLOWUPS', false),
        'followup_webhook_url' => env('N8N_FOLLOWUP_WEBHOOK_URL', env('N8N_WEBHOOK_URL')),
    ],

    'n8n-alliance' => [
        'webhook_url' => env('N8N_ALLIANCE_WEBHOOK_URL'),
        'api_key' => env('N8N_ALLIANCE_API_KEY'),
        'timeout' => env('N8N_ALLIANCE_TIMEOUT', 30),
        'enabled' => env('N8N_ALLIANCE_ENABLED', true),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', env('APP_URL') . '/google/callback'),
    ],

    'evolution_api' => [
        'url' => env('EVOLUTION_API_URL', 'https://evolutionapi.aistechnolabs.in'),
        'key' => env('EVOLUTION_API_KEY', 'ais@1234'),
        'instance' => env('EVOLUTION_INSTANCE_NAME', 'ais-whatsapp'),
    ],

    'calendly_alliance' => [
        'name' => env('CALENDLY_ALLIANCE_NAME'),
        'link' => env('CALENDLY_ALLIANCE_LINK'),
        'token' => env('CALENDLY_ALLIANCE_TOKEN'), // Alias for backward compatibility
        'webhook_signing_key' => env('CALENDLY_ALLIANCE_WEBHOOK_SIGNING_KEY'),
    ],
    'calendly_ais' => [
        'name' => env('CALENDLY_AIS_NAME'),
        'link' => env('CALENDLY_AIS_LINK'),
        'token' => env('CALENDLY_AIS_TOKEN'),
        'webhook_signing_key' => env('CALENDLY_AIS_WEBHOOK_SIGNING_KEY'),
    ],

    'periskope' => [
        'send_url' => env('PERISKOPE_SEND_URL'),
        'api_token' => env('PERISKOPE_API_TOKEN'),
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
    ],

    'novu' => [
        'api_key' => env('NOVU_API_KEY'),
        'app_id' => env('NOVU_APP_ID'),
        'workflow_id' => env('NOVU_WORKFLOW_ID', 'new-message'),
        'assignment_workflow_id' => env('NOVU_ASSIGNMENT_WORKFLOW_ID', 'new-message'),
        'vapid_public_key' => env('NOVU_VAPID_PUBLIC_KEY'),
        'push_provider' => env('NOVU_PUSH_PROVIDER', 'fcm'),
        'push_integration_id' => env('NOVU_PUSH_INTEGRATION_ID'),
    ],

    'firebase' => [
        'api_key' => env('FIREBASE_API_KEY'),
        'auth_domain' => env('FIREBASE_AUTH_DOMAIN'),
        'project_id' => env('FIREBASE_PROJECT_ID'),
        'storage_bucket' => env('FIREBASE_STORAGE_BUCKET'),
        'messaging_sender_id' => env('FIREBASE_MESSAGING_SENDER_ID'),
        'app_id' => env('FIREBASE_APP_ID'),
        'measurement_id' => env('FIREBASE_MEASUREMENT_ID'),
        'private_key_id' => env('FIREBASE_PRIVATE_KEY_ID'),
        'private_key' => env('FIREBASE_PRIVATE_KEY'),
        'client_email' => env('FIREBASE_CLIENT_EMAIL'),
        'client_id' => env('FIREBASE_CLIENT_ID'),
    ],



];
