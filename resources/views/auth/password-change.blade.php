@extends('layouts.app')
@section('title','Change password')
@section('heading','Change password')
@section('content')
<div class="row justify-content-center"><div class="col-lg-6 col-xl-5"><section class="panel p-4"><div class="mb-3 d-inline-grid place-items-center rounded p-3" style="background:#fff0d9;color:#dd942f"><i class="bi bi-shield-lock fs-5"></i></div><h2 class="h4 fw-bold">Choose a new password</h2><p class="small-muted">A temporary password was used for this account. Update it to continue to the portal.</p>
    <form method="POST" action="{{ route('password.change.update') }}">@csrf
        <div class="mb-3"><label class="form-label small" for="current-password">Current password</label><input class="form-control" id="current-password" type="password" name="current_password" autocomplete="current-password" required autofocus></div>
        <div class="mb-3"><label class="form-label small" for="new-password">New password</label><input class="form-control" id="new-password" type="password" name="password" autocomplete="new-password" minlength="12" required><div class="form-text">Use at least 12 characters.</div></div>
        <div class="mb-3"><label class="form-label small" for="new-password-confirmation">Confirm new password</label><input class="form-control" id="new-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required></div>
        <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Update password</button>
    </form>
</section></div></div>
@endsection
