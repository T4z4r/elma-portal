<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Client portal') · {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root{--elma-orange:#ffac42;--elma-charcoal:#242b31;--elma-sidebar:#3c454e;--elma-gold:#d2a34f;--elma-blue:#2784c7;--muted:#69727a;--canvas:#d6d7d9}
        html,body{height:100%;overflow:hidden}
        body{background:var(--canvas);color:#343b40;font-size:.9rem}
        .client-shell{height:100vh;overflow:hidden}
        .client-sidebar{width:230px;height:100vh;flex:0 0 230px;background:var(--elma-charcoal);color:#e5e7e9;border-right:1px solid #1b2024}
        .client-brand{color:var(--elma-orange);font-weight:700;letter-spacing:.01em;text-decoration:none}
        .client-sidebar .nav{gap:.3rem}
        .client-sidebar .nav-caption{color:#aab1b7;font-size:.68rem;letter-spacing:.06em}
        .client-sidebar .nav-link{display:flex;align-items:center;gap:.58rem;color:#c7cbd0;border-radius:.25rem;padding:.42rem .55rem;border:1px solid rgba(210,163,79,.46);font-size:.79rem;min-height:40px}
        .client-sidebar .nav-link:hover,.client-sidebar .nav-link.active{background:var(--elma-sidebar);color:#fff;border-color:var(--elma-gold);box-shadow:inset 3px 0 0 var(--elma-orange)}
        .client-sidebar .nav-link i{width:26px;height:26px;flex:0 0 26px;display:inline-grid;place-items:center;border-radius:4px;background:#171c20;color:#cbd0d4;border:1px solid rgba(255,255,255,.08);font-size:.82rem}
        .client-sidebar .nav-link:hover i,.client-sidebar .nav-link.active i{background:var(--elma-orange);border-color:var(--elma-orange);color:#fff}
        .client-sidebar-logo{display:block;width:116px;max-width:100%;height:auto;object-fit:contain;object-position:left center}
        .client-main{min-width:0;min-height:0;height:100vh;flex:1;display:flex;flex-direction:column;overflow:hidden}
        .client-topbar{flex:0 0 auto;background:var(--elma-orange);color:#fff;border-bottom:1px solid #e39a36;min-height:53px}
        .client-titlebar{position:relative;isolation:isolate;flex:0 0 auto;display:flex;align-items:center;justify-content:space-between;gap:1rem;overflow:hidden;margin:1rem 1rem 0;padding:1rem 1.2rem!important;border:1px solid #344858;border-left:5px solid var(--elma-orange);border-radius:.55rem;background:linear-gradient(115deg,#253541 0%,#354b59 62%,#405866 100%);color:#fff;box-shadow:0 5px 16px rgba(29,43,52,.16)}
        .client-titlebar:after{content:"";position:absolute;z-index:-1;width:210px;height:210px;right:17%;top:-148px;border:1px solid rgba(255,255,255,.08);border-radius:50%;box-shadow:0 0 0 24px rgba(255,255,255,.025),0 0 0 48px rgba(255,255,255,.02);pointer-events:none}
        .client-page-heading{display:flex;align-items:center;gap:.85rem;min-width:0}.client-heading-mark{width:46px;height:46px;display:grid;place-items:center;flex:0 0 46px;border:1px solid rgba(255,255,255,.2);border-radius:13px;background:rgba(255,255,255,.1);color:#ffbd66;font-size:1.2rem}.client-heading-copy{min-width:0}.client-heading-kicker{color:#ffbf70;font-size:.64rem;font-weight:750;letter-spacing:.12em;text-transform:uppercase}.client-titlebar h1{margin:.12rem 0 .2rem;color:#fff;font-size:1.08rem;font-weight:700}.client-heading-meta{display:flex;flex-wrap:wrap;gap:.25rem .8rem;color:#d1dbe0;font-size:.74rem}.client-heading-meta i{color:#ffbf70}.client-header-chip{position:relative;z-index:1;display:inline-flex;align-items:center;gap:.4rem;padding:.42rem .65rem;border:1px solid rgba(255,255,255,.2);border-radius:999px;background:rgba(255,255,255,.08);color:#e5edf1;font-size:.7rem;white-space:nowrap}
        .client-content{flex:1 1 auto;min-height:0;overflow-y:auto;overscroll-behavior:contain;padding:1rem}
        .panel,.metric{background:#f7f7f8;border:1px solid #c8cacc;border-radius:.2rem;box-shadow:0 1px 3px rgba(27,32,36,.08)}
        .metric{height:100%;padding:1.1rem}.metric-label{color:var(--muted);font-size:.78rem}.metric-value{font-size:1.35rem;font-weight:650;letter-spacing:-.02em;margin-top:.35rem}
        .metric-icon{width:2.4rem;height:2.4rem;flex:0 0 2.4rem;border-radius:.25rem;display:grid;place-items:center;background:#fff0d9;color:#dd942f;font-size:1rem}
        .section-title{font-weight:650;font-size:1rem}
        .portal-tabs{display:flex;gap:7px;flex-wrap:wrap;border:0;margin-bottom:18px}.portal-tabs .nav-item{margin:0}.portal-tabs .nav-link{display:flex;align-items:center;gap:9px;padding:10px 16px;border:1px solid #d6d9dc;border-radius:5px;background:#f4f5f6;color:#545c63;font-size:.83rem;font-weight:650}.portal-tabs .nav-link:hover{background:#fff;border-color:#efb35f;color:#333}.portal-tabs .nav-link.active{background:#fff7eb;border-color:#f0a137;color:#74480b;box-shadow:inset 0 -3px 0 #f0a137}.portal-tabs .tab-icon{width:27px;height:27px;display:grid;place-items:center;background:#fff;border:1px solid #e5e7e9;border-radius:4px;color:#70777c}.portal-tabs .nav-link.active .tab-icon{background:#f0a137;border-color:#f0a137;color:#fff}
        .small-muted{color:var(--muted);font-size:.8rem}
        .table thead th{color:#718096;font-size:.75rem;text-transform:uppercase;letter-spacing:.04em;font-weight:650;border-bottom-color:#e8edf3}
        .table td{vertical-align:middle}
        .form-control,.form-select{border-color:#dce4ee}
        .btn-primary{background:var(--elma-blue);border-color:var(--elma-blue)}.btn-primary:hover{background:#176da9;border-color:#176da9}
        .client-content .btn-outline-primary{--bs-btn-color:#fff;--bs-btn-bg:var(--elma-blue);--bs-btn-border-color:var(--elma-blue);--bs-btn-hover-color:#fff;--bs-btn-hover-bg:#176da9;--bs-btn-hover-border-color:#176da9}
        .client-content .btn-outline-secondary{--bs-btn-color:#fff;--bs-btn-bg:#69727a;--bs-btn-border-color:#69727a;--bs-btn-hover-color:#fff;--bs-btn-hover-bg:#555e66;--bs-btn-hover-border-color:#555e66}
        @media(max-width:900px){.client-sidebar{width:76px;flex-basis:76px}.client-sidebar .nav-label,.client-sidebar .brand-text,.client-sidebar .nav-caption{display:none}.client-sidebar .nav-link{justify-content:center;padding:.5rem}.client-sidebar .nav-link i{width:34px;height:34px;flex-basis:34px;font-size:1rem}.client-sidebar .client-brand{justify-content:center!important;padding-inline:0!important}}
        @media(max-width:575px){html,body{height:auto;min-height:100%;overflow:auto}.client-shell{height:auto;min-height:100vh;overflow:visible;display:block!important}.client-sidebar{width:100%;height:auto;display:block;padding:.55rem!important;border-right:0;border-bottom:1px solid #1b2024}.client-sidebar .client-brand{justify-content:flex-start!important;padding:.4rem .45rem .7rem!important}.client-sidebar .brand-text,.client-sidebar .nav-label{display:inline}.client-sidebar .nav-caption{display:none}.client-sidebar nav{display:flex;flex-direction:row!important;overflow-x:auto;padding-top:.5rem;border-top:1px solid rgba(210,163,79,.46)}.client-sidebar .nav-link{flex:0 0 auto;min-height:38px;padding:.3rem .45rem}.client-sidebar .nav-link i{width:27px;height:27px;flex-basis:27px}.client-main{height:auto;min-height:calc(100vh - 100px);overflow:visible}.client-topbar{min-height:48px}.client-titlebar{margin:.75rem .75rem 0;padding:.85rem!important}.client-heading-mark{width:40px;height:40px;flex-basis:40px}.client-titlebar h1{font-size:1rem}.client-header-chip{display:none}.client-content{overflow:visible;padding:1rem}}
    </style>
    @stack('styles')
</head>
<body>
<div class="client-shell d-flex">
    <aside class="client-sidebar p-3">
        <a href="{{ route('client.dashboard') }}" class="client-brand d-flex align-items-center mb-3 px-2 py-2 border-bottom" style="border-color:var(--elma-gold)!important" aria-label="Elma Client Portal dashboard">
            <img class="client-sidebar-logo" src="{{ asset('elma-logo.svg') }}" alt="Elma Bank Portal">
        </a>
        <div class="nav-caption text-uppercase px-2 py-2 mb-0 border-top border-bottom">Navigation</div>
        <nav class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('client.dashboard')?'active':'' }}" href="{{ route('client.dashboard') }}" title="Dashboard"><i class="bi bi-speedometer2"></i><span class="nav-label">Dashboard</span></a>
            <a class="nav-link {{ request()->routeIs('client.transactions')?'active':'' }}" href="{{ route('client.transactions') }}" title="Transactions"><i class="bi bi-arrow-left-right"></i><span class="nav-label">Transactions</span></a>
            <a class="nav-link {{ request()->routeIs('client.billing')?'active':'' }}" href="{{ route('client.billing') }}" title="Billing"><i class="bi bi-receipt"></i><span class="nav-label">Billing</span></a>
            <a class="nav-link {{ request()->routeIs('client.submitted-invoices.*')?'active':'' }}" href="{{ route('client.submitted-invoices.index') }}" title="Invoices"><i class="bi bi-file-earmark-arrow-up"></i><span class="nav-label">Invoices</span></a>
            <a class="nav-link {{ request()->routeIs('client.charges.calculator')?'active':'' }}" href="{{ route('client.charges.calculator') }}" title="Transaction charge calculator"><i class="bi bi-calculator"></i><span class="nav-label">Charge calculator</span></a>
            <a class="nav-link {{ request()->routeIs('client.charges.bands')?'active':'' }}" href="{{ route('client.charges.bands') }}" title="Reference charge bands"><i class="bi bi-list-columns-reverse"></i><span class="nav-label">Reference bands</span></a>
            @if(auth('client')->user()?->client_role==='admin')<a class="nav-link {{ request()->routeIs('client.users.*')?'active':'' }}" href="{{ route('client.users.index') }}" title="Manage users"><i class="bi bi-people"></i><span class="nav-label">Manage users</span></a>@endif
        </nav>
    </aside>
    <main class="client-main">
        <header class="client-topbar px-3 px-lg-4 py-2 d-flex justify-content-between align-items-center">
            <div class="fw-bold d-none d-sm-block">Elma Client Portal</div>
            <div class="ms-auto d-flex align-items-center gap-3"><span class="small">{{ auth('client')->user()?->name }}</span><form method="POST" action="{{ route('client.logout') }}">@csrf<button class="btn btn-sm btn-outline-light"><i class="bi bi-box-arrow-right me-1"></i>Sign out</button></form></div>
        </header>
        @php
            $clientHeaderIcon = match (true) {
                request()->routeIs('client.dashboard') => 'bi-speedometer2',
                request()->routeIs('client.transactions') => 'bi-arrow-left-right',
                request()->routeIs('client.billing') => 'bi-receipt',
                request()->routeIs('client.submitted-invoices.*') => 'bi-file-earmark-text',
                request()->routeIs('client.charges.*') => 'bi-calculator',
                request()->routeIs('client.users.*') => 'bi-people',
                request()->routeIs('client.password.*') => 'bi-shield-lock',
                default => 'bi-grid-1x2',
            };
        @endphp
        <div class="client-titlebar">
            <div class="client-page-heading"><div class="client-heading-mark"><i class="bi {{ $clientHeaderIcon }}" aria-hidden="true"></i></div><div class="client-heading-copy"><div class="client-heading-kicker">Elma Client Portal</div><h1>@yield('heading', ucfirst(trim($__env->yieldContent('title'), ' ')))</h1><div class="client-heading-meta"><span><i class="bi bi-building me-1"></i>{{ auth('client')->user()?->client_id }}</span><span><i class="bi bi-person me-1"></i>{{ auth('client')->user()?->name }}</span></div></div></div>
            <div class="client-header-chip"><i class="bi bi-shield-check" aria-hidden="true"></i>Secure client workspace</div>
        </div>
        <div class="client-content">
            @if(session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>@endif
            @if($errors->any())<div class="alert alert-danger"><strong>Action could not be completed.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirming === 'true') return;
        event.preventDefault();
        const result = await Swal.fire({
            title: form.dataset.confirmTitle || 'Are you sure?',
            text: form.dataset.confirm,
            icon: form.dataset.confirmIcon || 'warning',
            showCancelButton: true,
            confirmButtonText: form.dataset.confirmButton || 'Continue',
            cancelButtonText: 'Cancel',
            confirmButtonColor: form.dataset.confirmColor || '#dc3545',
            reverseButtons: true,
            focusCancel: true
        });
        if (!result.isConfirmed) return;
        form.dataset.confirming = 'true';
        form.requestSubmit(event.submitter instanceof HTMLButtonElement ? event.submitter : undefined);
    });
</script>
@stack('scripts')
</body>
</html>
