<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckChatPermission
{
    /**
     * Handle an incoming request.
     * 
     * Checks if the user has any of the chat permissions:
     * - chat view all
     * - chat view unassigned
     * - chat discuss
     * - chat assignment
     * 
     * Any of these permissions grants access to the conversations feature.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        
        if (!$user) {
            abort(403, 'Unauthorized access.');
        }

        // Super admin bypasses permission check
        if ($user->hasRole('super_admin')) {
            return $next($request);
        }

        // Check if user has any chat permission
        $chatPermissions = ['chat view all', 'chat view unassigned', 'chat discuss', 'chat assignment', 'chat transfer ownership'];
        
        foreach ($chatPermissions as $permission) {
            if ($user->can($permission)) {
                return $next($request);
            }
        }

        abort(403, 'You do not have permission to access conversations. Required: any chat permission (chat view all, chat view unassigned, chat discuss, chat assignment, or chat transfer ownership).');
    }
}
