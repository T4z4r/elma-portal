<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->password_change_required && !$request->routeIs('password.change*', 'logout')) {
            return redirect()->route('password.change');
        }

        return $next($request);
    }
}
