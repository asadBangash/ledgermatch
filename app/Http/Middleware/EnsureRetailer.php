<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRetailer
{
    public function handle(Request $request, Closure $next): Response
    {
        $retailer = auth('retailer')->user();
        if (! $retailer || ! $retailer->canUsePortal()) {
            return redirect()->route('retailer.login');
        }

        return $next($request);
    }
}