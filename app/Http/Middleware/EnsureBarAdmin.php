<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureBarAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();

        if (!$user || !in_array($user->role, ['bar_admin', 'super_admin'])) {
            return redirect()->route('dashboard')
                ->with('error', 'This action requires bar administrator privileges.');
        }

        return $next($request);
    }
}
