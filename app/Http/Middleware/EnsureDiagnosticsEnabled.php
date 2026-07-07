<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDiagnosticsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(setting('diagnostics_enabled', '1') == '1', 404);

        return $next($request);
    }
}
