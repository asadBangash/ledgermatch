<?php

namespace App\Http\Middleware;

use App\Services\SubscriptionLifecycleService;
use Closure;
use Illuminate\Http\Request;

class SyncSubscriptionLifecycle
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && $user->business_id) {
            $business = $user->business;
            if ($business) {
                app(SubscriptionLifecycleService::class)->processBusiness($business);
                $business->refresh();
            }
        }

        return $next($request);
    }
}