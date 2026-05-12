<?php

namespace App\Services;

use App\Models\InboxChannel;
use App\Models\WhatsappTemplate;
use App\Traits\UsesChatwootConfiguration;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Exception;

class WhatsappTemplateService
{
    use UsesChatwootConfiguration;
    
    protected ChatwootService $chatwootService;

    public function __construct(ChatwootService $chatwootService)
    {
        $this->chatwootService = $chatwootService;
    }

    /**
     * Fetch and sync WhatsApp templates from Chatwoot
     */
    public function syncWhatsappTemplates(): array
    {
        try {
            Log::info('Starting WhatsApp templates sync from Chatwoot');

            // Get authentication token
            $authData = $this->authenticateWithChatwoot();
            if (!$authData) {
                throw new Exception('Failed to authenticate with Chatwoot');
            }

            // Fetch inboxes from Chatwoot
            $inboxes = $this->fetchInboxes($authData);
            if (empty($inboxes)) {
                throw new Exception('No inboxes found in Chatwoot');
            }

            $syncResults = [
                'total_inboxes' => count($inboxes),
                'whatsapp_inboxes' => 0,
                'templates_synced' => 0,
                'channels_synced' => 0,
                'errors' => []
            ];

            DB::beginTransaction();

            foreach ($inboxes as $inbox) {
                try {
                    // Process only WhatsApp inboxes
                    if ($inbox['channel_type'] === 'Channel::Whatsapp') {
                        $syncResults['whatsapp_inboxes']++;

                        // Sync inbox channel
                        $this->syncInboxChannel($inbox);
                        $syncResults['channels_synced']++;

                        // Sync WhatsApp templates if they exist
                        if (isset($inbox['message_templates']) && is_array($inbox['message_templates'])) {
                            $templateCount = $this->syncTemplatesForInbox($inbox);
                            $syncResults['templates_synced'] += $templateCount;
                        }
                    }
                } catch (Exception $e) {
                    $syncResults['errors'][] = "Error processing inbox {$inbox['id']}: " . $e->getMessage();
                    Log::error('Error processing inbox', [
                        'inbox_id' => $inbox['id'],
                        'error' => $e->getMessage()
                    ]);
                }
            }

            DB::commit();

            Log::info('WhatsApp templates sync completed', $syncResults);
            return $syncResults;

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('WhatsApp templates sync failed', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Authenticate with Chatwoot
     */
    private function authenticateWithChatwoot(): ?array
    {
        // Check cache first
        $cacheKey = 'chatwoot_whatsapp_auth';
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            if (!$this->hasChatwootConfig()) {
                Log::error('No valid Chatwoot configuration found for authentication');
                return null;
            }

            $response = Http::post($this->getChatwootHost() . '/auth/sign_in', [
                'email' => $this->getChatwootEmail(),
                'password' => $this->getChatwootPassword()
            ]);

            if ($response->successful()) {
                $authorization = $response->header('Authorization');
                $uid = $response->header('uid');
                $data = $response->json('data', []);
                $apiAccessToken = $data['access_token'] ?? null;

                if ($authorization && $apiAccessToken) {
                    $authData = [
                        'authorization' => $authorization,
                        'uid' => $uid,
                        'api_access_token' => $apiAccessToken
                    ];

                    // Cache for 50 minutes
                    Cache::put($cacheKey, $authData, 3000);

                    Log::info('Successfully authenticated with Chatwoot for WhatsApp templates');
                    return $authData;
                }
            }

            Log::error('Failed to authenticate with Chatwoot for WhatsApp templates', [
                'status' => $response->status(),
                'response' => $response->body()
            ]);
            return null;
        } catch (Exception $e) {
            Log::error('Exception during Chatwoot authentication for WhatsApp templates', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Fetch inboxes from Chatwoot API
     */
    private function fetchInboxes(array $authData): array
    {
        $url = $this->buildChatwootApiUrl('inboxes');
        if (!$url) {
            Log::error('Failed to build inboxes API URL - no valid Chatwoot configuration');
            return [];
        }

        $response = Http::withHeaders([
            'Authorization' => $authData['authorization'],
            'uid' => $authData['uid'],
            'api_access_token' => $authData['api_access_token'],
        ])->get($url);

        if ($response->successful()) {
            $data = $response->json();
            return $data['payload'] ?? [];
        }

        Log::error('Failed to fetch inboxes from Chatwoot', [
            'status' => $response->status(),
            'response' => $response->body()
        ]);

        return [];
    }

    /**
     * Sync inbox channel data
     */
    private function syncInboxChannel(array $inboxData): InboxChannel
    {
        return InboxChannel::updateOrCreate(
            ['inbox_id' => $inboxData['id']],
            [
                'name' => $inboxData['name'],
                'channel_type' => $inboxData['channel_type'],
                'channel_id' => $inboxData['channel_id'],
                'avatar_url' => $inboxData['avatar_url'],
                'greeting_enabled' => $inboxData['greeting_enabled'] ?? false,
                'greeting_message' => $inboxData['greeting_message'],
                'working_hours_enabled' => $inboxData['working_hours_enabled'] ?? false,
                'working_hours' => $inboxData['working_hours'] ?? null,
                'timezone' => $inboxData['timezone'],
                'phone_number' => $inboxData['phone_number'] ?? null,
                'provider' => $inboxData['provider'] ?? null,
                'provider_config' => $inboxData['provider_config'] ?? null,
            ]
        );
    }

    /**
     * Sync WhatsApp templates for a specific inbox
     */
    private function syncTemplatesForInbox(array $inboxData): int
    {
        $templates = $inboxData['message_templates'] ?? [];
        $syncedCount = 0;

        foreach ($templates as $templateData) {
            try {
                WhatsappTemplate::updateOrCreate(
                    ['template_id' => $templateData['id']],
                    [
                        'name' => $templateData['name'],
                        'status' => $templateData['status'],
                        'category' => $templateData['category'],
                        'language' => $templateData['language'],
                        'components' => $templateData['components'],
                        'parameter_format' => $templateData['parameter_format'] ?? null,
                        'sub_category' => $templateData['sub_category'] ?? null,
                        'previous_category' => $templateData['previous_category'] ?? null,
                        'inbox_id' => $inboxData['id'],
                        'inbox_name' => $inboxData['name'],
                        'channel_type' => $inboxData['channel_type'],
                    ]
                );
                $syncedCount++;
            } catch (Exception $e) {
                Log::error('Error syncing template', [
                    'template_id' => $templateData['id'],
                    'template_name' => $templateData['name'],
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $syncedCount;
    }

    /**
     * Get all WhatsApp templates grouped by category
     */
    public function getTemplatesByCategory(): array
    {
        $templates = WhatsappTemplate::with('inboxChannel')
            ->approved()
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return $templates->groupBy('category')->toArray();
    }

    /**
     * Get templates for a specific inbox
     */
    public function getTemplatesForInbox(int $inboxId): array
    {
        return WhatsappTemplate::where('inbox_id', $inboxId)
            ->approved()
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->toArray();
    }

    /**
     * Get template by ID
     */
    public function getTemplate(int $templateId): ?WhatsappTemplate
    {
        return WhatsappTemplate::find($templateId);
    }

    /**
     * Get all WhatsApp inbox channels
     */
    public function getWhatsappChannels(): array
    {
        return InboxChannel::whatsapp()
            ->orderBy('name')
            ->get()
            ->toArray();
    }
}
