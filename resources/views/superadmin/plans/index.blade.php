@extends('layouts.superadmin')
@section('content')
<section id="adminPlans" class="view active">
  <div class="welcome">
    <div><h1>Plans &amp; Subscriptions</h1><p>Configure pricing, limits, and monitor active vs. expired business subscriptions.</p></div>
    <button type="button" class="btn purple" onclick="document.getElementById('createPlanForm').classList.toggle('hidden')">＋ Create plan</button>
  </div>

  <div id="createPlanForm" class="card hidden" style="margin-bottom:18px;max-width:860px">
    <form method="POST" action="{{ route('superadmin.plans.store') }}">@csrf
      <div class="formgrid">
        <div class="formgroup"><label>Plan Name *</label><input class="field" name="name" placeholder="e.g. Regional Hub Pro" required></div>
        <div class="formgroup"><label>Price (PKR / mo) *</label><input class="field" type="number" name="price_pkr" value="28000" required></div>
        <div class="formgroup"><label>Max Retailers</label><input class="field" type="number" name="max_retailers" value="600"></div>
        <div class="formgroup"><label>Bank Uploads / mo</label><input class="field" type="number" name="max_bank_uploads" value="250"></div>
        <div class="formgroup full"><label>Included Capabilities</label><input class="field" name="features" value="Multi-branch matching, Reminders & Audit exports"></div>
      </div>
      <div class="formactions"><button type="submit" class="btn purple">Create Plan</button></div>
    </form>
  </div>

  <div class="grid three" id="plansGrid" style="margin-bottom:18px">
    @foreach ($plans as $plan)
      <div class="card">
        <div class="cardhead"><h3>{{ $plan->name }}</h3><span class="pill purplepill">{{ $plan->billing_cycle }}</span></div>
        <h2>Rs. {{ number_format((float)$plan->price_pkr, 0) }} <span class="muted small">/ mo</span></h2>
        <p class="muted small" style="margin:8px 0">{{ $plan->features }}</p>
        <div class="metricline"><span>Max Retailers</span><b>{{ $plan->max_retailers }}</b></div>
        <div class="metricline"><span>Bank Statement Imports</span><b>{{ $plan->max_bank_uploads }} / mo</b></div>
        <form method="POST" action="{{ route('superadmin.plans.update', $plan) }}" style="margin-top:12px">@csrf @method('PUT')
          <div class="formgrid">
            <div class="formgroup"><label>Monthly Price (PKR)</label><input class="field" type="number" name="price_pkr" value="{{ (int)$plan->price_pkr }}"></div>
            <div class="formgroup"><label>Max Retailers</label><input class="field" type="number" name="max_retailers" value="{{ $plan->max_retailers }}"></div>
            <div class="formgroup full"><label>Stripe Price ID</label><input class="field" name="stripe_price_id" value="{{ $plan->stripe_price_id }}" placeholder="price_… from Stripe Dashboard"></div>
            <div class="formgroup full"><label>Plan Summary</label><input class="field" name="features" value="{{ $plan->features }}"></div>
          </div>
          <div class="formactions" style="margin-top:12px"><button type="submit" class="btn sm">Edit pricing &amp; limits</button></div>
        </form>
      </div>
    @endforeach
  </div>

  <div class="card tablecard">
    <div class="tabletop">
      <h3>Business subscriptions</h3>
      <form method="GET" style="display:inline">
        <select class="field" name="sub_status" onchange="this.form.submit()">
          <option value="all">All subscriptions</option>
          <option value="active" @selected($subFilter==='active')>Active</option>
          <option value="expired" @selected($subFilter==='expired')>Expired</option>
        </select>
      </form>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Business</th><th>Plan</th><th>Billing cycle</th><th>Amount (PKR)</th><th>Expires</th><th>Status</th><th>Action</th></tr></thead>
        <tbody id="subscriptionsTbody">
          @foreach ($businesses as $business)
            @php $sub = \App\Support\AdminDisplay::subscriptionLabel($business); @endphp
            <tr>
              <td><b>{{ $business->name }}</b></td>
              <td>{{ $business->plan?->name }}</td>
              <td>{{ $business->subscription_cycle }}</td>
              <td class="amount">Rs. {{ number_format((float)$business->subscription_amount, 0) }}</td>
              <td>{{ $business->subscription_expires_at?->format('d M Y') }}</td>
              <td><span class="pill {{ $sub === 'Active' ? 'success' : 'warning' }}">{{ $sub }}</span></td>
              <td>
                <form method="POST" action="{{ route('superadmin.plans.toggle-subscription', $business) }}" style="display:inline">@csrf
                  <button type="submit" class="iconbtn">{{ $sub === 'Active' ? 'Mark Expired' : 'Renew Active' }}</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</section>
@endsection