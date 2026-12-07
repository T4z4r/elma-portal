<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request, AuditService $audit)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'operator_id' => ['nullable', 'string', 'max:50', 'regex:/^[^\r\n]*$/', Rule::unique('users', 'operator_id')->ignore($user->id)],
        ]);

        $changed = [];
        foreach (['name', 'email', 'operator_id'] as $field) {
            if ((string) ($user->{$field} ?? '') !== (string) ($data[$field] ?? '')) $changed[] = $field;
        }

        $user->fill($data)->save();
        $audit->record($request, 'user.profile.update', true, 'user', (string) $user->id, 'Updated profile fields: '.($changed ? implode(', ', $changed) : 'no changes').'.');

        return back()->with('success', 'Your profile has been updated.');
    }
}
