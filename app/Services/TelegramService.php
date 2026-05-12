<?php

namespace App\Services;

use App\Models\Channel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class TelegramService
{
    /**
     * Telegram Bot API base URL
     */
    protected const API_BASE = 'https://api.telegram.org/bot';

    /**
     * Telegram file download base URL
     */
    protected const FILE_BASE = 'https://api.telegram.org/file/bot';

    // ─────────────────────────────────────────────────────────────
    // Core API Request
    // ─────────────────────────────────────────────────────────────

    /**
     * Make a request to the Telegram Bot API.
     */
    public function makeRequest(Channel $channel, string $method, array $params = []): mixed
    {
        $token = $this->getToken($channel);
        if (!$token) {
            Log::error('TelegramService: No bot_token in channel configuration', ['channel_id' => $channel->id]);
            return null;
        }

        $url = self::API_BASE . "{$token}/{$method}";

        try {
            $response = Http::timeout(30)->post($url, $params);

            if ($response->successful() && $response->json('ok')) {
                return $response->json('result');
            }

            Log::error("TelegramService API error: {$method}", [
                'channel_id' => $channel->id,
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error("TelegramService exception: {$method}", [
                'channel_id' => $channel->id,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Make a request using a raw token (for validation before channel creation).
     */
    public function makeRequestWithToken(string $token, string $method, array $params = []): ?array
    {
        $url = self::API_BASE . "{$token}/{$method}";

        try {
            $response = Http::timeout(15)->post($url, $params);

            if ($response->successful() && $response->json('ok')) {
                return $response->json('result');
            }

            Log::error("TelegramService API error (raw token): {$method}", [
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            return null;
        } catch (\Exception $e) {
            Log::error("TelegramService exception (raw token): {$method}", [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    // ─────────────────────────────────────────────────────────────
    // Bot Identity
    // ─────────────────────────────────────────────────────────────

    /**
     * Validate a bot token by calling getMe.
     *
     * @return array|null Bot info (id, is_bot, first_name, username) or null on failure
     */
    public function validateToken(string $token): ?array
    {
        return $this->makeRequestWithToken($token, 'getMe');
    }

    /**
     * Get bot info for a channel.
     */
    public function getMe(Channel $channel): ?array
    {
        return $this->makeRequest($channel, 'getMe');
    }

    // ─────────────────────────────────────────────────────────────
    // Webhook Management
    // ─────────────────────────────────────────────────────────────

    /**
     * Register the webhook URL with Telegram for a given channel.
     */
    public function setWebhook(Channel $channel, string $webhookUrl): bool
    {
        $config = $channel->configuration ?? [];
        $secret = $config['webhook_secret'] ?? null;

        $params = [
            'url' => $webhookUrl,
            'allowed_updates' => ['message', 'edited_message', 'my_chat_member', 'chat_member'],
        ];

        if ($secret) {
            $params['secret_token'] = $secret;
        }

        $result = $this->makeRequest($channel, 'setWebhook', $params);

        if ($result !== null) {
            Log::info('TelegramService: Webhook set successfully', [
                'channel_id' => $channel->id,
                'url' => $webhookUrl,
            ]);
            return true;
        }

        return false;
    }

    /**
     * Remove the webhook from Telegram.
     */
    public function deleteWebhook(Channel $channel): bool
    {
        $result = $this->makeRequest($channel, 'deleteWebhook');
        return $result !== null;
    }

    /**
     * Get current webhook info.
     */
    public function getWebhookInfo(Channel $channel): ?array
    {
        return $this->makeRequest($channel, 'getWebhookInfo');
    }

    // ─────────────────────────────────────────────────────────────
    // Sending Messages
    // ─────────────────────────────────────────────────────────────

    /**
     * Send a text message.
     */
    public function sendMessage(Channel $channel, int|string $chatId, string $text, array $options = []): ?array
    {
        $params = array_merge([
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => $options['parse_mode'] ?? null,
        ], $options);

        // Remove null values
        $params = array_filter($params, fn($v) => $v !== null);

        return $this->makeRequest($channel, 'sendMessage', $params);
    }

    /**
     * Send a photo.
     */
    public function sendPhoto(Channel $channel, int|string $chatId, string $photo, ?string $caption = null, array $options = []): ?array
    {
        return $this->makeRequest($channel, 'sendPhoto', array_filter([
            'chat_id' => $chatId,
            'photo' => $photo,
            'caption' => $caption,
            'parse_mode' => $options['parse_mode'] ?? null,
        ]));
    }

    /**
     * Send a document.
     */
    public function sendDocument(Channel $channel, int|string $chatId, string $document, ?string $caption = null, array $options = []): ?array
    {
        return $this->makeRequest($channel, 'sendDocument', array_filter([
            'chat_id' => $chatId,
            'document' => $document,
            'caption' => $caption,
            'parse_mode' => $options['parse_mode'] ?? null,
        ]));
    }

    /**
     * Send a video.
     */
    public function sendVideo(Channel $channel, int|string $chatId, string $video, ?string $caption = null, array $options = []): ?array
    {
        return $this->makeRequest($channel, 'sendVideo', array_filter([
            'chat_id' => $chatId,
            'video' => $video,
            'caption' => $caption,
            'parse_mode' => $options['parse_mode'] ?? null,
        ]));
    }

    /**
     * Send an audio file.
     */
    public function sendAudio(Channel $channel, int|string $chatId, string $audio, ?string $caption = null, array $options = []): ?array
    {
        return $this->makeRequest($channel, 'sendAudio', array_filter([
            'chat_id' => $chatId,
            'audio' => $audio,
            'caption' => $caption,
            'parse_mode' => $options['parse_mode'] ?? null,
        ]));
    }

    /**
     * Send a voice message.
     */
    public function sendVoice(Channel $channel, int|string $chatId, string $voice, ?string $caption = null, array $options = []): ?array
    {
        return $this->makeRequest($channel, 'sendVoice', array_filter([
            'chat_id' => $chatId,
            'voice' => $voice,
            'caption' => $caption,
            'parse_mode' => $options['parse_mode'] ?? null,
        ]));
    }

    // ─────────────────────────────────────────────────────────────
    // Chat Info
    // ─────────────────────────────────────────────────────────────

    /**
     * Get info about a chat.
     */
    public function getChat(Channel $channel, int|string $chatId): ?array
    {
        return $this->makeRequest($channel, 'getChat', ['chat_id' => $chatId]);
    }

    /**
     * Get the number of members in a chat.
     */
    public function getChatMemberCount(Channel $channel, int|string $chatId): ?int
    {
        $result = $this->makeRequest($channel, 'getChatMemberCount', ['chat_id' => $chatId]);
        return $result; // returns int directly
    }

    /**
     * Get administrators in a chat.
     */
    public function getChatAdministrators(Channel $channel, int|string $chatId): ?array
    {
        return $this->makeRequest($channel, 'getChatAdministrators', ['chat_id' => $chatId]);
    }

    // ─────────────────────────────────────────────────────────────
    // File Downloads
    // ─────────────────────────────────────────────────────────────

    /**
     * Get file info (to construct download URL).
     */
    public function getFile(Channel $channel, string $fileId): ?array
    {
        return $this->makeRequest($channel, 'getFile', ['file_id' => $fileId]);
    }

    /**
     * Build the full download URL for a Telegram file.
     */
    public function getFileDownloadUrl(Channel $channel, string $filePath): ?string
    {
        $token = $this->getToken($channel);
        if (!$token) {
            return null;
        }

        return self::FILE_BASE . "{$token}/{$filePath}";
    }

    /**
     * Download a file from Telegram and store it locally.
     *
     * @return string|null The local storage path, or null on failure
     */
    public function downloadAndStoreFile(Channel $channel, string $fileId, string $directory = 'telegram_attachments'): ?string
    {
        // Step 1: Get file path from Telegram
        $fileInfo = $this->getFile($channel, $fileId);
        if (!$fileInfo || empty($fileInfo['file_path'])) {
            Log::error('TelegramService: Failed to get file info', ['file_id' => $fileId]);
            return null;
        }

        $downloadUrl = $this->getFileDownloadUrl($channel, $fileInfo['file_path']);
        if (!$downloadUrl) {
            return null;
        }

        // Step 2: Download the file
        try {
            $response = Http::timeout(60)->get($downloadUrl);

            if (!$response->successful()) {
                Log::error('TelegramService: Failed to download file', [
                    'url' => $downloadUrl,
                    'status' => $response->status(),
                ]);
                return null;
            }

            // Step 3: Store locally
            $extension = pathinfo($fileInfo['file_path'], PATHINFO_EXTENSION) ?: 'bin';
            $filename = $directory . '/' . uniqid('tg_') . '.' . $extension;

            Storage::disk('public')->put($filename, $response->body());

            Log::info('TelegramService: File downloaded and stored', [
                'file_id' => $fileId,
                'local_path' => $filename,
                'size' => $fileInfo['file_size'] ?? 'unknown',
            ]);

            return $filename;
        } catch (\Exception $e) {
            Log::error('TelegramService: Exception downloading file', [
                'file_id' => $fileId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    // ─────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────

    /**
     * Extract the bot token from a channel's configuration.
     */
    protected function getToken(Channel $channel): ?string
    {
        $config = $channel->configuration ?? [];
        return $config['bot_token'] ?? null;
    }
}
