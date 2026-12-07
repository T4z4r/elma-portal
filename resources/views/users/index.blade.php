@extends('layouts.app')
@section('title','User management')
@section('heading','User management')
@section('content')
<div class="mb-3"><h2 class="h4 fw-bold mb-1">Portal users</h2><div class="small-muted">Create and manage administrator access, roles, and gateway operator IDs.</div></div>
<div class="row g-3 align-items-start">
    <div class="col-xl-4"><section class="panel p-3"><h3 class="section-title mb-3">Add administrator</h3>
        <form method="POST" action="{{ route('users.store') }}">@csrf
            <div class="mb-2"><label class="form-label small" for="new-name">Full name</label><input class="form-control" id="new-name" name="name" value="{{ old('name') }}" required maxlength="150"></div>
            <div class="mb-2"><label class="form-label small" for="new-email">Email</label><input class="form-control" id="new-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255"></div>
            <div class="mb-2"><label class="form-label small" for="new-operator">Gateway operator ID <span class="text-muted">(optional)</span></label><input class="form-control" id="new-operator" name="operator_id" value="{{ old('operator_id') }}" maxlength="50"><div class="form-text">Needed only for gateway actions that require an operator ID.</div></div>
            <div class="mb-2"><label class="form-label small" for="new-role">Access level</label><select class="form-select" id="new-role" name="role" required><option value="ceo_admin">CEO Access</option><option value="finance_admin">Finance Access</option><option value="super_admin">Super Admin</option></select></div>
            <div class="mb-2"><label class="form-label small" for="new-password">Temporary password</label><input class="form-control" id="new-password" type="password" name="password" autocomplete="new-password" minlength="12" required></div>
            <div class="mb-3"><label class="form-label small" for="new-password-confirmation">Confirm temporary password</label><input class="form-control" id="new-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required></div>
            <button class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Create user</button>
        </form>
    </section></div>
    <div class="col-xl-8"><section class="panel p-3"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h3 class="section-title mb-1">User accounts</h3><span class="small-muted">{{ number_format($users->total()) }} accounts</span></div><form method="GET" action="{{ route('users.index') }}" class="d-flex gap-2"><input class="form-control form-control-sm" name="q" value="{{ request('q') }}" placeholder="Search name, email, operator ID"><button class="btn btn-primary btn-sm">Search</button></form></div>
        <div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>User</th><th>Role</th><th>Operator ID</th><th>Status</th><th>Action</th></tr></thead><tbody>
        @forelse($users as $user)
            <tr><td><div class="fw-semibold">{{ $user->name }}</div><div class="small-muted">{{ $user->email }}</div></td><td>{{ ['super_admin'=>'Super Admin','ceo_admin'=>'CEO Access','operations_admin'=>'CEO Access','finance_admin'=>'Finance Access'][$user->role]??str($user->role)->replace('_',' ')->title() }}</td><td class="font-monospace small">{{ $user->operator_id ?: '—' }}</td><td><span class="badge {{ $user->is_active?'text-bg-success':'text-bg-secondary' }}">{{ $user->is_active?'Active':'Inactive' }}</span>@if($user->password_change_required)<div class="small text-warning-emphasis mt-1">Password change required</div>@endif</td><td><a class="btn btn-primary btn-sm" href="{{ route('users.edit',$user) }}"><i class="bi bi-pencil me-1"></i>Manage</a></td></tr>
        @empty<tr><td colspan="5" class="text-center text-muted py-4">No user accounts found.</td></tr>@endforelse
        </tbody></table></div>
        @if($users->hasPages())<div class="mt-3">{{ $users->links() }}</div>@endif
    </section></div>
</div>
@endsection
