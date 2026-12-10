<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ClientUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClientPortalUserController extends Controller
{
    public function index(Request $request)
    {
        $this->requireClientAdmin($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:all,active,inactive'],
        ]);
        $search = trim((string) ($filters['search'] ?? ''));
        $status = $filters['status'] ?? 'all';
        $users = ClientUser::query()->where('client_id', $request->user('client')->client_id)
            ->when($status !== 'all', fn ($query) => $query->where('is_active', $status === 'active'))
            ->when($search !== '', fn ($query) => $query->where(fn ($nested) => $nested
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%')
                ->orWhere('title', 'like', '%'.$search.'%')))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('client.users', compact('users', 'search', 'status'));
    }

    public function store(Request $request)
    {
        $this->requireClientAdmin($request);
        $client = $request->user('client');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('client_users', 'email')->where('client_id', $client->client_id)],
            'phone' => ['nullable', 'string', 'max:60'],
            'title' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        if (ClientUser::query()->where('email', $data['email'])->where('login_enabled', true)->exists()) {
            throw ValidationException::withMessages(['email' => 'That email address already has client portal access.']);
        }

        $user = ClientUser::create([
            'client_id' => $client->client_id,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'title' => $data['title'] ?? null,
            'password' => Hash::make($data['password']),
            'is_active' => true,
            'login_enabled' => true,
            'client_role' => 'member',
            'password_change_required' => true,
            'created_by' => null,
        ]);
        $this->record($request, $user, 'client_user.created', 'Created a client portal user.');

        return back()->with('success', 'Client user created. They must change the temporary password when they first sign in.');
    }

    public function update(Request $request, ClientUser $clientUser)
    {
        $this->requireClientAdmin($request);
        $client = $request->user('client');
        abort_unless($clientUser->client_id === $client->client_id, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('client_users', 'email')->where('client_id', $client->client_id)->ignore($clientUser->id)],
            'phone' => ['nullable', 'string', 'max:60'],
            'title' => ['nullable', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:12', 'confirmed'],
        ]);
        if (strtolower($data['email']) !== strtolower($clientUser->email) && ClientUser::query()->where('email', $data['email'])->where('login_enabled', true)->whereKeyNot($clientUser->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'That email address already has client portal access.']);
        }

        if (!$data['is_active'] && $clientUser->client_role === 'admin') {
            $otherAdmins = ClientUser::query()->where('client_id', $client->client_id)->where('client_role', 'admin')->where('is_active', true)->whereKeyNot($clientUser->id)->count();
            if ($otherAdmins < 1) {
                throw ValidationException::withMessages(['user' => 'Keep at least one active client administrator.']);
            }
        }

        $password = $data['password'] ?? null;
        unset($data['password']);
        $clientUser->fill($data);
        if ($password !== null && $password !== '') {
            $clientUser->password = Hash::make($password);
            $clientUser->password_change_required = true;
        }
        $clientUser->save();
        $this->record($request, $clientUser, 'client_user.updated', $data['is_active'] ? 'Updated an active client portal user.' : 'Updated/deactivated a client portal user.');

        return back()->with('success', 'Client user status updated.');
    }

    private function requireClientAdmin(Request $request): void
    {
        abort_unless($request->user('client')?->client_role === 'admin', 403, 'Client administrator access is required.');
    }

    private function record(Request $request, ClientUser $target, string $action, string $summary): void
    {
        AuditLog::create([
            'user_id' => null,
            'operator_id' => null,
            'action' => $action,
            'target_type' => 'client_user',
            'target_id' => (string) $target->id,
            'success' => true,
            'summary' => $summary.' Client ID '.$request->user('client')->client_id.'; actor client user '.$request->user('client')->id.'.',
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
        ]);
    }
}
