<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (!auth()->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated'], 401);
            }
            return redirect()->guest(route('login'));
        }

        if (empty($roles)) {
            return $next($request);
        }

        $userRole = auth()->user()->role;
        if (!in_array($userRole, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Forbidden',
                    'your_role' => $userRole,
                    'required_roles' => $roles,
                ], 403);
            }
            abort(403, 'Unauthorized');
        }

        return $next($request);
    }
}
