@extends('layouts.business')
@section('content')
<section id="subscription" class="view active">
  <div class="welcome">
    <div>
      <h1>Subscription &amp; billing</h1>
      <p>Upgrade or renew your LedgerMatch plan. Payments are processed securely by Stripe.</p>
    </div>
  </div>

  @if (session('status'))
    <div class="notice success" style="margin-bottom:16px">{{ session('status') }}</div>
  @endif
  @if (session('error'))
    <div class="notice" style="margin-bottom:16px;border-color:var(--red)">{{ session('error') }}</div>
  @endif

  <div class="card" style="max-width:720px;margin-bottom:18px">
    <h3>Current plan</h3>
    <div class="metricline"><span>Plan</span><b>{{ $business->plan?->name ?? '—' }}</b></div>
    <div class="metricline"><span>Status</span>
      <b><span class="pill {{ $business->subscription_status === 'active' ? 'success' : 'warning' }}">{{ ucfirst($business->subscription_status) }}</span></b>
    </div>
    <div class="metricline"><span>Amount</span><b>Rs. {{ number_format((float) $business->subscription_amount, 0) }} / {{ strtolower($business->subscription_cycle) }}</b></div>
    <div class="metricline"><span>Renews / expires</span><b>{{ $business->subscription_expires_at?->format('d M Y') ?? '—' }}</b></div>
    @if ($stripeReady && $business->stripe_customer_id)
      <form method="POST" action="{{ route('business.subscription.portal') }}" style="margin-top:12px">@csrf
        <button type="submit" class="btn ghost sm">Manage payment method on Stripe</button>
      </form>
    @endif
  </div>

  @if (! $stripeReady)
    <div class="card" style="max-width:720px">
      <p class="muted small">Online subscription checkout is not enabled yet. The platform administrator must configure Stripe under <b>Super Admin → Platform Settings → Subscription billing</b>.</p>
    </div>
  @else
    <div class="grid three" style="margin-bottom:0">
      @foreach ($plans as $plan)
        <div class="card">
          <div class="cardhead"><h3>{{ $plan->name }}</h3><span class="pill purplepill">{{ $plan->billing_cycle }}</span></div>
          <h2>Rs. {{ number_format((float) $plan->price_pkr, 0) }} <span class="muted small">/ mo</span></h2>
          <p class="muted small" style="margin:8px 0">{{ $plan->features }}</p>
          <div class="metricline"><span>Max retailers</span><b>{{ $plan->max_retailers }}</b></div>
          @if ($business->subscription_plan_id === $plan->id && $business->subscription_status === 'active')
            <button class="btn sm" type="button" disabled style="margin-top:12px;width:100%">Current plan</button>
          @elseif ($plan->stripe_price_id)
            <form method="POST" action="{{ route('business.subscription.checkout') }}" style="margin-top:12px">@csrf
              <input type="hidden" name="plan_id" value="{{ $plan->id }}">
              <button type="submit" class="btn purple" style="width:100%">Pay with Stripe</button>
            </form>
          @else
            <p class="muted small" style="margin-top:12px">Checkout unavailable — ask support to link this plan to Stripe.</p>
          @endif
        </div>
      @endforeach
    </div>
    <p class="muted small" style="margin-top:12px">You will be redirected to Stripe Checkout. {{ $stripePublishableKey && str_starts_with($stripePublishableKey, 'pk_test') ? 'Test mode is active.' : '' }}</p>
  @endif
</section>
@endsection