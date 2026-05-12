<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Channel;
use Symfony\Component\HttpFoundation\Response;

class ChannelAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Super admins have access to all channels
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Get channel ID from route parameter or request
        $channelId = $request->route('channel') ?? $request->route('channel_id') ?? $request->input('channel_id');

        if ($channelId) {
            // If channel ID is a model instance, get the ID
            if ($channelId instanceof Channel) {
                $channelId = $channelId->id;
            }

            // Check if user has access to this channel
            if (!$user->hasChannelAccess($channelId)) {
                abort(403, 'You do not have access to this channel.');
            }
        }

        return $next($request);
    }
}
