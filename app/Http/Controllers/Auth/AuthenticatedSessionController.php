<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request, AuditService $audit)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $credentials['is_active'] = true;

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $audit->record($request, 'auth.login', false, summary: 'Invalid credentials or inactive account.');
            throw ValidationException::withMessages(['email' => 'The supplied credentials could not be verified.']);
        }

        $request->session()->regenerate();
        $audit->record($request, 'auth.login', true, summary: 'Administrator signed in.');

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request, AuditService $audit)
    {
        $audit->record($request, 'auth.logout', true, summary: 'Administrator signed out.');
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
