<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureTenantRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = Auth::guard('tenant')->user();

        if (!$user) {
            abort(401);
        }

        // Accept both comma-separated and individually supplied roles.
        $allowed = collect($roles)
            ->flatMap(fn ($role) => explode(',', $role))
            ->map(fn ($role) => trim($role))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (!$allowed || !$user->roles()->whereIn('slug', $allowed)->exists()) {
            abort(403, 'You do not have permission to access this section.');
        }

        return $next($request);
    }
}
