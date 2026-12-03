<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Blocks venues whose trial has ended or whose subscription lapsed. */
class EnsureTenantActive
{
    public function handle(Request $request, Closure $next)
    {
        $tenant = $request->user()?->tenant;

        if ($tenant && ! $tenant->isActive()) {
            return redirect()->route('billing')->with('status', 'Your trial has ended. Choose a plan to continue.');
        }

        return $next($request);
    }
}
