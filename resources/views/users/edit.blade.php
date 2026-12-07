@extends('layouts.app')
@section('title','Manage user')
@section('heading','Manage user')
@section('content')
<div class="mb-3"><a class="small text-decoration-none" href="{{ route('users.index') }}"><i class="bi bi-arrow-left me-1"></i>All users</a><h2 class="h4 fw-bold mt-2 mb-1">{{ $user->name }}</h2><div class="small-muted">Manage account details, permissions, and password access.</div></div>
<div class="row g-3"><div class="col-xl-7"><section class="panel p-3"><h3 class="section-title mb-3">Account and role</h3>
    <form method="POST" action="{{ route('users.update',$user) }}">@csrf @method('PUT')
        <div class="row g-3"><div class="col-md-6"><label class="form-label small" for="user-name">Full name</label><input class="form-control" id="user-name" name="name" value="{{ old('name',$user->name) }}" required maxlength="150"></div><div class="col-md-6"><label class="form-label small" for="user-email">Email</label><input class="form-control" id="user-email" type="email" name="email" value="{{ old('email',$user->email) }}" required maxlength="255"></div>
        <div class="col-md-6"><label class="form-label small" for="user-operator">Gateway operator ID <span class="text-muted">(optional)</span></label><input class="form-control" id="user-operator" name="operator_id" value="{{ old('operator_id',$user->operator_id) }}" maxlength="50"><div class="form-text">Gateway actions use this ID when required.</div></div><div class="col-md-6"><label class="form-label small" for="user-role">Access level</label><select class="form-select" id="user-role" name="role" required>@foreach(['super_admin'=>'Super Admin','ceo_admin'=>'CEO Access','finance_admin'=>'Finance Access'] as $role=>$label)<option value="{{ $role }}" @selected(old('role',$user->role)===$role || $role==='ceo_admin' && $user->role==='operations_admin')>{{ $label }}</option>@endforeach</select></div>
        <div class="col-12"><label class="form-label small" for="user-active">Account access</label><select class="form-select" id="user-active" name="is_active"><option value="1" @selected(old('is_active',(int)$user->is_active)==1)>Active</option><option value="0" @selected(old('is_active',(int)$user->is_active)==0)>Inactive</option></select></div>
        </div><button class="btn btn-primary mt-3"><i class="bi bi-save me-1"></i>Save account</button>
    </form>
</section></div>
<div class="col-xl-5"><section class="panel p-3"><h3 class="section-title mb-2">Reset password</h3><p class="small-muted">Set a temporary password. The user must choose a new password the next time they sign in.</p>
    <form method="POST" action="{{ route('users.password.reset',$user) }}" data-confirm="Reset this user's password? They will have to choose a new password at next sign-in." data-confirm-title="Reset password?" data-confirm-button="Reset password">@csrf @method('PUT')
        <div class="mb-2"><label class="form-label small" for="reset-password">Temporary password</label><input class="form-control" id="reset-password" type="password" name="password" autocomplete="new-password" minlength="12" required></div>
        <div class="mb-3"><label class="form-label small" for="reset-password-confirmation">Confirm temporary password</label><input class="form-control" id="reset-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required></div>
        <button class="btn btn-warning"><i class="bi bi-key me-1"></i>Reset password</button>
    </form>
</section>
<section class="panel p-3 mt-3"><h3 class="section-title mb-2">Security details</h3><dl class="row small mb-0"><dt class="col-5">Created</dt><dd class="col-7">{{ $user->created_at?->format('d M Y H:i') ?? '—' }}</dd><dt class="col-5">Last updated</dt><dd class="col-7">{{ $user->updated_at?->format('d M Y H:i') ?? '—' }}</dd><dt class="col-5">Password status</dt><dd class="col-7">{{ $user->password_change_required?'Change required':'Current' }}</dd></dl></section></div></div>
@endsection
