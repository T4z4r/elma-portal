<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    public function edit()
    {
        return view('auth.password-change', ['requiredChange' => auth()->user()->password_change_required]);
    }

    public function update(Request $request, AuditService $audit)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::min(12)->letters()->numbers(), 'confirmed', 'different:current_password'],
        ]);
        $request->user()->forceFill(['password' => Hash::make($data['password']), 'password_change_required' => false])->save();
        $request->session()->regenerate();
        $audit->record($request, 'user.password_changed', true, 'user', (string) $request->user()->id, 'User changed their portal password.');
        return redirect()->route('dashboard')->with('success', 'Your password has been updated.');
    }
}
