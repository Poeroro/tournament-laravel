<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Admin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (session('admin_id')) {
            return $next($request);
        }

        $name = $request->route()?->getName();
        if (in_array($name, ['admin.login', 'admin.authenticate', 'admin.logout'], true)) {
            return $next($request);
        }

        return redirect()->route('admin.login');
    }
}
