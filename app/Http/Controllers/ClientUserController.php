<?php

namespace App\Http\Controllers;

use App\Models\ClientUser;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClientUserController extends Controller
{
    public function index(string $clientId)
    {
        $users = ClientUser::query()->where('client_id', $clientId)->orderBy('name')->paginate(20)->withQueryString();

        return view('clients.users', compact('clientId', 'users'));
    }

    public function store(Request $request, string $clientId, AuditService $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('client_users', 'email')->where('client_id', $clientId)],
            'phone' => ['nullable', 'string', 'max:60'],
            'title' => ['nullable', 'string', 'max:100'],
        ]);

        $user = ClientUser::create($data + ['client_id' => $clientId, 'created_by' => $request->user()->id, 'is_active' => true, 'login_enabled' => false]);
        $audit->record($request, 'client_user.create', true, 'client_user', (string) $user->id, 'Added client contact for client '.$clientId.'. Portal login is not enabled.');

        return back()->with('success', 'Client user contact added. Portal login is not enabled yet.');
    }

    public function update(Request $request, string $clientId, ClientUser $clientUser, AuditService $audit)
    {
        abort_unless($clientUser->client_id === $clientId, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('client_users', 'email')->where('client_id', $clientId)->ignore($clientUser->id)],
            'phone' => ['nullable', 'string', 'max:60'],
            'title' => ['nullable', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ]);
        if ($clientUser->login_enabled && strtolower($data['email']) !== strtolower($clientUser->email) && ClientUser::query()->where('email', $data['email'])->where('login_enabled', true)->whereKeyNot($clientUser->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'That email already has client portal access.']);
        }
        $clientUser->update($data);
        $audit->record($request, 'client_user.update', true, 'client_user', (string) $clientUser->id, 'Updated client contact for client '.$clientId.'.');

        return back()->with('success', 'Client user contact updated.');
    }

    public function enableLogin(Request $request, string $clientId, ClientUser $clientUser, AuditService $audit)
    {
        abort_unless($clientUser->client_id === $clientId, 404);
        $data = $request->validate([
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'client_role' => ['required', Rule::in(['admin', 'member'])],
        ]);
        if (ClientUser::query()->where('email', $clientUser->email)->where('login_enabled', true)->whereKeyNot($clientUser->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'This email already has client portal access.']);
        }

        $clientUser->forceFill([
            'password' => Hash::make($data['password']),
            'login_enabled' => true,
            'client_role' => $data['client_role'],
            'password_change_required' => true,
        ])->save();
        $audit->record($request, 'client_user.login_enabled', true, 'client_user', (string) $clientUser->id, 'Enabled client portal login for client '.$clientId.'.');

        return back()->with('success', 'Client portal login enabled. The user must change the temporary password on first sign-in.');
    }

    public function resetPassword(Request $request, string $clientId, ClientUser $clientUser, AuditService $audit)
    {
        abort_unless($clientUser->client_id === $clientId, 404);
        abort_unless($clientUser->login_enabled, 404);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $clientUser->forceFill([
            'password' => Hash::make($data['password']),
            'password_change_required' => true,
        ])->save();
        $audit->record($request, 'client_user.password_reset', true, 'client_user', (string) $clientUser->id, 'Reset client portal password for client '.$clientId.'.');

        return back()->with('success', 'Client portal password reset. The user must change the temporary password at next sign-in.');
    }

    public function destroy(Request $request, string $clientId, ClientUser $clientUser, AuditService $audit)
    {
        abort_unless($clientUser->client_id === $clientId, 404);

        $id = (string) $clientUser->id;
        $name = $clientUser->name;
        $clientUser->delete();
        $audit->record($request, 'client_user.deleted', true, 'client_user', $id, 'Deleted client user '.$name.' for client '.$clientId.'.');

        return back()->with('success', 'Client user deleted.');
    }
}
