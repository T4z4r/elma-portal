<?php

use App\Http\Middleware\EnsurePortalAdmin;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsurePasswordChange;
use App\Http\Middleware\EnsureClientPortal;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders([App\Providers\AppServiceProvider::class], withBootstrapProviders: false)
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'portal.admin' => EnsurePortalAdmin::class,
            'portal.super-admin' => EnsureSuperAdmin::class,
            'portal.password-change' => EnsurePasswordChange::class,
            'client.portal' => EnsureClientPortal::class,
        ]);
        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            return $request->is('client', 'client/*')
                ? route('client.login')
                : route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {})
    ->create();
