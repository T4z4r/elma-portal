@extends('layouts.app')
@section('title','My profile')
@section('heading','My profile')
@section('content')
<div class="mb-3"><h4 class="fw-bold mb-1">My profile</h4><div class="small-muted">Update your personal and gateway operator details. Access level changes are managed by a Super Admin.</div></div>
<div class="row g-3"><div class="col-lg-7"><form method="POST" action="{{ route('profile.update') }}" class="panel p-3 p-lg-4">@csrf @method('PUT')
    <div class="mb-3"><label class="form-label" for="profile-name">Full name</label><input class="form-control" id="profile-name" name="name" value="{{ old('name',$user->name) }}" maxlength="150" required></div>
    <div class="mb-3"><label class="form-label" for="profile-email">Email address</label><input class="form-control" id="profile-email" type="email" name="email" value="{{ old('email',$user->email) }}" maxlength="255" required></div>
    <div class="mb-3"><label class="form-label" for="profile-operator">Gateway operator ID <span class="text-muted">(optional)</span></label><input class="form-control" id="profile-operator" name="operator_id" value="{{ old('operator_id',$user->operator_id) }}" maxlength="50"><div class="form-text">Required only for gateway actions that need an operator ID.</div></div>
    <div class="d-flex justify-content-end"><button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Save profile</button></div>
</form></div><div class="col-lg-5"><section class="panel p-3 p-lg-4"><h3 class="section-title mb-2">Account security</h3><div class="small-muted mb-2">Access level</div><div class="fw-semibold">{{ ['super_admin'=>'Super Admin','ceo_admin'=>'CEO Access','operations_admin'=>'CEO Access','finance_admin'=>'Finance Access'][$user->role]??str($user->role)->replace('_',' ')->title() }}</div><hr><div class="small-muted mb-3">Keep your account secure by updating your password regularly. You’ll need to confirm your current password.</div><a class="btn btn-outline-primary" href="{{ route('password.change') }}"><i class="bi bi-key me-1"></i>Change password</a><hr><div class="small-muted">Contact a Super Admin if your access level needs changing.</div></section></div></div>
@endsection
