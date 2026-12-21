<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Management Overview') · {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root{--elma-orange:#ffac42;--elma-charcoal:#242b31;--elma-sidebar:#3c454e;--elma-gold:#d2a34f;--elma-blue:#2784c7;--elma-teal:#17aa9a;--muted:#69727a;--canvas:#d6d7d9}
        html,body{height:100%;overflow:hidden}
        body{background:var(--canvas);color:#343b40;font-size:.9rem}
        .app-shell{height:100vh;overflow:hidden}
        .sidebar{width:230px;height:100vh;flex:0 0 230px;background:var(--elma-charcoal);color:#e5e7e9;border-right:1px solid #1b2024}
        .brand{font-weight:700;letter-spacing:.01em}
        .sidebar .nav{gap:.3rem}
        .sidebar .nav-link:first-child{margin-top:.5rem}
        .sidebar .nav-link{display:flex;align-items:center;gap:.58rem;color:#c7cbd0;border-radius:.25rem;padding:.42rem .55rem;margin:0;border:1px solid rgba(210,163,79,.46);font-size:.79rem;min-height:40px}
        .sidebar .nav-link:hover,.sidebar .nav-link.active{background:var(--elma-sidebar);color:#fff;border-color:var(--elma-gold);box-shadow:inset 3px 0 0 var(--elma-orange)}
        .sidebar .nav-link i{width:26px;height:26px;flex:0 0 26px;display:inline-grid;place-items:center;border-radius:4px;background:#171c20;color:#cbd0d4;border:1px solid rgba(255,255,255,.08);font-size:.82rem}
        .sidebar .nav-link:hover i,.sidebar .nav-link.active i{background:var(--elma-orange);border-color:var(--elma-orange);color:#fff}
        .main{min-width:0;min-height:0;height:100vh;flex:1;display:flex;flex-direction:column;overflow:hidden}
        .topbar{flex:0 0 auto;background:var(--elma-orange);color:#fff;border-bottom:1px solid #e39a36;min-height:53px}
        .page-titlebar{flex:0 0 auto}
        .content-scroll{flex:1 1 auto;min-height:0;overflow-y:auto;overscroll-behavior:contain}
        .content-scroll .btn-outline-primary{--bs-btn-color:#fff;--bs-btn-bg:var(--elma-blue);--bs-btn-border-color:var(--elma-blue);--bs-btn-hover-color:#fff;--bs-btn-hover-bg:#176da9;--bs-btn-hover-border-color:#176da9;--bs-btn-active-color:#fff;--bs-btn-active-bg:#176da9;--bs-btn-active-border-color:#176da9;--bs-btn-disabled-color:#fff;--bs-btn-disabled-bg:var(--elma-blue);--bs-btn-disabled-border-color:var(--elma-blue)}
        .content-scroll .btn-outline-secondary{--bs-btn-color:#fff;--bs-btn-bg:#69727a;--bs-btn-border-color:#69727a;--bs-btn-hover-color:#fff;--bs-btn-hover-bg:#555e66;--bs-btn-hover-border-color:#555e66;--bs-btn-active-color:#fff;--bs-btn-active-bg:#555e66;--bs-btn-active-border-color:#555e66;--bs-btn-disabled-color:#fff;--bs-btn-disabled-bg:#69727a;--bs-btn-disabled-border-color:#69727a}
        .content-scroll .btn-outline-danger{--bs-btn-color:#fff;--bs-btn-bg:#dc3545;--bs-btn-border-color:#dc3545;--bs-btn-hover-color:#fff;--bs-btn-hover-bg:#bb2d3b;--bs-btn-hover-border-color:#bb2d3b;--bs-btn-active-color:#fff;--bs-btn-active-bg:#bb2d3b;--bs-btn-active-border-color:#bb2d3b;--bs-btn-disabled-color:#fff;--bs-btn-disabled-bg:#dc3545;--bs-btn-disabled-border-color:#dc3545}
        .panel,.metric{background:#f7f7f8;border:1px solid #c8cacc;border-radius:.2rem;box-shadow:0 1px 3px rgba(27,32,36,.08)}
        .metric{padding:1.1rem;height:100%}.metric .label{color:var(--muted);font-size:.78rem}.metric .value{font-size:1.5rem;font-weight:650;letter-spacing:-.02em}
        .metric .icon{width:2.4rem;height:2.4rem;border-radius:.25rem;display:grid;place-items:center;background:#fff0d9;color:#dd942f}
        .section-title{font-weight:650;font-size:1rem}
        .table thead th{color:#718096;font-size:.75rem;text-transform:uppercase;letter-spacing:.04em;font-weight:650;border-bottom-color:#e8edf3}
        .table td{vertical-align:middle}
        .status-badge{display:inline-flex;align-items:center;gap:.42rem;padding:.38rem .62rem;border:1px solid transparent;border-radius:999px;font-size:.69rem;font-weight:750;letter-spacing:.025em;white-space:nowrap}.status-dot{width:7px;height:7px;flex:0 0 7px;border-radius:50%;background:currentColor;box-shadow:0 0 0 2px rgba(255,255,255,.72)}.status-success,.status-accepted{color:#176c4a;background:#e5f5ec;border-color:#b9e3ca}.status-pending{color:#875d08;background:#fff4d9;border-color:#f2dfa9}.status-failed{color:#9b3440;background:#fdebed;border-color:#f2c3c8}.status-neutral{color:#515c66;background:#edf0f2;border-color:#d5dade}
        .transaction-table{width:max-content;min-width:100%;white-space:nowrap}
        .transaction-table th,.transaction-table td{white-space:nowrap}
        .transaction-table .transaction-id{display:block;max-width:210px;overflow:hidden;text-overflow:ellipsis}
        .form-control,.form-select{border-color:#dce4ee}
        .btn-primary{background:var(--elma-blue);border-color:var(--elma-blue)}
        .btn-primary:hover{background:#176da9;border-color:#176da9}
        .btn-success{background:var(--elma-teal);border-color:var(--elma-teal)}
        .nav-caption{color:#aab1b7!important;font-size:.68rem;letter-spacing:.06em}
        .sidebar-brand-logo{display:block;width:116px;max-width:100%;height:auto;object-fit:contain;object-position:left center}
        .page-titlebar{background:#e1e2e3;border-bottom:1px solid #c6c8ca}
        .small-muted{color:var(--muted);font-size:.8rem}
        .service-badge{padding:.32rem .55rem;border:1px solid transparent;border-radius:.35rem;font-size:.68rem;font-weight:750;letter-spacing:.04em}
        .service-gepg{color:#165c91;background:#e7f1f9;border-color:#c6dfef}
        .service-luku{color:#137166;background:#e5f5f1;border-color:#bee6dc}
        .page-loader{position:fixed;inset:0;z-index:2000;display:none;align-items:center;justify-content:center;background:rgba(36,43,49,.46);backdrop-filter:blur(2px)}
        .page-loader.is-visible{display:flex}
        .page-loader-card{display:flex;align-items:center;gap:.8rem;padding:1rem 1.25rem;border-radius:.45rem;background:#fff;box-shadow:0 10px 35px rgba(0,0,0,.22);font-weight:600;color:#343b40}
        .portal-tabs{display:flex;gap:7px;flex-wrap:wrap;border:0;margin-bottom:18px}
        .portal-tabs .nav-item{margin:0}
        .portal-tabs .nav-link{display:flex;align-items:center;gap:9px;padding:10px 16px;border:1px solid #d6d9dc;border-radius:5px;background:#f4f5f6;color:#545c63;font-size:.83rem;font-weight:650;transition:background-color .15s ease,border-color .15s ease,color .15s ease,box-shadow .15s ease}
        .portal-tabs .nav-link:hover{background:#fff;border-color:#efb35f;color:#333}
        .portal-tabs .nav-link.active{background:#fff7eb;border-color:#f0a137;color:#74480b;box-shadow:inset 0 -3px 0 #f0a137}
        .portal-tabs .tab-icon{width:27px;height:27px;display:grid;place-items:center;background:#fff;border:1px solid #e5e7e9;border-radius:4px;color:#70777c}
        .portal-tabs .nav-link.active .tab-icon{background:#f0a137;border-color:#f0a137;color:#fff}
        .portal-tabs .tab-count,.portal-tabs .badge{margin-left:3px;padding:2px 7px;border:0;border-radius:10px;background:#e8eaec;color:#5b6268;font-size:.68rem;font-weight:700}
        .portal-tabs .nav-link.active .tab-count,.portal-tabs .nav-link.active .badge{background:#f4d6a9;color:#74480b}
        @media(max-width:900px){.sidebar{width:76px;flex-basis:76px}.sidebar .nav-label,.sidebar .brand-text,.sidebar .nav-caption{display:none}.sidebar .nav-link{justify-content:center;padding:.5rem}.sidebar .nav-link i{width:34px;height:34px;flex-basis:34px;font-size:1rem}}
        @media(max-width:460px){.portal-tabs{display:grid;grid-template-columns:1fr}.portal-tabs .nav-link{justify-content:space-between}}
        @media(max-width:575px){.sidebar{display:none}.main{width:100%}}
    </style>
    @stack('styles')
</head>
<body>
<div class="app-shell d-flex">
    <aside class="sidebar p-3">
        <a href="{{ route('dashboard') }}" class="text-decoration-none d-flex align-items-center mb-3 px-2 py-2 border-bottom" style="border-color:var(--elma-gold)!important">
            <img class="sidebar-brand-logo" src="{{ asset('elma-logo.svg') }}" alt="Elma Bank Portal">
        </a>
        <div class="nav-caption text-uppercase px-2 py-2 mb-0 border-top border-bottom">Navigation</div>
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('dashboard')?'active':'' }}" data-page-loader href="{{ route('dashboard') }}"><i class="bi bi-house-door-fill"></i><span class="nav-label">Dashboard</span></a>
            @php($sidebarRole = auth()->user()?->role)
            @if(auth()->user()?->can('transactions.view') || auth()->user()?->is_admin && in_array($sidebarRole, ['super_admin','ceo_admin','operations_admin','finance_admin'], true))<a class="nav-link {{ request()->routeIs('transactions.*')?'active':'' }}" data-page-loader href="{{ route('transactions.index') }}"><i class="bi bi-arrow-left-right"></i><span class="nav-label">Transactions</span></a>@endif
            @if(auth()->user()?->can('clients.view') || auth()->user()?->is_admin && in_array($sidebarRole, ['super_admin','ceo_admin','operations_admin','finance_admin'], true))<a class="nav-link {{ request()->routeIs('clients.*')?'active':'' }}" data-page-loader href="{{ route('clients.index') }}"><i class="bi bi-people"></i><span class="nav-label">Clients</span></a>@endif
            @if(auth()->user()?->can('billing.view') || auth()->user()?->is_admin && in_array($sidebarRole, ['super_admin','ceo_admin','operations_admin','finance_admin'], true))<a class="nav-link {{ request()->routeIs('craft-nmb.*')?'active':'' }}" data-page-loader href="{{ route('craft-nmb.index') }}"><i class="bi bi-receipt"></i><span class="nav-label">NMB</span></a>@endif
            @if(auth()->user()?->can('billing.view') || auth()->user()?->is_admin && in_array($sidebarRole, ['super_admin','ceo_admin','operations_admin','finance_admin'], true))<a class="nav-link {{ request()->routeIs('client-invoice-review.*')?'active':'' }}" data-page-loader href="{{ route('client-invoice-review.index') }}"><i class="bi bi-inboxes"></i><span class="nav-label">Client Invoices</span></a>@endif
            @if(auth()->user()?->can('charges.view') || auth()->user()?->is_admin && in_array($sidebarRole, ['super_admin','ceo_admin','operations_admin','finance_admin'], true))<a class="nav-link {{ request()->routeIs('charges.index')?'active':'' }}" data-page-loader href="{{ route('charges.index') }}"><i class="bi bi-calculator"></i><span class="nav-label">Fee Calculator</span></a>
            <a class="nav-link {{ request()->routeIs('charges.schedule')?'active':'' }}" data-page-loader href="{{ route('charges.schedule') }}"><i class="bi bi-list-columns-reverse"></i><span class="nav-label">Reference Fee Bands</span></a>@endif
            @if(auth()->user()?->can('payment-tests.view') || auth()->user()?->is_admin && in_array($sidebarRole, ['super_admin','ceo_admin','operations_admin'], true))<a class="nav-link {{ request()->routeIs('payment-tests.*')?'active':'' }}" data-page-loader href="{{ route('payment-tests.index') }}"><i class="bi bi-terminal"></i><span class="nav-label">Payment Operations</span></a>@endif
            @if(auth()->user()?->can('users.manage') || auth()->user()?->is_admin && $sidebarRole === 'super_admin')
                <div class="nav-caption text-uppercase px-2 py-2 mt-3 mb-0 border-top border-bottom">System Settings</div>
                <a class="nav-link {{ request()->routeIs('users.*')?'active':'' }}" data-page-loader href="{{ route('users.index') }}"><i class="bi bi-person-gear"></i><span class="nav-label">User Management</span></a>
                <a class="nav-link {{ request()->routeIs('settings.system.*')?'active':'' }}" data-page-loader href="{{ route('settings.system.edit') }}"><i class="bi bi-gear"></i><span class="nav-label">Configuration</span></a>
                <a class="nav-link {{ request()->routeIs('settings.invoice-branding.*')?'active':'' }}" data-page-loader href="{{ route('settings.invoice-branding.edit') }}"><i class="bi bi-palette"></i><span class="nav-label">Invoice Branding</span></a>
            @endif
        </nav>
        <form id="logout-form" method="POST" action="{{ route('logout') }}">@csrf</form>
    </aside>
    <main class="main">
        <header class="topbar px-3 px-lg-4 py-2 d-flex justify-content-between align-items-center">
            <div class="fw-bold">Elma Bank Portal</div>
            <div class="d-flex align-items-center gap-3">
                <div class="dropdown"><button class="btn btn-sm text-white dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-person-lock me-1"></i>{{ auth()->user()->name ?? 'Portal Admin' }}</button><ul class="dropdown-menu dropdown-menu-end"><li><span class="dropdown-item-text small">{{ str_replace('_', ' ', auth()->user()->role ?? 'administrator') }}</span></li><li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>My profile</a></li><li><a class="dropdown-item" href="{{ route('password.change') }}"><i class="bi bi-key me-2"></i>Change password</a></li><li><hr class="dropdown-divider"></li><li><button form="logout-form" class="dropdown-item">Sign out</button></li></ul></div>
            </div>
        </header>
        <div class="page-titlebar px-3 px-lg-4 py-3 d-flex justify-content-between align-items-center"><h1 class="h5 mb-0 fw-semibold">@yield('heading','Management Overview')</h1><div class="small-muted d-none d-sm-block">GEPG / LUKU &nbsp; / &nbsp; @yield('title','Dashboard')</div></div>
        <div class="content-scroll p-3 p-lg-4">
            @if(session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
            @if($errors->any())<div class="alert alert-danger"><strong>Action could not be completed.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @if(session('api_result'))<div class="panel p-3 mb-3"><div class="fw-semibold mb-2">Gateway result</div><p class="small-muted mb-0">The request was processed. Consult the batch or statement view for the current authoritative gateway state.</p></div>@endif
            @yield('content')
        </div>
    </main>
</div>
<div class="page-loader" id="page-loader" aria-live="polite" aria-hidden="true"><div class="page-loader-card"><span class="spinner-border text-primary" role="status" aria-hidden="true"></span><span>Loading page…</span></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@stack('scripts')
<script>
    document.addEventListener('click', event => {
        const button = event.target.closest('[data-toggle-password]');
        if (!button) return;
        const input = document.getElementById(button.dataset.togglePassword);
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        const action = show ? 'Hide' : 'Show';
        const label = button.dataset.passwordLabel || 'password';
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', `${action} ${label}`);
        button.querySelector('i')?.classList.toggle('bi-eye', !show);
        button.querySelector('i')?.classList.toggle('bi-eye-slash', show);
        const screenReaderText = button.querySelector('.visually-hidden');
        if (screenReaderText) screenReaderText.textContent = `${action} ${label}`;
    });

    document.addEventListener('submit', function (event) {
        if (event.defaultPrevented) return;

        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        const button = event.submitter instanceof HTMLButtonElement
            ? event.submitter
            : form.querySelector('button[type="submit"]:not(:disabled)');

        if (!button || button.disabled) return;

        // Only login shows submit loading feedback. Other forms retain their normal behavior.
        if (form.matches('[data-login-form]')) {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Signing in…';
            return;
        }

    });

    const pageLoader = document.getElementById('page-loader');
    document.querySelectorAll('[data-page-loader]').forEach(link => link.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const target = new URL(link.href, window.location.href);
        if (target.origin !== window.location.origin || target.href === window.location.href) return;
        pageLoader?.classList.add('is-visible');
        pageLoader?.setAttribute('aria-hidden', 'false');
    }));

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) return;
        if (form.dataset.confirming === 'true') return;
        event.preventDefault();
        const result = await Swal.fire({
            title: form.dataset.confirmTitle || 'Are you sure?',
            text: form.dataset.confirm,
            icon: form.dataset.confirmIcon || 'warning',
            showCancelButton: true,
            confirmButtonText: form.dataset.confirmButton || 'Continue',
            cancelButtonText: 'Cancel',
            confirmButtonColor: form.dataset.confirmColor || '#2784c7',
            reverseButtons: true,
            focusCancel: true
        });
        if (!result.isConfirmed) return;
        form.dataset.confirming = 'true';
        form.requestSubmit(event.submitter instanceof HTMLButtonElement ? event.submitter : undefined);
    });
</script>
</body></html>

