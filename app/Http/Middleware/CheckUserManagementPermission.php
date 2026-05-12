<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckUserManagementPermission
{
    /**
     * Handle an incoming request.
     * 
     * Checks if the user has any of the user management permissions:
     * - view users
     * - create users
     * - edit users
     * - delete users
     * 
     * Any of these permissions grants access to the user management feature.
     * Individual actions are further protected by the controller.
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

        // Admin role also gets access (for backwards compatibility)
        if ($user->hasRole('admin')) {
            return $next($request);
        }

        // Check if user has any user management permission
        $userPermissions = ['view users', 'create users', 'edit users', 'delete users'];
        
        foreach ($userPermissions as $permission) {
            if ($user->can($permission)) {
                return $next($request);
            }
        }

        abort(403, 'You do not have permission to access user management. Required: any user permission (view users, create users, edit users, or delete users).');
    }
}
