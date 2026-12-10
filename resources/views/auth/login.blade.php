<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Administrator sign in · {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root{--elma-orange:#f79400;--elma-red:#e94138;--elma-ink:#52575c;--field:#e8effa}
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;background:#fff;color:var(--elma-ink);font-family:Arial,Helvetica,sans-serif}
        .auth-shell{min-height:100vh;display:grid;grid-template-columns:minmax(0,3fr) minmax(330px,1fr)}
        .auth-visual{position:relative;min-height:100vh;background-image:linear-gradient(0deg,rgba(27,29,30,.5),transparent 22%),url('{{ asset('elma-login-scene.jpeg') }}');background-size:cover;background-position:center center}
        .visual-caption{position:absolute;bottom:0;left:0;right:0;padding:12px 4.2%;color:#fff;background:rgba(44,47,49,.28);font-size:1rem}
        .auth-panel{display:flex;justify-content:center;align-items:flex-start;padding:clamp(55px,12vh,110px) clamp(28px,3.2vw,56px) 30px;background:#fff}
        .auth-content{width:100%;max-width:360px}
        .elma-logo{display:block;width:min(180px,60%);height:auto;margin:0 auto 34px}
        .field-row{display:flex;align-items:stretch;margin-bottom:12px}
        .field-icon{width:34px;display:grid;place-items:center;flex:0 0 34px;background:#eee;color:#5c6267;border-radius:3px 0 0 3px;font-size:.76rem}
        .field-row .form-control{height:39px;border:1px solid #c8cbd0;border-left:0;border-radius:0 3px 3px 0;background:var(--field);font-size:.82rem;color:#333;box-shadow:none}
        .field-row .form-control:focus{border-color:#99a9be;background:#f0f5fc}
        .field-row .password-input{min-width:0;border-radius:0}
        .password-toggle{height:39px;flex:0 0 auto;border:1px solid #c8cbd0;border-left:0;border-radius:0 3px 3px 0;background:var(--field);color:#52575c;padding:0 .7rem}
        .password-toggle:hover,.password-toggle:focus{background:#dfe8f5;color:#29323a}
        .btn-signin{height:40px;margin-top:1px;background:var(--elma-orange);border:1px solid var(--elma-orange);border-radius:4px;color:#fff;font-family:Georgia,serif;font-size:.95rem}
        .btn-signin:hover,.btn-signin:focus{background:#e78900;border-color:#e78900;color:#fff}
        .alert{font-size:.82rem;padding:.65rem .8rem}
        @media(max-width:760px){.auth-shell{grid-template-columns:1fr}.auth-visual{min-height:35vh;height:35vh;background-position:center 42%}.visual-caption{font-size:.85rem;padding:8px 5%}.auth-panel{min-height:65vh;padding:40px 24px 28px}.elma-logo{width:145px;margin-bottom:26px}}
        @media(max-width:420px){.auth-visual{min-height:28vh;height:28vh}.auth-panel{padding-top:30px}}
    </style>
</head>
<body>
<main class="auth-shell">
    <section class="auth-visual" aria-label="Elma mobile banking">
        <div class="visual-caption">Elma Bank Portal</div>
    </section>
    <section class="auth-panel">
        <div class="auth-content">
            <img class="elma-logo" src="{{ asset('elma-logo.svg') }}" alt="Elma — You are the Control">
            @if($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('login.store') }}" data-login-form>@csrf
                <div class="field-row">
                    <span class="field-icon" aria-hidden="true"><i class="bi bi-person-fill"></i></span>
                    <input id="email" class="form-control" type="email" name="email" value="{{ old('email') }}" autocomplete="username" aria-label="Email" placeholder="ADMIN" required autofocus>
                </div>
                <div class="field-row">
                    <span class="field-icon" aria-hidden="true"><i class="bi bi-lock-fill"></i></span>
                    <input id="password" class="form-control password-input" type="password" name="password" autocomplete="current-password" aria-label="Password" placeholder="Password" required>
                    <button class="password-toggle" type="button" id="password-toggle" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i><span class="visually-hidden">Show password</span></button>
                </div>
                <button class="btn btn-signin w-100">Sign me in</button>
            </form>
            <div class="text-center small mt-3"><a href="{{ route('client.login') }}">Client user? Sign in to the client portal</a></div>
        </div>
    </section>
</main>
<script>
    const passwordInput = document.getElementById('password');
    const passwordToggle = document.getElementById('password-toggle');
    passwordToggle.addEventListener('click', () => {
        const showPassword = passwordInput.type === 'password';
        passwordInput.type = showPassword ? 'text' : 'password';
        passwordToggle.setAttribute('aria-pressed', String(showPassword));
        passwordToggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
        passwordToggle.querySelector('i').className = showPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        passwordToggle.querySelector('.visually-hidden').textContent = showPassword ? 'Hide password' : 'Show password';
    });
</script>
</body>
</html>
