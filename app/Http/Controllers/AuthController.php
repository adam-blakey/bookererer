<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['username' => ['required', 'string'], 'password' => ['required', 'string']]);

        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['username' => __('auth.failed')]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('bookings.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['username' => ['required', 'string']]);

        // Sent after the response, so that neither its speed nor a mail failure shows whether the username exists.
        defer(fn () => Password::sendResetLink($credentials));

        return back()->with('success', 'If that username exists, we have emailed it a link to reset the password.');
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'username' => $request->query('username')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'token' => ['required', 'string'],
            'username' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset($credentials, fn (User $user, string $password) => $user->forceFill(['password' => $password])->save());

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['username' => __(Password::InvalidToken)]);
        }

        return to_route('login')->with('success', __($status));
    }
}
