<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\ClientUser;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ClientPortalAuthController extends Controller
{
    public function create()
    {
        return view('client.auth.login');
    }

    public function forgotPassword()
    {
        return view('client.auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        Password::broker('client_users')->sendResetLink(
            ['email' => $request->input('email'), 'login_enabled' => true, 'is_active' => true]
        );

        return back()->with('status', 'If an active client portal account matches that email, a password reset link has been sent.');
    }

    public function resetPasswordForm(Request $request, string $token)
    {
        return view('client.auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $status = Password::broker('client_users')->reset(
            $data,
            function ($user, $password): void {
                $user->forceFill(['password' => Hash::make($password), 'password_change_required' => false, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('client.login')->with('status', 'Your password has been reset. You can now sign in.')
            : back()->withErrors(['email' => __($status)])->withInput($request->only('email'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $email = mb_strtolower(trim($data['email']));
        $clientUser = ClientUser::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->where('is_active', true)
            ->where('login_enabled', true)
            ->first();

        if (!$clientUser || !$clientUser->password || !Hash::check($data['password'], $clientUser->password)) {
            throw ValidationException::withMessages(['email' => 'The supplied client account could not be verified.']);
        }

        Auth::guard('client')->login($clientUser, $request->boolean('remember'));

        $request->session()->regenerate();
        // The Laravel intended URL is shared by both guards. A URL stored by
        // the admin guard must never send a client account into the admin area.
        $request->session()->forget('url.intended');

        return redirect()->route('client.dashboard');
    }

    public function destroy(Request $request)
    {
        Auth::guard('client')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/client/login');
    }
}
