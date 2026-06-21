<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        if (! $request->user()->can('access admin panel')) {
            return redirect('/')->with('error', 'You do not have permission to access the admin panel.');
        }

        return $next($request);
    }
}
