<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\SessionMonitorService;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware to detect session expiry and broadcast events
 * Uses DRY principle by delegating to SessionMonitorService
 */
class DetectSessionExpiry
{
    /**
     * Handle an incoming request.
     * Detects when a session expires and broadcasts the event to the user
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if the request is for an AJAX/JSON request
        if ($request->expectsJson() || $request->ajax()) {
            // For AJAX requests, check if user was previously authenticated
            $previousUserId = session()->get('_previous_user_id');

            if ($previousUserId && !Auth::check()) {
                // Session expired - use service to broadcast the event
                SessionMonitorService::broadcastExpiry($previousUserId, session()->getId());

                // Clean up the previous user ID
                session()->forget('_previous_user_id');

                // Return 401 Unauthorized response
                return response()->json([
                    'message' => 'Your session has expired. Please log in again.',
                    'session_expired' => true
                ], 401);
            }
        }

        // Store the current user ID for future session expiry detection
        if (Auth::check()) {
            session()->put('_previous_user_id', Auth::id());
        }

        return $next($request);
    }
}

