<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ClientPortalPasswordController extends Controller
{
    public function edit()
    {
        return view('client.auth.password-change');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:client'],
            'password' => ['required', 'string', 'min:12', 'confirmed', 'different:current_password'],
        ]);
        $request->user('client')->forceFill(['password' => Hash::make($data['password']), 'password_change_required' => false])->save();
        $request->session()->regenerate();

        return redirect()->route('client.dashboard')->with('success', 'Your client portal password has been updated.');
    }
}
