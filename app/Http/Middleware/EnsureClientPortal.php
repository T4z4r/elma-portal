<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureClientPortal
{
    public function handle(Request $request, Closure $next): Response
    {
        $clientUser = $request->user('client');
        abort_unless($clientUser && $clientUser->is_active && $clientUser->login_enabled, 403, 'Active client portal access is required.');

        if ($clientUser->password_change_required && !$request->routeIs('client.password.*', 'client.logout')) {
            return redirect()->route('client.password.edit');
        }

        return $next($request);
    }
}
