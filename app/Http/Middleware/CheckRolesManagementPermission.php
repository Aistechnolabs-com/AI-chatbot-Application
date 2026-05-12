<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRolesManagementPermission
{
    /**
     * Handle an incoming request.
     * 
     * Checks if the user has any of the roles/permissions management permissions:
     * - view roles
     * - create roles
     * - edit roles
     * - delete roles
     * - assign roles
     * 
     * Any of these permissions grants access to the roles management feature.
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

        // Check if user has any roles management permission
        $rolesPermissions = [
            'view roles', 
            'create roles', 
            'edit roles', 
            'delete roles', 
            'assign roles'
        ];
        
        foreach ($rolesPermissions as $permission) {
            if ($user->can($permission)) {
                return $next($request);
            }
        }

        abort(403, 'You do not have permission to access roles management. Required: any role permission (view roles, create roles, edit roles, delete roles, or assign roles).');
    }
}
