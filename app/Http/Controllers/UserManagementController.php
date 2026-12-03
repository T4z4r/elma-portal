<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserManagementController extends Controller
{
    private const ROLES = ['super_admin', 'operations_admin', 'finance_admin'];

    public function index(Request $request)
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'page' => ['nullable', 'integer', 'min:1']]);
        $query = User::query()->orderBy('name');
        if (($search = trim((string) ($data['q'] ?? ''))) !== '') {
            $query->where(fn ($users) => $users->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')->orWhere('operator_id', 'like', '%'.$search.'%'));
        }
        $users = $query->paginate(20)->withQueryString();
        return view('users.index', compact('users'));
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function store(Request $request, AuditService $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'operator_id' => ['nullable', 'string', 'max:50', 'regex:/^[^\r\n]*$/', 'unique:users,operator_id'],
            'role' => ['required', Rule::in(self::ROLES)],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        $role = $data['role'];
        $user = User::create($data + ['is_admin' => true, 'is_active' => true, 'password_change_required' => true]);
        $user->assignRole($role);
        $audit->record($request, 'user.create', true, 'user', (string) $user->id, 'Created '.$user->role.' account; password change required at first sign-in.');
        return redirect()->route('users.index')->with('success', 'User created. They must change the temporary password at first sign-in.');
    }

    public function update(Request $request, User $user, AuditService $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'operator_id' => ['nullable', 'string', 'max:50', 'regex:/^[^\r\n]*$/', Rule::unique('users', 'operator_id')->ignore($user->id)],
            'role' => ['required', Rule::in(self::ROLES)],
            'is_active' => ['required', 'boolean'],
        ]);
        $data['is_active'] = (bool) $data['is_active'];
        $this->guardLastSuperAdmin($user, $data['role'], $data['is_active']);
        if ($request->user()->is($user) && (!$data['is_active'] || $data['role'] !== 'super_admin')) {
            throw ValidationException::withMessages(['role' => 'You cannot deactivate or demote your own Super Admin account.']);
        }
        $changed = [];
        foreach (['name', 'email', 'operator_id', 'role', 'is_active'] as $field) {
            if ($user->{$field} !== $data[$field]) $changed[] = $field;
        }
        $user->fill($data + ['is_admin' => true])->save();
        $user->syncRoles([$data['role']]);
        $audit->record($request, 'user.update', true, 'user', (string) $user->id, 'Updated account fields: '.($changed ? implode(', ', $changed) : 'no changes').'.');
        return redirect()->route('users.index')->with('success', 'User account updated.');
    }

    public function resetPassword(Request $request, User $user, AuditService $audit)
    {
        $data = $request->validate(['password' => ['required', 'string', 'min:12', 'confirmed']]);
        $user->forceFill(['password' => Hash::make($data['password']), 'password_change_required' => true])->save();
        $audit->record($request, 'user.password_reset', true, 'user', (string) $user->id, 'Administrator reset password; password change required at next sign-in.');
        return redirect()->route('users.index')->with('success', 'Password reset. The user must change it at next sign-in.');
    }

    private function guardLastSuperAdmin(User $user, string $newRole, bool $active): void
    {
        $isSuperAdmin = $user->hasRole('super_admin') || $user->is_admin && $user->role === 'super_admin';
        if ($isSuperAdmin && $user->is_active && ($newRole !== 'super_admin' || !$active)) {
            $activeSuperAdmins = User::query()->where('is_active', true)->where(fn ($query) => $query->where('role', 'super_admin')->where('is_admin', true)->orWhereHas('roles', fn ($roles) => $roles->where('name', 'super_admin')))->count();
            if ($activeSuperAdmins <= 1) {
                throw ValidationException::withMessages(['role' => 'The last active Super Admin cannot be deactivated or demoted.']);
            }
        }
    }
}
