<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();

        if (!$user || !$user->isSuperAdmin()) {
            return redirect()->route('dashboard')
                ->with('error', 'This action is only available to super administrators.');
        }

        return $next($request);
    }
}
