<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureBarAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Super admin can access everything
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Non-super admin users must have a bar
        if (!$user->bar_id) {
            return redirect()->route('dashboard')
                ->with('error', 'You are not assigned to any bar.');
        }

        // Check if user's bar matches request parameter
        $barParam = $request->route('bar') ?? $request->route('bar_id');
        $barId = is_object($barParam) ? ($barParam->id ?? null) : $barParam;

        if ($barId && (int) $barId !== (int) $user->bar_id) {
            return redirect()->route('dashboard')
                ->with('error', 'Unauthorized access to this bar.');
        }

        return $next($request);
    }
}
