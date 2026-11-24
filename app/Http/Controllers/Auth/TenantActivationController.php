<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\TenantUser;
use App\Models\UserActivationToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class TenantActivationController extends Controller
{
    public function show(Request $request, string $token)
    {
        $activation = $this->findValidToken($token);

        abort_unless($activation, 410, 'This activation link is invalid or expired.');

        return view('auth.activate-account', [
            'token' => $token,
            'college' => $request->attributes->get('tenant'),
        ]);
    }

    public function activate(Request $request, string $token)
    {
        $request->validate([
            'password' => [
                'required',
                'confirmed',
                Password::min(12)->mixedCase()->numbers(),
            ],
        ]);

        $user = DB::connection('tenant')->transaction(function () use ($token, $request) {
            $activation = UserActivationToken::where(
                'token_hash',
                hash('sha256', $token)
            )->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (!$activation) {
                return null;
            }

            $user = TenantUser::find($activation->user_id);

            if (!$user || $user->status !== 'pending_activation') {
                return null;
            }

            $user->password = $request->input('password');
            $user->status = 'active';
            $user->must_change_password = false;
            $user->activated_at = now();
            $user->save();

            $activation->used_at = now();
            $activation->save();

            return $user;
        });

        abort_unless($user, 410, 'This activation link is invalid or already used.');

        Auth::guard('tenant')->login($user);

        $request->session()->put(
            'tenant_uuid',
            $request->attributes->get('tenant')->tenant_uuid
        );

        $request->session()->regenerate();

        return redirect()->route('tenant.dashboard');
    }

    private function findValidToken(string $token): ?UserActivationToken
    {
        if (!preg_match('/^[A-Za-z0-9]{64}$/', $token)) {
            return null;
        }

        return UserActivationToken::where(
            'token_hash',
            hash('sha256', $token)
        )->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();
    }
}
