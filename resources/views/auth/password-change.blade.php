@extends('layouts.app')
@section('title','Change password')
@section('heading','Change password')
@section('content')
<div class="row justify-content-center"><div class="col-lg-6 col-xl-5"><section class="panel p-4"><div class="mb-3 d-inline-grid place-items-center rounded p-3" style="background:#fff0d9;color:#dd942f"><i class="bi bi-shield-lock fs-5"></i></div><h2 class="h4 fw-bold">{{ $requiredChange ? 'Choose a new password' : 'Update your password' }}</h2><p class="small-muted">{{ $requiredChange ? 'A temporary password was used for this account. Update it to continue to the portal.' : 'Enter your current password, then choose a new password for your account.' }}</p>
    <form method="POST" action="{{ route('password.change.update') }}">@csrf
        <div class="mb-3"><label class="form-label small" for="current-password">Current password</label><div class="input-group"><input class="form-control" id="current-password" type="password" name="current_password" autocomplete="current-password" required autofocus><button class="btn btn-outline-secondary password-visibility-toggle" type="button" data-password-target="current-password" aria-label="Show current password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i><span class="visually-hidden">Show</span></button></div></div>
        <div class="mb-3"><label class="form-label small" for="new-password">New password</label><div class="input-group"><input class="form-control" id="new-password" type="password" name="password" autocomplete="new-password" minlength="12" required><button class="btn btn-outline-secondary password-visibility-toggle" type="button" data-password-target="new-password" aria-label="Show new password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i><span class="visually-hidden">Show</span></button></div><div class="form-text">Use at least 12 characters. Choose one you have not used for this account before.</div></div>
        <div class="mb-3"><label class="form-label small" for="new-password-confirmation">Confirm new password</label><div class="input-group"><input class="form-control" id="new-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required><button class="btn btn-outline-secondary password-visibility-toggle" type="button" data-password-target="new-password-confirmation" aria-label="Show password confirmation" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i><span class="visually-hidden">Show</span></button></div></div>
        <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Update password</button>
    </form>
</section></div></div>
@endsection
@push('scripts')
<script>
    document.querySelectorAll('.password-visibility-toggle').forEach(button => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordTarget);
            if (!input) return;

            const isVisible = input.type === 'password';
            input.type = isVisible ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(isVisible));
            button.setAttribute('aria-label', `${isVisible ? 'Hide' : 'Show'} ${button.dataset.passwordLabel || input.labels?.[0]?.textContent.trim().toLowerCase() || 'password'}`);
            button.querySelector('.visually-hidden').textContent = isVisible ? 'Hide' : 'Show';
            button.querySelector('i').className = isVisible ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });
</script>
@endpush
