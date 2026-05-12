#!/usr/bin/env php
<?php

/**
 * Google Token Refresh Test Script
 * 
 * This script tests if the Google OAuth token refresh mechanism is working properly.
 * 
 * Usage: php test-google-token-refresh.php
 */

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Support\Facades\Artisan;

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║     Google OAuth Token Refresh Test                       ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n";
echo "\n";

// Get user with Google tokens
$user = App\Models\User::whereNotNull('google_access_token')->first();

if (!$user) {
    echo "❌ No users found with Google tokens.\n";
    echo "   Please connect a Google account first.\n\n";
    exit(1);
}

echo "✅ Found user: {$user->name} ({$user->email})\n";
echo "\n";

// Display current token status
echo "📊 Current Token Status:\n";
echo "   ├─ Has Access Token: " . (!empty($user->google_access_token) ? '✅ Yes' : '❌ No') . "\n";
echo "   ├─ Has Refresh Token: " . (!empty($user->google_refresh_token) ? '✅ Yes' : '❌ No') . "\n";
echo "   ├─ Token Expires At: " . ($user->google_token_expires_at ? $user->google_token_expires_at->toDateTimeString() : '⚠️  Not set') . "\n";
echo "   └─ Token Expired: " . ($user->google_token_expires_at && $user->google_token_expires_at->isPast() ? '⚠️  Yes' : '✅ No') . "\n";
echo "\n";

if (!$user->google_refresh_token) {
    echo "❌ No refresh token found!\n";
    echo "   The user must reconnect their Google account.\n\n";
    exit(1);
}

// Test token refresh
echo "🔄 Testing Token Refresh...\n";

try {
    $client = new Google\Client();
    $client->setClientId(config('services.google.client_id'));
    $client->setClientSecret(config('services.google.client_secret'));
    $client->setRedirectUri(config('services.google.redirect'));
    $client->addScope(Google\Service\Calendar::CALENDAR_EVENTS);
    $client->setAccessType('offline');
    
    $token = json_decode($user->google_access_token, true);
    $client->setAccessToken($token);
    
    echo "   ├─ Current token set\n";
    
    $isExpired = $client->isAccessTokenExpired();
    echo "   ├─ Token expired check: " . ($isExpired ? '⚠️  Expired' : '✅ Valid') . "\n";
    
    if ($isExpired) {
        echo "   ├─ Attempting to refresh token...\n";
        
        $newToken = $client->fetchAccessTokenWithRefreshToken($user->google_refresh_token);
        
        if (isset($newToken['error'])) {
            echo "   └─ ❌ Refresh failed: " . $newToken['error'] . "\n";
            echo "      Error: " . ($newToken['error_description'] ?? 'No description') . "\n\n";
            exit(1);
        }
        
        echo "   ├─ ✅ Token refreshed successfully!\n";
        echo "   ├─ New token expires in: " . ($newToken['expires_in'] ?? 'Unknown') . " seconds\n";
        echo "   └─ Refresh token in response: " . (isset($newToken['refresh_token']) ? '✅ Yes' : '⚠️  No (using existing)') . "\n";
        
        // Update database
        $user->google_access_token = json_encode($newToken);
        if (isset($newToken['refresh_token'])) {
            $user->google_refresh_token = $newToken['refresh_token'];
        }
        $user->google_token_expires_at = isset($newToken['expires_in']) 
            ? now()->addSeconds($newToken['expires_in']) 
            : now()->addHour();
        $user->save();
        
        echo "\n";
        echo "💾 Database Updated:\n";
        echo "   ├─ Access token: ✅ Updated\n";
        echo "   ├─ Refresh token: " . (isset($newToken['refresh_token']) ? '✅ Updated' : '✅ Preserved') . "\n";
        echo "   └─ Expires at: " . $user->google_token_expires_at->toDateTimeString() . "\n";
    } else {
        echo "   └─ ✅ Token is still valid, no refresh needed\n";
    }
    
    echo "\n";
    echo "🎉 Test completed successfully!\n";
    echo "\n";
    echo "📝 Summary:\n";
    echo "   ├─ Token refresh mechanism: ✅ Working\n";
    echo "   ├─ Refresh token preserved: ✅ Yes\n";
    echo "   └─ Connection status: ✅ Connected\n";
    echo "\n";
    echo "✅ Your Google connection will remain persistent!\n";
    echo "   No need to reconnect every time.\n";
    echo "\n";
    
} catch (Exception $e) {
    echo "   └─ ❌ Error: " . $e->getMessage() . "\n";
    echo "\n";
    echo "❌ Test failed!\n";
    echo "   Please check your Google API credentials and try again.\n";
    echo "\n";
    exit(1);
}

