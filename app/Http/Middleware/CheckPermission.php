<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission, ?string $redirectPath = null): Response
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        /** @var \App\Models\User $user */
        $user = Auth::user();

        $permissions = array_values(array_filter(array_map('trim', explode('|', $permission))));
        
        if (empty($permissions)) {
            return $next($request);
        }

        $hasPermission = false;
        if (count($permissions) > 1) {
            $hasPermission = $user->hasAnyPermission($permissions);
        } else {
            $hasPermission = $user->hasPermissionTo($permissions[0]);
        }

        if (!$hasPermission) {
            if ($redirectPath) {
                return redirect(trim($redirectPath));
            }
            abort(403, 'Unauthorized action.');
        }

        return $next($request);
    }
}
