<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;

class SystemSettingsController extends Controller
{
    public function edit()
    {
        return view('settings.system', [
            'settings' => [
                'gateway_base_url' => config('gateway.base_url'),
                'gateway_api_prefix' => '/'.config('gateway.api_prefix'),
                'gateway_client_id' => config('gateway.client_id'),
                'gateway_timeout' => config('gateway.timeout'),
                'gateway_connect_timeout' => config('gateway.connect_timeout'),
                'gateway_verify_ssl' => config('gateway.verify_ssl'),
                'source_host' => config('database.connections.source_sqlsrv.host'),
                'source_port' => config('database.connections.source_sqlsrv.port'),
                'source_database' => config('database.connections.source_sqlsrv.database'),
                'source_username' => config('database.connections.source_sqlsrv.username'),
                'source_encrypt' => config('database.connections.source_sqlsrv.encrypt'),
                'source_trust_certificate' => filter_var(config('database.connections.source_sqlsrv.trust_server_certificate'), FILTER_VALIDATE_BOOL),
            ],
            'secretsConfigured' => [
                'gateway_api_key' => (bool) config('gateway.api_key'),
                'source_password' => (bool) config('database.connections.source_sqlsrv.password'),
            ],
        ]);
    }

    public function update(Request $request, AuditService $audit)
    {
        $data = $request->validate([
            'gateway_base_url' => ['required', 'url', 'max:255'],
            'gateway_api_prefix' => ['required', 'string', 'regex:/^\/[A-Za-z0-9\/_-]*$/', 'max:100'],
            'gateway_client_id' => ['required', 'string', 'max:150'],
            'gateway_api_key' => ['nullable', 'string', 'max:2000'],
            'gateway_timeout' => ['required', 'integer', 'between:1,180'],
            'gateway_connect_timeout' => ['required', 'integer', 'between:1,60'],
            'gateway_verify_ssl' => ['required', 'boolean'],
            'source_host' => ['required', 'string', 'max:255'],
            'source_port' => ['required', 'integer', 'between:1,65535'],
            'source_database' => ['required', 'string', 'max:150'],
            'source_username' => ['required', 'string', 'max:150'],
            'source_password' => ['nullable', 'string', 'max:2000'],
            'source_encrypt' => ['required', 'in:yes,no,true,false'],
            'source_trust_certificate' => ['required', 'boolean'],
            'clear_gateway_api_key' => ['nullable', 'boolean'],
            'clear_source_password' => ['nullable', 'boolean'],
        ]);

        if (app()->environment('production') && !str_starts_with($data['gateway_base_url'], 'https://')) {
            return back()->withErrors(['gateway_base_url' => 'The gateway URL must use HTTPS in production.'])->withInput($request->except(['gateway_api_key', 'source_password']));
        }

        $saved = SystemSetting::query()->first()?->settings ?? [];
        $keys = [
            'gateway_base_url', 'gateway_api_prefix', 'gateway_client_id', 'gateway_timeout', 'gateway_connect_timeout', 'gateway_verify_ssl',
            'source_host', 'source_port', 'source_database', 'source_username', 'source_encrypt', 'source_trust_certificate',
        ];
        foreach ($keys as $key) $saved[$key] = $data[$key];
        foreach (['gateway_api_key', 'source_password'] as $secret) {
            if (!empty($data['clear_'.$secret])) $saved[$secret] = '';
            elseif (($data[$secret] ?? '') !== '') $saved[$secret] = $data[$secret];
        }

        SystemSetting::query()->updateOrCreate(['id' => 1], ['settings' => $saved]);
        $this->apply($saved);
        Artisan::call('config:clear');
        Artisan::call('config:cache');

        $audit->record($request, 'settings.system.update', true, 'system_settings', '1', 'Updated gateway and source database connection settings. Secret values are not recorded.');

        return back()->with('success', 'System settings saved. New settings are active.');
    }

    private function apply(array $settings): void
    {
        Config::set('gateway.base_url', $settings['gateway_base_url']);
        Config::set('gateway.api_prefix', trim($settings['gateway_api_prefix'], '/'));
        Config::set('gateway.client_id', $settings['gateway_client_id']);
        Config::set('gateway.api_key', $settings['gateway_api_key'] ?? '');
        Config::set('gateway.timeout', (int) $settings['gateway_timeout']);
        Config::set('gateway.connect_timeout', (int) $settings['gateway_connect_timeout']);
        Config::set('gateway.verify_ssl', (bool) $settings['gateway_verify_ssl']);
        Config::set('database.connections.source_sqlsrv.host', $settings['source_host']);
        Config::set('database.connections.source_sqlsrv.port', (string) $settings['source_port']);
        Config::set('database.connections.source_sqlsrv.database', $settings['source_database']);
        Config::set('database.connections.source_sqlsrv.username', $settings['source_username']);
        Config::set('database.connections.source_sqlsrv.password', $settings['source_password'] ?? '');
        Config::set('database.connections.source_sqlsrv.encrypt', $settings['source_encrypt']);
        Config::set('database.connections.source_sqlsrv.trust_server_certificate', (bool) $settings['source_trust_certificate']);
        app('db')->purge('source_sqlsrv');
    }
}
