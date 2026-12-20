@extends('layouts.client')
@section('title','Change password')
@section('content')
<div class="row justify-content-center"><div class="col-lg-6"><section class="panel p-4"><h1 class="h4 fw-bold">Set your password</h1><p class="small-muted">Your client administrator provided a temporary password. Set a new password to continue.</p><form method="POST" action="{{ route('client.password.update') }}">@csrf
    <div class="mb-3"><label class="form-label" for="current-password">Current password</label><div class="input-group"><input class="form-control" id="current-password" type="password" name="current_password" autocomplete="current-password" placeholder="Enter your temporary password" required><button class="btn btn-outline-secondary client-password-toggle" type="button" data-password-target="current-password" data-password-label="current password" aria-label="Show current password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i><span class="visually-hidden">Show current password</span></button></div></div>
    <div class="mb-3"><label class="form-label" for="new-password">New password</label><div class="input-group"><input class="form-control" id="new-password" type="password" name="password" minlength="12" autocomplete="new-password" placeholder="Enter a new password (12+ characters)" required><button class="btn btn-outline-secondary client-password-toggle" type="button" data-password-target="new-password" data-password-label="new password" aria-label="Show new password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i><span class="visually-hidden">Show new password</span></button></div><div class="form-text">Use at least 12 characters.</div></div>
    <div class="mb-3"><label class="form-label" for="password-confirmation">Confirm new password</label><div class="input-group"><input class="form-control" id="password-confirmation" type="password" name="password_confirmation" minlength="12" autocomplete="new-password" placeholder="Re-enter your new password" required><button class="btn btn-outline-secondary client-password-toggle" type="button" data-password-target="password-confirmation" data-password-label="password confirmation" aria-label="Show password confirmation" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i><span class="visually-hidden">Show password confirmation</span></button></div></div>
    <button class="btn btn-primary">Update password</button>
</form><form method="POST" action="{{ route('client.logout') }}" class="mt-3">@csrf<button class="btn btn-link px-0">Sign out</button></form></section></div></div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.client-password-toggle').forEach(button => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordTarget);
            if (!input) return;
            const showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';
            const action = showPassword ? 'Hide' : 'Show';
            button.setAttribute('aria-pressed', String(showPassword));
            button.setAttribute('aria-label', `${action} ${button.dataset.passwordLabel}`);
            button.querySelector('i').className = showPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            button.querySelector('.visually-hidden').textContent = `${action} ${button.dataset.passwordLabel}`;
        });
    });
</script>
@endpush
