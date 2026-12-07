@extends('layouts.superadmin')
@section('content')
<section id="adminBusinesses" class="view active">
  <div class="welcome">
    <div><h1>Business Management</h1><p>Inspect, activate, suspend, and review subscriptions across all registered businesses.</p></div>
    <button type="button" class="btn purple" onclick="document.getElementById('registerBusinessForm').classList.toggle('hidden')">＋ Register business account</button>
  </div>

  <div id="registerBusinessForm" class="card hidden" style="margin-bottom:16px;max-width:900px">
    <form method="POST" action="{{ route('superadmin.businesses.store') }}">
      @csrf
      <div class="formgrid">
        <div class="formgroup"><label>Business Name *</label><input class="field" name="name" placeholder="e.g. Swat Wholesale Traders" required></div>
        <div class="formgroup"><label>Owner Name *</label><input class="field" name="owner_name" placeholder="e.g. Usman Ghani" required></div>
        <div class="formgroup"><label>Email *</label><input class="field" name="email" type="email" required></div>
        <div class="formgroup"><label>Phone *</label><input class="field" name="phone" required></div>
        <div class="formgroup"><label>City</label><select class="field" name="city"><option>Peshawar</option><option>D.I. Khan</option><option>Bannu</option></select></div>
        <div class="formgroup"><label>Plan</label><select class="field" name="subscription_plan_id" required>
          @foreach ($plans as $plan)<option value="{{ $plan->id }}">{{ $plan->name }}</option>@endforeach
        </select></div>
      </div>
      <div class="formactions"><button type="submit" class="btn purple">Create Account</button></div>
    </form>
  </div>

  <div class="card tablecard">
    <div class="tabletop">
      <h3>Registered businesses <span class="muted small" id="bizCountLabel">· Showing {{ $businesses->count() }} of {{ $total }}</span></h3>
      <form class="filters" method="GET">
        <input class="field" name="q" value="{{ $filters['q'] }}" placeholder="Search business or owner...">
        <select class="field" name="status" onchange="this.form.submit()">
          <option value="all">All statuses</option>
          <option value="Active" @selected($filters['status']==='Active')>Active</option>
          <option value="Suspended" @selected($filters['status']==='Suspended')>Suspended</option>
          <option value="Inactive" @selected($filters['status']==='Inactive')>Inactive</option>
        </select>
        <button class="btn sm" type="submit">Apply</button>
      </form>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Business</th><th>Owner</th><th>Registered</th><th>Plan &amp; expiry</th><th>Activity summary</th><th>Status</th><th>Actions</th>
          </tr>
        </thead>
        <tbody id="adminBusinessTbody">
          @forelse ($businesses as $business)
            @php
              $statusLabel = \App\Support\AdminDisplay::businessStatusLabel($business);
              $pillCls = \App\Support\AdminDisplay::businessStatusPill($statusLabel);
              $subLabel = \App\Support\AdminDisplay::subscriptionLabel($business);
              $toggleLabel = $statusLabel === 'Active' ? 'Suspend' : 'Activate';
              $paySum = \App\Http\Controllers\SuperAdmin\BusinessController::paymentSummary($business);
            @endphp
            <tr>
              <td><b>{{ $business->name }}</b><div class="muted small">{{ $business->code }} · {{ $business->city }}</div></td>
              <td><b>{{ $business->owner_name }}</b><div class="muted small">{{ $business->phone }}</div></td>
              <td>{{ $business->registered_at?->format('d M Y') }}</td>
              <td><b>{{ $business->plan?->name ?? '—' }}</b><div class="muted small">Exp: {{ $business->subscription_expires_at?->format('d M Y') ?? '—' }} · <span class="pill {{ $subLabel==='Active' ? 'success' : 'warning' }}" style="padding:2px 6px">{{ $subLabel }}</span></div></td>
              <td><span class="small">{{ $business->retailers_count }} retailers · {{ $business->invoices_count }} inv<br><b>{{ $paySum }}</b></span></td>
              <td><span class="pill {{ $pillCls }}">{{ $statusLabel }}</span></td>
              <td>
                <div class="actions">
                  <a class="iconbtn" href="{{ route('superadmin.businesses.show', $business) }}">Details</a>
                  <form method="POST" action="{{ route('superadmin.businesses.toggle', $business) }}" style="display:inline">@csrf
                    <button type="submit" class="iconbtn">{{ $toggleLabel }}</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="muted" style="text-align:center;padding:24px">No matching businesses found.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</section>
@endsection