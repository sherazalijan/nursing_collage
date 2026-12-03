<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class TenantPasswordController extends Controller
{
    public function show(Request $request)
    {
        return view('auth.change-password', [
            'college' => $request->attributes->get('tenant'),
            'user' => Auth::guard('tenant')->user(),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'confirmed',
                'different:current_password',
                Password::min(8),
            ],
        ]);

        $user = Auth::guard('tenant')->user();

        if (!Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors([
                'current_password' => 'The current password is incorrect.',
            ]);
        }

        $user->password = $request->input('password');
        $user->must_change_password = false;
        $user->save();

        $request->session()->regenerate();

        return redirect()->route('tenant.dashboard')
            ->with('status', 'Password updated successfully.');
    }
}
