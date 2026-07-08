<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Admin
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = config('app.admin_token');

        if (session('admin_authed')) {
            return $next($request);
        }

        if ($request->query('token') && $request->query('token') === $token) {
            session(['admin_authed' => true]);
            return $next($request);
        }

        // Allow logout
        if ($request->route()?->getName() === 'admin.logout') {
            session()->forget('admin_authed');
            return redirect()->route('tournaments.index');
        }

        abort(403, 'Admin access required. Use ?token=YOUR_TOKEN');
    }
}
