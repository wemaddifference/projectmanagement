<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureStaff
{
    public function handle(Request $request, Closure $next)
    {
        abort_if($request->user()?->isClient(), 403, 'Not available for clients.');

        return $next($request);
    }
}
