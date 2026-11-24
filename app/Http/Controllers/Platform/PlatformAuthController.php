<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PlatformAuthController extends Controller
{
    public function show()
    {
        if (Auth::guard('platform')->check()) {
            return redirect()->route('platform.dashboard');
        }

        return view('platform.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::guard('platform')->attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'Invalid platform administrator credentials.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        $admin = Auth::guard('platform')->user();

        \DB::connection('central')->table('platform_audit_logs')->insert([
            'actor_type' => 'super_admin',
            'actor_id' => $admin->id,
            'action' => 'platform.login',
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('platform.dashboard');
    }

    public function logout(Request $request)
    {
        $admin = Auth::guard('platform')->user();

        if ($admin) {
            \DB::connection('central')->table('platform_audit_logs')->insert([
                'actor_type' => 'super_admin',
                'actor_id' => $admin->id,
                'action' => 'platform.logout',
                'ip_address' => $request->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Auth::guard('platform')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('platform.login');
    }
}
