<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user() && $request->user()->is_active && ($request->user()->hasPermissionTo('portal.access') || $request->user()->is_admin && in_array($request->user()->role, ['super_admin', 'ceo_admin', 'operations_admin', 'finance_admin'], true)), 403, 'Administrator access required.');
        return $next($request);
    }
}
