<?php

namespace App\Services;

use App\Events\SessionExpired;
use Illuminate\Support\Facades\Log;

/**
 * Service for monitoring and broadcasting session expiry events
 * This provides a DRY approach to handle session expiry across the application
 */
class SessionMonitorService
{
    /**
     * Broadcast session expiry event for a user
     * This should be called when session expiry is detected
     *
     * @param int $userId
     * @param string|null $sessionId
     * @return void
     */
    public static function broadcastExpiry(int $userId, ?string $sessionId = null): void
    {
        try {
            Log::info('Broadcasting session expiry', [
                'user_id' => $userId,
                'session_id' => $sessionId
            ]);

            event(new SessionExpired($userId, $sessionId));

        } catch (\Exception $e) {
            Log::error('Failed to broadcast session expiry', [
                'user_id' => $userId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Get the session lifetime in minutes from config
     *
     * @return int
     */
    public static function getSessionLifetime(): int
    {
        return (int) config('session.lifetime', 120);
    }

    /**
     * Get the session lifetime in milliseconds for JavaScript
     *
     * @return int
     */
    public static function getSessionLifetimeMs(): int
    {
        return self::getSessionLifetime() * 60 * 1000;
    }

    /**
     * Calculate when to show warning before session expires (in milliseconds)
     * Default: 2 minutes before expiry
     *
     * @param int $warningMinutes Minutes before expiry to show warning
     * @return int
     */
    public static function getWarningTimeMs(int $warningMinutes = 2): int
    {
        $lifetime = self::getSessionLifetime();
        $warningTime = max(1, $lifetime - $warningMinutes);
        return $warningTime * 60 * 1000;
    }
}

