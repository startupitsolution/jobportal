<?php

namespace App\Http\Middleware;

use App\Models\FeatureFlag;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckFeatureFlag
{
    /**
     * Usage: feature:messaging | feature:resume_builder
     */
    public function handle(Request $request, Closure $next, string $flag): Response
    {
        if (!FeatureFlag::enabled($flag)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This feature is currently disabled.',
                    'error_code' => 'FEATURE_DISABLED',
                    'feature' => $flag,
                ], 403);
            }
            abort(403, 'This feature is currently disabled by the administrator.');
        }

        return $next($request);
    }
}
