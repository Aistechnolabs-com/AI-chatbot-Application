<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Google\Client as GoogleClient;
use Google\Service\Calendar;

class GoogleMeetController extends Controller
{
    /**
     * Redirect user to Google OAuth consent screen
     */
    public function redirectToGoogle()
    {
        try {
            $client = $this->getGoogleClient();
            $authUrl = $client->createAuthUrl();
            
            return redirect($authUrl);
        } catch (\Exception $e) {
            Log::error('Error redirecting to Google OAuth: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Failed to connect to Google. Please try again.');
        }
    }

    /**
     * Handle Google OAuth callback
     */
    public function handleGoogleCallback(Request $request)
    {
        try {
            if (!$request->has('code')) {
                return redirect()->route('crm.meetings.create')
                    ->with('error', 'Google authorization was cancelled.');
            }

            $client = $this->getGoogleClient();
            $token = $client->fetchAccessTokenWithAuthCode($request->code);

            if (isset($token['error'])) {
                Log::error('Google OAuth error: ' . json_encode($token));
                return redirect()->route('crm.meetings.create')
                    ->with('error', 'Failed to authenticate with Google: ' . ($token['error_description'] ?? 'Unknown error'));
            }

            // Store tokens in user record
            $user = Auth::user();
            $user->google_access_token = json_encode($token);
            $user->google_refresh_token = $token['refresh_token'] ?? $user->google_refresh_token;
            $user->google_token_expires_at = isset($token['expires_in']) 
                ? now()->addSeconds($token['expires_in']) 
                : null;
            $user->save();

            return redirect()->route('crm.meetings.create')
                ->with('success', 'Successfully connected to Google! You can now generate Meet links.');
        } catch (\Exception $e) {
            Log::error('Error handling Google callback: ' . $e->getMessage());
            return redirect()->route('crm.meetings.create')
                ->with('error', 'Failed to complete Google authorization.');
        }
    }

