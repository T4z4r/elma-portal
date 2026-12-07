<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        try {
            $settings = \App\Models\SystemSetting::query()->first()?->settings ?? [];
            if ($settings !== []) {
                config([
                    'gateway.base_url' => $settings['gateway_base_url'] ?? config('gateway.base_url'),
                    'gateway.api_prefix' => trim($settings['gateway_api_prefix'] ?? config('gateway.api_prefix'), '/'),
                    'gateway.client_id' => $settings['gateway_client_id'] ?? config('gateway.client_id'),
                    'gateway.api_key' => $settings['gateway_api_key'] ?? config('gateway.api_key'),
                    'gateway.timeout' => (int) ($settings['gateway_timeout'] ?? config('gateway.timeout')),
                    'gateway.connect_timeout' => (int) ($settings['gateway_connect_timeout'] ?? config('gateway.connect_timeout')),
                    'gateway.verify_ssl' => (bool) ($settings['gateway_verify_ssl'] ?? config('gateway.verify_ssl')),
                    'database.connections.source_sqlsrv.host' => $settings['source_host'] ?? config('database.connections.source_sqlsrv.host'),
                    'database.connections.source_sqlsrv.port' => (string) ($settings['source_port'] ?? config('database.connections.source_sqlsrv.port')),
                    'database.connections.source_sqlsrv.database' => $settings['source_database'] ?? config('database.connections.source_sqlsrv.database'),
                    'database.connections.source_sqlsrv.username' => $settings['source_username'] ?? config('database.connections.source_sqlsrv.username'),
                    'database.connections.source_sqlsrv.password' => $settings['source_password'] ?? config('database.connections.source_sqlsrv.password'),
                    'database.connections.source_sqlsrv.encrypt' => $settings['source_encrypt'] ?? config('database.connections.source_sqlsrv.encrypt'),
                    'database.connections.source_sqlsrv.trust_server_certificate' => (bool) ($settings['source_trust_certificate'] ?? config('database.connections.source_sqlsrv.trust_server_certificate')),
                ]);
            }
        } catch (\Throwable) {
            // The settings table is introduced by a migration; keep the app bootable before it exists.
        }

        Gate::before(function ($user, string $ability): ?bool {
            if (!$user instanceof \App\Models\User || !$user->is_active || !$user->is_admin) {
                return null;
            }

            $permissions = match ($user->role) {
                'super_admin' => ['*'],
                'operations_admin', 'ceo_admin' => [
                    'portal.access', 'transactions.view', 'database.view', 'clients.view', 'clients.manage', 'billing.view', 'payouts.view', 'charges.view',
                    'payment-tests.view', 'billing.close', 'billing.decide', 'payment-tests.send', 'payment-tests.presets.manage',
                ],
                'finance_admin' => [
                    'portal.access', 'transactions.view', 'clients.view', 'billing.view', 'payouts.view', 'charges.view',
                    'billing.decide', 'payouts.manage',
                ],
                default => [],
            };

            return in_array('*', $permissions, true) || in_array($ability, $permissions, true) ? true : null;
        });

        RateLimiter::for('login', fn ($request) => Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));
    }
}
