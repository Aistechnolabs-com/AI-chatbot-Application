<?php

namespace App\Services;

use App\Models\Channel;
use App\Models\PeriskopeAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PeriskopeService
{
    /**
     * Get the Periskope account for a given channel.
     */
    public function getAccountForChannel(Channel $channel): ?array
    {
        // 1. Check if the channel has a linked PeriskopeAccount
        if ($channel->periskope_account_id) {
            $account = $channel->periskopeAccount;
            if ($account && $account->is_active) {
                return [
                    'id' => $account->id,
                    'api_key' => $account->api_key,
                    'phone' => $account->phone_number,
                    'send_url' => $account->send_url ?: 'https://api.periskope.app/v1/messages/send',
                ];
            }
        }

        // 2. Fallback to channel configuration (legacy)
        $config = $channel->configuration ?? [];
        $periskopeConfig = $config['periskope'] ?? [];

        $apiToken = $periskopeConfig['api_token'] 
            ?? $config['periskope_api_token'] 
            ?? config('services.periskope.api_token');

        $phone = $periskopeConfig['phone']
            ?? $config['periskope_phone_number']
            ?? $config['periskope_number']
            ?? $config['periskope_identifier']
            ?? $config['periskope_account_id']
            ?? null;

        $sendUrl = $config['periskope_send_url']
            ?? $periskopeConfig['send_url']
            ?? config('services.periskope.send_url')
            ?? 'https://api.periskope.app/v1/messages/send';

        if ($apiToken) {
            return [
                'api_key' => $apiToken,
                'phone' => $phone,
                'send_url' => $sendUrl,
            ];
        }

        return null;
    }

    /**
     * Get a pre-configured HTTP client for the given channel.
     */
    public function httpClient(Channel $channel)
    {
        $account = $this->getAccountForChannel($channel);

        if (!$account) {
            Log::error('PeriskopeService: No account found for channel', ['channel_id' => $channel->id]);
            return null;
        }

        $headers = [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $account['api_key'],
        ];

        if ($account['phone']) {
            $headers['x-phone'] = str_replace(['@c.us', '@s.whatsapp.net'], '', $account['phone']);
        }

        return Http::withHeaders($headers);
    }

    /**
     * Get the API base URL for the given channel.
     */
    public function getBaseUrl(Channel $channel): string
    {
        $account = $this->getAccountForChannel($channel);
        $sendUrl = $account['send_url'] ?? 'https://api.periskope.app/v1/messages/send';

        $parsed = parse_url($sendUrl);
        if ($parsed && isset($parsed['scheme']) && isset($parsed['host'])) {
            $baseUrl = $parsed['scheme'] . '://' . $parsed['host'];
            if (isset($parsed['port'])) {
                $baseUrl .= ':' . $parsed['port'];
            }
            return $baseUrl;
        }

        return 'https://api.periskope.app';
    }
}
