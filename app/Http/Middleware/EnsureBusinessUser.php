<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBusinessUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->business_id) {
            return redirect()->route('login');
        }

        if (! $user->isActive()) {
            abort(403, 'Your business workspace is not active.');
        }

        return $next($request);
    }
}