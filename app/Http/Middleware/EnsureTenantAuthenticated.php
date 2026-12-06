<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureTenantAuthenticated
{
    public function handle(Request $request, Closure $next)
    {
        $guard = Auth::guard('tenant');

        if (!$guard->check()) {
            return redirect()->route('tenant.login');
        }

        $tenant = $request->attributes->get('tenant');
        $sessionTenant = $request->session()->get('tenant_uuid');
        $user = $guard->user();

        if (
            !$tenant ||
            !is_string($sessionTenant) ||
            !hash_equals($tenant->tenant_uuid, $sessionTenant) ||
            $user->status !== 'active'
        ) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('tenant.login');
        }

        if (
            $user->must_change_password &&
            !$request->is('account/change-password') &&
            !$request->is('logout')
        ) {
            return redirect()->route('tenant.password.change');
        }

        return $next($request);
    }
}
