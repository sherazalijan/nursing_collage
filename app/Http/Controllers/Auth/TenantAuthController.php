<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class TenantAuthController extends Controller
{
    public function show(Request $request)
    {
        return view('auth.tenant-login', [
            'college' => $request->attributes->get('tenant'),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'identifier' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string'],
        ]);

        $college = $request->attributes->get('tenant');
        $identifier = mb_strtolower(trim($request->input('identifier')));

        $key = 'tenant-login:' . hash(
            'sha256',
            $college->tenant_uuid . '|' . $identifier . '|' . $request->ip()
        );

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors([
                'identifier' => 'Too many attempts. Please try again later.',
            ])->withInput($request->only('identifier'));
        }

        RateLimiter::hit($key, 60);

        $user = TenantUser::where(function ($query) use ($identifier) {
            $query->where('username', $identifier)
                ->orWhere('email', $identifier)
                ->orWhereHas('student.identifiers', function ($identifiers) use ($identifier) {
                    $identifiers->where('normalized_value', $identifier)
                        ->whereNotNull('verified_at');
                });
        })->first();

        $authenticated = $user
            && $user->status === 'active'
            && Auth::guard('tenant')->attempt([
                'username' => $user->username,
                'password' => $request->input('password'),
                'status' => 'active',
            ]);

        if (!$authenticated) {
            return back()->withErrors([
                'identifier' => 'Invalid credentials or account not activated.',
            ])->withInput($request->only('identifier'));
        }

        RateLimiter::clear($key);

        $request->session()->put('tenant_uuid', $college->tenant_uuid);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->route(
            $user->must_change_password
                ? 'tenant.password.change'
                : 'tenant.dashboard'
        );
    }

    public function destroy(Request $request)
    {
        Auth::guard('tenant')->logout();

        $request->session()->forget('tenant_uuid');
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('tenant.login');
    }
}
