<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Closure;
use Symfony\Component\HttpFoundation\Response;

class IdleSessionLogout
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $timeoutMinutes = (int) config('session.idle_timeout', 15); // 10, 20, or 30
            $timeoutSeconds = $timeoutMinutes * 60;
            $now = now()->timestamp;
            $lastActive = $request->session()->get('_last_active');

            if ($lastActive !== null && ($now - (int) $lastActive) >= $timeoutSeconds) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Session expired due to inactivity.'], 401);
                }

                return redirect()
                    ->route('login')
                    ->with('status', "You were logged out after {$timeoutMinutes} minutes of inactivity.");
            }

            $request->session()->put('_last_active', $now);
        }

        return $next($request);
    }
}