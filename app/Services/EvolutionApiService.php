<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EvolutionApiService
{
    private string $baseUrl;
    private string $apiKey;
    private string $instanceName;

    public function __construct()
    {
        $this->baseUrl = config('services.evolution_api.url', 'http://localhost:8080');
        $this->apiKey = config('services.evolution_api.key', 'ais@1234');
        $this->instanceName = config('services.evolution_api.instance', 'ais-whatsapp');
    }

    /**
     * Send text message
     */
    public function sendTextMessage(string $phoneNumber, string $text, ?string $instanceName = null): ?array
    {
        try {
            // Ensure phone number is in correct format (without @s.whatsapp.net)
            $phoneNumber = $this->formatPhoneNumber($phoneNumber);
            $instance = $this->getInstanceIdentifier($instanceName);

            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/message/sendText/{$instance}", [
                'number' => $phoneNumber,
                'text' => $text,
            ]);

            if ($response->successful()) {
                Log::info('Evolution API: Message sent successfully', [
                    'phone' => $phoneNumber,
                    'instance' => $instanceName ?? $this->instanceName,
                    'response' => $response->json(),
                ]);

                return $response->json();
            }

            Log::error('Evolution API: Failed to send message', [
                'phone' => $phoneNumber,
                'instance' => $instanceName ?? $this->instanceName,
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('Evolution API: Error sending message', [
                'phone' => $phoneNumber,
                'instance' => $instanceName ?? $this->instanceName,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Send media message (image, video, document, audio)
     */
    public function sendMediaMessage(
        string $phoneNumber,
        string $mediaUrl,
        string $caption = '',
        string $mediaType = 'image',
        ?string $fileName = null,
        ?string $mimeType = null,
        ?string $instanceName = null
    ): ?array {
        try {
            $phoneNumber = $this->formatPhoneNumber($phoneNumber);
            $instance = $this->getInstanceIdentifier($instanceName);

            $payload = [
                'number' => $phoneNumber,
                'mediatype' => $mediaType,
                'media' => $mediaUrl,
                'caption' => $caption,
            ];

            if (!empty($fileName) && $mediaType !== 'video') {
                $normalizedName = $this->normalizeFileName($fileName, $mimeType, $mediaType);
                if ($normalizedName) {
                    $payload['filename'] = $normalizedName;
                    $payload['fileName'] = $normalizedName;
                }
            }

            if (!empty($mimeType)) {
                $payload['mimetype'] = $mimeType;
            }

            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/message/sendMedia/{$instance}", $payload);

            if ($response->successful()) {
                Log::info('Evolution API: Media sent successfully', [
                    'phone' => $phoneNumber,
                    'instance' => $instanceName ?? $this->instanceName,
                    'media_type' => $mediaType,
                ]);

                return $response->json();
            }

            Log::error('Evolution API: Failed to send media', [
                'phone' => $phoneNumber,
                'instance' => $instanceName ?? $this->instanceName,
                'status' => $response->status(),
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('Evolution API: Error sending media', [
                'phone' => $phoneNumber,
                'instance' => $instanceName ?? $this->instanceName,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Get instance connection status
     */
    public function getInstanceStatus(): ?array
    {
        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
            ])->get("{$this->baseUrl}/instance/connectionState/{$this->getInstanceIdentifier()}");

            if ($response->successful()) {
                return $response->json();
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Evolution API: Error getting instance status', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Get instance QR code
     */
    public function getQRCode(): ?array
    {
        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
            ])->get("{$this->baseUrl}/instance/connect/{$this->getInstanceIdentifier()}");

            if ($response->successful()) {
                return $response->json();
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Evolution API: Error getting QR code', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Logout instance
     */
    public function logout(): ?array
    {
        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
            ])->delete("{$this->baseUrl}/instance/logout/{$this->getInstanceIdentifier()}");

            if ($response->successful()) {
                return $response->json();
            }

            return null;
        } catch (\Exception $e) {
            Log::error('Evolution API: Error logging out', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Format phone number (remove WhatsApp JID suffixes if present)
     */
    private function formatPhoneNumber(string $phoneNumber): string
    {
        $trimmed = trim($phoneNumber);

        // Evolution API can accept full JIDs for linked-device contacts (@lid)
        if (str_contains($trimmed, '@lid')) {
            return $trimmed;
        }

        return str_replace(['@s.whatsapp.net', '@g.us'], '', $trimmed);
    }

    private function normalizeFileName(?string $fileName, ?string $mimeType, string $mediaType): ?string
    {
        if (!$fileName) {
            return null;
        }

        $trimmed = trim($fileName);

        if ($trimmed === '') {
            return null;
        }

        $extension = strtolower(pathinfo($trimmed, PATHINFO_EXTENSION));
        if ($extension === '') {
            $extension = $this->guessExtensionFromMime($mimeType, $mediaType);
            if ($extension) {
                $trimmed .= '.' . $extension;
            }
        }

        return $trimmed;
    }

    private function guessExtensionFromMime(?string $mimeType, string $mediaType): ?string
    {
        $map = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'video/mp4' => 'mp4',
            'video/3gpp' => '3gp',
            'audio/mpeg' => 'mp3',
            'audio/ogg' => 'ogg',
            'audio/aac' => 'aac',
            'audio/mp4' => 'm4a',
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'application/vnd.ms-powerpoint' => 'ppt',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
            'text/plain' => 'txt',
            'text/csv' => 'csv',
        ];

        if ($mimeType && isset($map[strtolower($mimeType)])) {
            return $map[strtolower($mimeType)];
        }

        return match ($mediaType) {
            'image' => 'jpg',
            'video' => 'mp4',
            'audio' => 'mp3',
            default => 'pdf',
        };
    }

    /**
     * Resolve the instance identifier to use in API paths
     */
    private function getInstanceIdentifier(?string $instanceName = null): string
    {
        return rawurlencode($instanceName ?? $this->instanceName);
    }

    /**
     * Set webhook URL
     */
    public function setWebhook(string $webhookUrl, array $events = []): ?array
    {
        try {
            $defaultEvents = [
                'MESSAGES_UPSERT',
                'MESSAGES_UPDATE',
                'CONNECTION_UPDATE',
            ];

            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post("{$this->baseUrl}/webhook/set/{$this->getInstanceIdentifier()}", [
                'webhook' => [
                    'enabled' => true,
                    'url' => $webhookUrl,
                    'events' => empty($events) ? $defaultEvents : $events,
                    'webhook_by_events' => false,
                ]
            ]);

            if ($response->successful()) {
                Log::info('Evolution API: Webhook set successfully', [
                    'url' => $webhookUrl,
                    'response' => $response->json(),
                ]);

                return $response->json();
            }

            Log::error('Evolution API: Failed to set webhook', [
                'status' => $response->status(),
                'response' => $response->body(),
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error('Evolution API: Error setting webhook', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}



