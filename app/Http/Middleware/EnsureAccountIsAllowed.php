<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs a user out when the super admin forced a logout after this session began,
 * or when a staff/admin account lost its confirmed email or assigned role.
 */
class EnsureAccountIsAllowed
{
    public const SESSION_KEY = 'auth_started_at';

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        if (! $user) {
            return $next($request);
        }

        $startedAt = (int) $request->session()->get(self::SESSION_KEY, 0);
        $forcedOut = $user->force_logout_at !== null && $startedAt < $user->force_logout_at->timestamp;
        $blocked = $user->staffLoginBlockReason() !== null;

        if (! $forcedOut && ! $blocked) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = $forcedOut
            ? 'You have been signed out. Please sign in again.'
            : 'Your account does not have access right now. Please contact the administrator.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 401);
        }

        return redirect()->route('login')->with('status', $message);
    }
}
