<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Services\StripeBillingService;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index(StripeBillingService $billing)
    {
        $business = auth()->user()->business;

        return view('business.subscription.index', [
            'activeView' => 'subscription',
            'pageTitle' => 'Subscription & billing',
            'business' => $business->load('plan'),
            'plans' => SubscriptionPlan::query()->where('is_active', true)->orderBy('price_pkr')->get(),
            'stripeReady' => $billing->isReady(),
            'stripePublishableKey' => $billing->publishableKey(),
        ]);
    }

    public function checkout(Request $request, StripeBillingService $billing)
    {
        $data = $request->validate([
            'plan_id' => ['required', 'exists:subscription_plans,id'],
        ]);

        $business = auth()->user()->business;
        $plan = SubscriptionPlan::query()->where('is_active', true)->findOrFail($data['plan_id']);

        try {
            $session = $billing->createCheckoutSession(
                $business,
                $plan,
                route('business.subscription.success'),
                route('business.subscription.index'),
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->away($session->url);
    }

    public function success(Request $request, StripeBillingService $billing)
    {
        $sessionId = $request->string('session_id')->toString();
        if ($sessionId && $billing->isReady()) {
            try {
                $billing->fulfillCheckoutSession($sessionId);
            } catch (\Throwable) {
                // Webhook may still activate the subscription.
            }
        }

        return redirect()
            ->route('business.subscription.index')
            ->with('status', 'Thank you. Your subscription payment was received and your plan will update shortly.');
    }

    public function portal(StripeBillingService $billing)
    {
        $business = auth()->user()->business;
        if (! $billing->isReady() || ! $business->stripe_customer_id) {
            return back()->with('error', 'Billing portal is not available for this workspace yet.');
        }

        try {
            $session = $billing->client()->billingPortal->sessions->create([
                'customer' => $business->stripe_customer_id,
                'return_url' => route('business.subscription.index'),
            ]);
        } catch (\Throwable $e) {
            return back()->with('error', 'Could not open billing portal: '.$e->getMessage());
        }

        return redirect()->away($session->url);
    }
}