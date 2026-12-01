<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  string  $roles  Comma-separated role slugs, e.g. "admin,super_admin"
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // Eager-load roles if not already loaded
        if (!$user->relationLoaded('roles')) {
            $user->load('roles');
        }

        // Eager-load bidangs if not already loaded (for getBidangIds() calls)
        if (!$user->relationLoaded('bidangs')) {
            $user->load('bidangs');
        }

        // Check if user has any of the required roles
        if (!$user->hasAnyRole($roles)) {
            $userRoles = $user->roles->pluck('name')->toArray();
            
            // Log for debugging
            \Log::error('Role check failed', [
                'user_id' => $user->id,
                'user_roles' => $userRoles,
                'required_roles' => $roles,
                'path' => $request->path(),
                'method' => $request->method(),
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Forbidden. You do not have required role(s): ' . implode(', ', $roles),
                'your_roles' => $userRoles,
                'required_roles' => $roles,
            ], 403);
        }

        return $next($request);
    }
}
