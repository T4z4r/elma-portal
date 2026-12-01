<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    public function edit()
    {
        return view('auth.password-change');
    }

    public function update(Request $request, AuditService $audit)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'confirmed', 'different:current_password'],
        ]);
        $request->user()->forceFill(['password' => Hash::make($data['password']), 'password_change_required' => false])->save();
        $request->session()->regenerate();
        $audit->record($request, 'user.password_changed', true, 'user', (string) $request->user()->id, 'User changed their portal password.');
        return redirect()->route('dashboard')->with('success', 'Your password has been updated.');
    }
}
