@extends('layouts.business')
@section('content')
@php
  $state = $subscriptionState;
  $label = match($state['state']) {
    'free' => 'Free',
    'active' => 'Active',
    'grace' => 'Grace period',
    default => 'Expired',
  };
@endphp
<section id="subscription" class="view active">
  <div class="welcome">
    <div>
      <h1>Subscription &amp; billing</h1>
      <p>Upgrade or renew via manual SadaPay payment. Your proof is verified by the platform admin.</p>
    </div>
  </div>

  @if (session('status'))
    <div class="notice success" style="margin-bottom:16px">{{ session('status') }}</div>
  @endif
  @if (session('error'))
    <div class="notice" style="margin-bottom:16px;border-color:var(--red)">{{ session('error') }}</div>
  @endif
  @if ($state['state'] === 'grace')
    <div class="notice warn" style="margin-bottom:16px">Your paid plan expired. You are in a 3-day grace period with full access — renew soon.</div>
  @endif

  <div class="grid two" style="margin-bottom:18px">
    <div class="card">
      <h3>Current plan</h3>
      <div class="metricline"><span>Plan</span><b>{{ $business->plan?->name ?? '—' }}</b></div>
      <div class="metricline"><span>Status</span><b><span class="pill {{ $state['state'] === 'active' || $state['state'] === 'free' ? 'success' : 'warning' }}">{{ $label }}</span></b></div>
      @if ($state['expires_at'])
        <div class="metricline"><span>Expires (PKT)</span><b>{{ $state['expires_at']->timezone('Asia/Karachi')->format('d M Y') }}</b></div>
      @else
        <div class="metricline"><span>Expiry</span><b class="muted">No expiry (Free)</b></div>
      @endif
      <div class="metricline"><span>Retailers</span><b>{{ $usage['retailers_used'] }} / {{ $usage['retailers_max'] }}</b></div>
      <div class="metricline"><span>Bank imports (period)</span><b>{{ $usage['imports_used'] }} / {{ $usage['imports_max'] }}</b></div>
      <div class="metricline"><span>Staff users</span><b>{{ $usage['staff_used'] }} / {{ $usage['staff_max'] }}</b></div>
    </div>

    <div class="card">
      <h3>Pay via SadaPay</h3>
      <p class="muted small">Send the exact plan amount, then submit proof below.</p>
      <div class="metricline"><span>Account title</span><b>Aizaz Ahmad</b></div>
      <div class="metricline"><span>SadaPay</span><b>03219646823</b></div>
      <div class="metricline"><span>WhatsApp</span><b>03430265951</b></div>
      <div class="metricline"><span>Reference</span><b>{{ $business->code }}</b></div>
    </div>
  </div>

  <div class="grid three" style="margin-bottom:18px">
    @foreach ($plans as $plan)
      @if ($plan->is_free)
        @continue
      @endif
      <div class="card">
        <div class="cardhead"><h3>{{ $plan->name }}</h3></div>
        <h2>Rs. {{ number_format((float) $plan->price_pkr, 0) }} <span class="muted small">/ {{ $plan->period_days }} days</span></h2>
        <p class="muted small">{{ $plan->features }}</p>
        <div class="metricline"><span>Max retailers</span><b>{{ $plan->max_retailers }}</b></div>
        @php $isCurrent = $business->subscription_plan_id === $plan->id && in_array($state['state'], ['active','grace']); @endphp
        @if ($stripeReady && $plan->stripe_price_id)
          <form method="POST" action="{{ route('business.subscription.checkout') }}" style="margin-top:12px">@csrf
            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
            <button type="submit" class="btn purple sm" style="width:100%">Pay online (Stripe)</button>
          </form>
        @endif
        <form method="POST" action="{{ route('business.subscription.payment') }}" enctype="multipart/form-data" style="margin-top:12px">@csrf
          <input type="hidden" name="plan_id" value="{{ $plan->id }}">
          <input type="hidden" name="amount" value="{{ $plan->price_pkr }}">
          <div class="formgroup"><label>Transaction ID</label><input class="field" name="txn_id" required></div>
          <div class="formgroup"><label>Payment date</label><input class="field" type="date" name="paid_at" required value="{{ date('Y-m-d') }}"></div>
          <div class="formgroup"><label>Screenshot (jpg/png/pdf, max 5 MB)</label><input class="field" type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" required></div>
          <button type="submit" class="btn" style="width:100%">{{ $isCurrent ? 'Renew' : 'Upgrade' }}</button>
        </form>
      </div>
    @endforeach
  </div>

  <div class="card" style="max-width:900px">
    <h3>Payment history</h3>
    <table class="table">
      <thead><tr><th>Date</th><th>Plan</th><th>Amount</th><th>Txn ID</th><th>Status</th></tr></thead>
      <tbody>
        @forelse ($payments as $p)
          <tr>
            <td>{{ $p->created_at->format('d M Y') }}</td>
            <td>{{ $p->plan?->name }}</td>
            <td>Rs. {{ number_format((float) $p->amount, 0) }}</td>
            <td>{{ $p->txn_id }}</td>
            <td>
              @if ($p->status === 'pending') Pending verification
              @elseif ($p->status === 'approved') Approved
              @else Rejected: {{ $p->reject_reason }}
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="muted">No payments submitted yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection