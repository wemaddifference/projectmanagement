<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApiTokenAuth
{
    public function handle(Request $request, Closure $next)
    {
        $plain = $request->bearerToken();
        $row = $plain ? ApiToken::with('user')->where('token', hash('sha256', $plain))->first() : null;
        $user = $row?->user;
        if (! $user || $user->active === false) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        if (! $row->last_used_at || $row->last_used_at->lt(now()->subMinutes(5))) {
            $row->forceFill(['last_used_at' => now()])->save();
        }
        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('api_token', $row);

        return $next($request);
    }
}
