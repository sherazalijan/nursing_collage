<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('platform');

        if (!$guard->check()) {
            return redirect()->route('platform.login');
        }

        $admin = $guard->user();
        $routeName = $request->route()?->getName();

        $setupRoutes = [
            'platform.mfa.setup',
            'platform.mfa.setup.verify',
        ];

        $challengeRoutes = [
            'platform.mfa.challenge',
            'platform.mfa.challenge.verify',
        ];

        if (!$admin->mfa_enabled) {
            if (in_array($routeName, $setupRoutes, true)) {
                return $next($request);
            }

            return redirect()->route('platform.mfa.setup');
        }

        $verified = (int) $request->session()->get('platform_mfa_admin_id')
                === (int) $admin->getAuthIdentifier()
            && $request->session()->has('platform_mfa_verified_at');

        if (!$verified) {
            if (in_array($routeName, $challengeRoutes, true)) {
                return $next($request);
            }

            return redirect()->route('platform.mfa.challenge');
        }

        return $next($request);
    }
}
