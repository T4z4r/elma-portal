<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user() && $request->user()->is_active && ($request->user()->hasRole('super_admin') || $request->user()->is_admin && $request->user()->role === 'super_admin'), 403, 'Super admin access required.');

        return $next($request);
    }
}
