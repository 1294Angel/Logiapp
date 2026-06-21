<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MemberMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        // Super-admins and admins belong in the admin panel, not the member UI
        if (auth()->user()->hasRole(['super-admin', 'admin'])) {
            return redirect()->route('admin.dashboard');
        }

        return $next($request);
    }
}
