<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\SuperAdmin;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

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

        $credentials['email'] = mb_strtolower(trim($credentials['email']));

        if (!Auth::guard('platform')->attempt(
            $credentials,
            $request->boolean('remember')
        )) {
            return back()->withErrors([
                'email' => 'Invalid platform administrator credentials.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        $request->session()->forget([
            'platform_mfa_admin_id',
            'platform_mfa_verified_at',
            'platform_mfa_pending_secret',
        ]);

        $admin = Auth::guard('platform')->user();

        $this->audit($request, $admin, 'platform.password_authenticated');

        return redirect()->route(
            $admin->mfa_enabled
                ? 'platform.mfa.challenge'
                : 'platform.mfa.setup'
        );
    }

    public function showMfaSetup(Request $request)
    {
        /** @var SuperAdmin $admin */
        $admin = Auth::guard('platform')->user();

        if ($admin->mfa_enabled) {
            return redirect()->route('platform.mfa.challenge');
        }

        $secret = $request->session()->get('platform_mfa_pending_secret');

        if (!$secret) {
            $secret = Totp::generateSecret();
            $request->session()->put('platform_mfa_pending_secret', $secret);
        }

        return view('platform.mfa-setup', [
            'admin' => $admin,
            'secret' => $secret,
            'otpauthUri' => Totp::provisioningUri($admin->email, $secret),
        ]);
    }

    public function verifyMfaSetup(Request $request)
    {
        /** @var SuperAdmin $admin */
        $admin = Auth::guard('platform')->user();

        if ($admin->mfa_enabled) {
            return redirect()->route('platform.mfa.challenge');
        }

        $request->validate([
            'code' => ['required', 'regex:/^[0-9]{6}$/'],
        ]);

        $secret = (string) $request->session()->get('platform_mfa_pending_secret', '');

        if (!$secret || !Totp::verify($secret, (string) $request->input('code'))) {
            return back()->withErrors([
                'code' => 'The authenticator code is invalid or expired. Try the current code.',
            ]);
        }

        $recoveryCodes = $this->generateRecoveryCodes();

        $admin->mfa_secret = $secret;
        $admin->mfa_recovery_codes = array_map(
            fn (string $code) => Hash::make($this->normalizeRecoveryCode($code)),
            $recoveryCodes
        );
        $admin->mfa_enabled = true;
        $admin->save();

        $this->completeMfaSession($request, $admin);
        $this->audit($request, $admin, 'platform.mfa.enabled');
        $this->audit($request, $admin, 'platform.login');

        return response()->view('platform.mfa-recovery-codes', [
            'codes' => $recoveryCodes,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function showMfaChallenge()
    {
        /** @var SuperAdmin $admin */
        $admin = Auth::guard('platform')->user();

        if (!$admin->mfa_enabled) {
            return redirect()->route('platform.mfa.setup');
        }

        if (
            (int) session('platform_mfa_admin_id') === (int) $admin->id
            && session()->has('platform_mfa_verified_at')
        ) {
            return redirect()->route('platform.dashboard');
        }

        return view('platform.mfa-challenge', ['admin' => $admin]);
    }

    public function verifyMfaChallenge(Request $request)
    {
        /** @var SuperAdmin $admin */
        $admin = Auth::guard('platform')->user();

        if (!$admin->mfa_enabled || !$admin->mfa_secret) {
            return redirect()->route('platform.mfa.setup');
        }

        $request->validate([
            'code' => ['required', 'string', 'min:6', 'max:20'],
        ]);

        $code = trim((string) $request->input('code'));

        if (Totp::verify($admin->mfa_secret, $code)) {
            $this->completeMfaSession($request, $admin);
            $this->audit($request, $admin, 'platform.login');

            return redirect()->intended(route('platform.dashboard'));
        }

        if ($this->consumeRecoveryCode($admin, $code)) {
            $this->completeMfaSession($request, $admin);
            $this->audit($request, $admin, 'platform.mfa.recovery_code_used');
            $this->audit($request, $admin, 'platform.login');

            return redirect()->intended(route('platform.dashboard'));
        }

        return back()->withErrors([
            'code' => 'Invalid authenticator or recovery code.',
        ]);
    }

    public function logout(Request $request)
    {
        $admin = Auth::guard('platform')->user();

        if ($admin) {
            $this->audit($request, $admin, 'platform.logout');
        }

        Auth::guard('platform')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('platform.login');
    }

    private function completeMfaSession(Request $request, SuperAdmin $admin): void
    {
        $request->session()->regenerate();
        $request->session()->forget('platform_mfa_pending_secret');
        $request->session()->put('platform_mfa_admin_id', (int) $admin->id);
        $request->session()->put('platform_mfa_verified_at', now()->timestamp);
    }

    private function generateRecoveryCodes(): array
    {
        $codes = [];

        for ($i = 0; $i < 8; $i++) {
            $raw = strtoupper(bin2hex(random_bytes(4)));
            $codes[] = substr($raw, 0, 4) . '-' . substr($raw, 4, 4);
        }

        return $codes;
    }

    private function normalizeRecoveryCode(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Z0-9]/i', '', $code) ?? '');
    }

    private function consumeRecoveryCode(SuperAdmin $admin, string $code): bool
    {
        $normalized = $this->normalizeRecoveryCode($code);

        if (strlen($normalized) !== 8) {
            return false;
        }

        $hashes = $admin->mfa_recovery_codes ?? [];

        foreach ($hashes as $index => $hash) {
            if (Hash::check($normalized, $hash)) {
                unset($hashes[$index]);
                $admin->mfa_recovery_codes = array_values($hashes);
                $admin->save();

                return true;
            }
        }

        return false;
    }

    private function audit(
        Request $request,
        SuperAdmin $admin,
        string $action
    ): void {
        DB::connection('central')->table('platform_audit_logs')->insert([
            'actor_type' => 'super_admin',
            'actor_id' => $admin->id,
            'action' => $action,
            'ip_address' => $request->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
