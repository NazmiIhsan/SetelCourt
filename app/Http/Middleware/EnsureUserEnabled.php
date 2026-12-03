<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Signs out users an admin has disabled, even if their session is still alive. */
class EnsureUserEnabled
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->disabled_at) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'This account has been disabled. Contact support.']);
        }

        return $next($request);
    }
}
