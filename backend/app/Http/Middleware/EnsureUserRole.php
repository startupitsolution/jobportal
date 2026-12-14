<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Enforce user_type or named role.
     * Usage: role:admin | role:employer | role:candidate
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401)
                : redirect()->route('login')->with('error', 'Please login to continue.');
        }

        if ($user->status !== 'active') {
            abort(403, 'Your account is ' . $user->status . '. Please contact support.');
        }

        $allowed = $user->hasRole($roles)
            || in_array($user->user_type, $roles)
            || ($user->isAdmin() && in_array('admin', $roles));

        if (!$allowed) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Forbidden: insufficient role.'], 403);
            }
            abort(403, 'You do not have access to this section.');
        }

        return $next($request);
    }
}
