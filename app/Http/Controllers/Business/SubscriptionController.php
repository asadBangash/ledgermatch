<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Services\NotificationService;
use App\Services\StripeBillingService;
use App\Services\SubscriptionLimitService;
use App\Services\SubscriptionStateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SubscriptionController extends Controller
{
    public function index(
        StripeBillingService $billing,
        SubscriptionLimitService $limits,
        SubscriptionStateService $state,
    ) {
        $business = auth()->user()->business->load('plan');

        return view('business.subscription.index', [
            'activeView' => 'subscription',
            'pageTitle' => 'Subscription & billing',
            'business' => $business,
            'subscriptionState' => $state->getSubscriptionState($business),
            'usage' => $limits->usageSnapshot($business),
            'plans' => SubscriptionPlan::query()->where('is_active', true)->orderBy('price_pkr')->get(),
            'payments' => SubscriptionPayment::query()->where('business_id', $business->id)->latest()->limit(20)->get(),
            'stripeReady' => $billing->isReady() && $billing->config()->payments_enabled,
            'stripePublishableKey' => $billing->publishableKey(),
        ]);
    }

    public function submitPayment(Request $request, NotificationService $notifications)
    {
        $business = auth()->user()->business;
        $data = $request->validate([
            'plan_id' => ['required', 'exists:subscription_plans,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'txn_id' => ['required', 'string', 'max:120', 'unique:subscription_payments,txn_id'],
            'paid_at' => ['required', 'date'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $plan = SubscriptionPlan::query()->where('is_active', true)->findOrFail($data['plan_id']);
        if ($plan->is_free || (float) $plan->price_pkr <= 0) {
            return back()->with('error', 'The Free plan does not require payment.');
        }

        if ((float) $data['amount'] !== (float) $plan->price_pkr) {
            return back()->withErrors(['amount' => 'Amount must match the plan price (Rs. '.number_format((float) $plan->price_pkr, 0).').']);
        }

        $hasPending = SubscriptionPayment::query()
            ->where('business_id', $business->id)
            ->where('plan_id', $plan->id)
            ->where('status', 'pending')
            ->exists();
        if ($hasPending) {
            return back()->with('error', 'You already have a pending payment for this plan.');
        }

        $path = $request->file('proof')->store('subscription-proofs/'.$business->id, 'local');

        SubscriptionPayment::query()->create([
            'business_id' => $business->id,
            'plan_id' => $plan->id,
            'amount' => $data['amount'],
            'method' => 'sadapay',
            'txn_id' => $data['txn_id'],
            'paid_at' => $data['paid_at'],
            'proof_file' => $path,
            'status' => 'pending',
        ]);

        $notifications->notifySuperAdmins(
            'payment_proof_submitted',
            'New payment proof',
            "{$business->name} submitted payment for {$plan->name}.",
            route('superadmin.payments.index'),
            'payment_proof:'.$business->id.':'.$data['txn_id'],
        );

        return back()->with('status', 'Payment proof submitted. Status: Pending verification.');
    }

    public function checkout(Request $request, StripeBillingService $billing)
    {
        if (! $billing->isReady() || ! $billing->config()->payments_enabled) {
            return back()->with('error', 'Online checkout is not enabled.');
        }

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
            ->with('status', 'Thank you. Your subscription payment was received.');
    }

    public function portal(StripeBillingService $billing)
    {
        $business = auth()->user()->business;
        if (! $billing->isReady() || ! $business->stripe_customer_id) {
            return back()->with('error', 'Billing portal is not available.');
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

    public function proof(SubscriptionPayment $payment)
    {
        abort_unless($payment->business_id === auth()->user()->business_id, 403);

        return Storage::disk('local')->download($payment->proof_file);
    }
}