    /**
     * Generate Google Meet link
     */
    public function generateMeetLink(Request $request)
    {
        try {
            $user = Auth::user();

            // Check if user has Google tokens
            if (!$user->google_access_token) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please connect your Google account first.',
                    'needs_auth' => true
                ], 401);
            }

            $client = $this->getGoogleClient();
            $token = json_decode($user->google_access_token, true);
            $client->setAccessToken($token);

            // Check if token is expired and refresh if needed
            if ($client->isAccessTokenExpired()) {
                Log::info('Google access token expired, attempting refresh', ['user_id' => $user->id]);
                
                if (!$user->google_refresh_token) {
                    Log::warning('No refresh token available', ['user_id' => $user->id]);
                    return response()->json([
                        'success' => false,
                        'message' => 'Your Google authorization has expired. Please reconnect your account.',
                        'needs_auth' => true
                    ], 401);
                }

                try {
                    $newToken = $client->fetchAccessTokenWithRefreshToken($user->google_refresh_token);
                    
                    if (isset($newToken['error'])) {
                        Log::error('Token refresh failed', [
                            'user_id' => $user->id,
                            'error' => $newToken['error'],
                            'error_description' => $newToken['error_description'] ?? 'No description'
                        ]);
                        
                        return response()->json([
                            'success' => false,
                            'message' => 'Your Google authorization has expired. Please reconnect your account.',
                            'needs_auth' => true
                        ], 401);
                    }

                    // Update tokens - preserve refresh token if not in new response
                    $user->google_access_token = json_encode($newToken);
                    if (isset($newToken['refresh_token'])) {
                        $user->google_refresh_token = $newToken['refresh_token'];
                    }
                    $user->google_token_expires_at = isset($newToken['expires_in']) 
                        ? now()->addSeconds($newToken['expires_in']) 
                        : now()->addHour();
                    $user->save();
                    
                    $client->setAccessToken($newToken);
                    
                    Log::info('Google access token refreshed successfully', [
                        'user_id' => $user->id,
                        'new_expires_at' => $user->google_token_expires_at
                    ]);
                } catch (\Exception $e) {
                    Log::error('Exception during token refresh', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage()
                    ]);
                    
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to refresh Google authorization. Please reconnect your account.',
                        'needs_auth' => true
                    ], 401);
                }
            }
            $service = new Calendar($client);

            // Validate request data
            $request->validate([
                'title' => 'required|string|max:255',
                'start_datetime' => 'required|date',
                'end_datetime' => 'required|date|after:start_datetime',
                'description' => 'nullable|string',
                'attendees' => 'nullable|array',
                'attendees.*' => 'email'
            ]);

            // Get the configured timezone (IST)
            $timezone = 'Asia/Kolkata';
            
            // Create DateTime objects with proper timezone
            $startDateTime = new \DateTime($request->start_datetime, new \DateTimeZone($timezone));
            $endDateTime = new \DateTime($request->end_datetime, new \DateTimeZone($timezone));
            
            // Create Google Calendar event with Meet link
            $event = new Calendar\Event([
                'summary' => $request->title,
                'description' => $request->description ?? 'Meeting scheduled via CRM',
                'start' => [
                    'dateTime' => $startDateTime->format(\DateTime::RFC3339),
                    'timeZone' => $timezone,
                ],
                'end' => [
                    'dateTime' => $endDateTime->format(\DateTime::RFC3339),
                    'timeZone' => $timezone,
                ],
                'conferenceData' => [
                    'createRequest' => [
                        'requestId' => uniqid(),
                        'conferenceSolutionKey' => [
                            'type' => 'hangoutsMeet'
                        ],
                    ],
                ],
            ]);

            // Add attendees if provided
            if ($request->has('attendees') && !empty($request->attendees)) {
                $attendees = [];
                foreach ($request->attendees as $email) {
                    $attendees[] = ['email' => $email];
                }
                $event->setAttendees($attendees);
            }

            // Create the event
            $createdEvent = $service->events->insert('primary', $event, [
                'conferenceDataVersion' => 1,
                'sendUpdates' => 'all' // Send email invitations to attendees
            ]);

            // Get the Meet link
            $meetLink = $createdEvent->getHangoutLink();

            if (!$meetLink) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to generate Google Meet link. Please try again.'
                ], 500);
            }

            // Get the calendar event link
            $eventLink = $createdEvent->getHtmlLink();
            
            Log::info('Google Meet link generated', [
                'user_id' => $user->id,
                'event_id' => $createdEvent->getId(),
                'meet_link' => $meetLink,
                'event_link' => $eventLink,
                'event_status' => $createdEvent->getStatus(),
                'calendar' => 'primary',
                'timezone' => $timezone,
                'start_time_ist' => $startDateTime->format('Y-m-d H:i:s T'),
                'end_time_ist' => $endDateTime->format('Y-m-d H:i:s T')
            ]);

            return response()->json([
                'success' => true,
                'meet_link' => $meetLink,
                'event_id' => $createdEvent->getId(),
                'event_link' => $eventLink,
                'calendar_link' => 'https://calendar.google.com/calendar/u/0/r',
                'message' => 'Google Meet link generated successfully! Event added to your Google Calendar.'
            ]);

        } catch (\Google\Service\Exception $e) {
            Log::error('Google API error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Google API error: ' . $e->getMessage()
            ], 500);
        } catch (\Exception $e) {
            Log::error('Error generating Meet link: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate Meet link. Please try again.'
            ], 500);
        }
    }

    /**
     * Disconnect Google account
     */
    public function disconnectGoogle()
    {
        try {
            $user = Auth::user();
            $user->google_access_token = null;
            $user->google_refresh_token = null;
            $user->google_token_expires_at = null;
            $user->save();

            return response()->json([
                'success' => true,
                'message' => 'Google account disconnected successfully.'
            ]);
        } catch (\Exception $e) {
            Log::error('Error disconnecting Google: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to disconnect Google account.'
            ], 500);
        }
    }

    /**
     * Check Google connection status
     */
    public function checkConnection()
    {
        try {
            $user = Auth::user();
            $isConnected = !empty($user->google_access_token);
            
            if (!$isConnected) {
                return response()->json([
                    'success' => true,
                    'connected' => false,
                    'expired' => false,
                    'expires_at' => null
                ]);
            }

            // Check if we can refresh the token
            $client = $this->getGoogleClient();
            $token = json_decode($user->google_access_token, true);
            $client->setAccessToken($token);

            $isExpired = $client->isAccessTokenExpired();
            $canRefresh = !empty($user->google_refresh_token);

            // If expired but we have refresh token, try to refresh it now
            if ($isExpired && $canRefresh) {
                try {
                    $newToken = $client->fetchAccessTokenWithRefreshToken($user->google_refresh_token);
                    
                    if (!isset($newToken['error'])) {
                        // Successfully refreshed
                        $user->google_access_token = json_encode($newToken);
                        if (isset($newToken['refresh_token'])) {
                            $user->google_refresh_token = $newToken['refresh_token'];
                        }
                        $user->google_token_expires_at = isset($newToken['expires_in']) 
                            ? now()->addSeconds($newToken['expires_in']) 
                            : now()->addHour();
                        $user->save();
                        
                        $isExpired = false; // Token is now fresh
                        
                        Log::info('Token auto-refreshed during connection check', ['user_id' => $user->id]);
                    }
                } catch (\Exception $e) {
                    Log::warning('Failed to auto-refresh token during connection check', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'connected' => $isConnected,
                'expired' => $isExpired,
                'can_refresh' => $canRefresh,
                'expires_at' => $user->google_token_expires_at?->toISOString()
            ]);
        } catch (\Exception $e) {
            Log::error('Error checking Google connection: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'connected' => false,
                'expired' => true,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verify calendar event was created (diagnostic endpoint)
     */
    public function verifyEvent(Request $request)
    {
        try {
            $user = Auth::user();
            
            if (!$user->google_access_token) {
                return response()->json([
                    'success' => false,
                    'message' => 'Not connected to Google'
                ], 401);
            }

            $client = $this->getGoogleClient();
            $token = json_decode($user->google_access_token, true);
            $client->setAccessToken($token);

            // Refresh token if expired
            if ($client->isAccessTokenExpired() && $user->google_refresh_token) {
                $newToken = $client->fetchAccessTokenWithRefreshToken($user->google_refresh_token);
                if (!isset($newToken['error'])) {
                    $user->google_access_token = json_encode($newToken);
                    if (isset($newToken['refresh_token'])) {
                        $user->google_refresh_token = $newToken['refresh_token'];
                    }
                    $user->google_token_expires_at = isset($newToken['expires_in']) 
                        ? now()->addSeconds($newToken['expires_in']) 
                        : now()->addHour();
                    $user->save();
                    $client->setAccessToken($newToken);
                }
            }

            $service = new Calendar($client);

            // Get upcoming events from primary calendar
            $now = new \DateTime();
            $timeMin = $now->format(\DateTime::RFC3339);
            
            $events = $service->events->listEvents('primary', [
                'maxResults' => 10,
                'orderBy' => 'startTime',
                'singleEvents' => true,
                'timeMin' => $timeMin,
            ]);

            $eventList = [];
            foreach ($events->getItems() as $event) {
                $eventList[] = [
                    'id' => $event->getId(),
                    'summary' => $event->getSummary(),
                    'start' => $event->getStart()->getDateTime() ?? $event->getStart()->getDate(),
                    'hangout_link' => $event->getHangoutLink(),
                    'html_link' => $event->getHtmlLink(),
                    'status' => $event->getStatus()
                ];
            }

            return response()->json([
                'success' => true,
                'calendar_email' => $user->email,
                'events_count' => count($eventList),
                'upcoming_events' => $eventList
            ]);

        } catch (\Exception $e) {
            Log::error('Error verifying calendar events: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get configured Google Client
     */
    private function getGoogleClient()
    {
        $client = new GoogleClient();
        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));
        $client->setRedirectUri(config('services.google.redirect'));
        $client->addScope(Calendar::CALENDAR_EVENTS);
        $client->setAccessType('offline');
        $client->setPrompt('consent'); // Force to get refresh token
        
        return $client;
    }
}

