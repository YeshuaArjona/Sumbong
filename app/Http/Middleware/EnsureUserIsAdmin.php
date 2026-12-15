<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        // Not an admin? Stop here with "403 Forbidden".
        abort_unless($request->user()?->isAdmin(), 403);

        return $next($request);
    }
}