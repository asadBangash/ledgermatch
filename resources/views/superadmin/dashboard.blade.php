@extends('layouts.superadmin')
@php
    $s = $stats;
    $activeView = 'adminDashboard';
    $pageTitle = 'Super Admin Dashboard';
@endphp
@section('content')
<section id="adminDashboard" class="view active">
  <div class="welcome">
    <div>
      <h1>Platform Overview 👋</h1>
      <p>System-wide metrics across registered wholesale businesses, active plans, and reconciliation throughput.</p>
    </div>
    <div class="actions">
      <a href="{{ route('superadmin.audit.index') }}" class="btn">View Audit Logs</a>
      <a href="{{ route('superadmin.businesses.index') }}" class="btn purple">＋ Manage Businesses</a>
    </div>
  </div>

  @if ($smtpWarning ?? false)
    <div class="notice warn" style="margin-bottom:14px">SMTP is not configured — email copies of alerts will not be sent until you set up platform SMTP.</div>
  @endif

  <div class="card" style="margin-bottom:18px">
    <div class="cardhead"><h3>Needs attention</h3></div>
    <div class="grid three">
      <a href="{{ route('superadmin.payments.index') }}" class="metricline"><span>Payment proofs pending</span><b>{{ $s['pending_payment_proofs'] }}</b></a>
      <a href="{{ route('superadmin.businesses.index') }}" class="metricline"><span>Plans expiring within 7 days</span><b>{{ $s['expiring_soon'] }}</b></a>
      <a href="{{ route('superadmin.businesses.index') }}" class="metricline"><span>New businesses (7 days)</span><b>{{ $s['new_businesses_7d'] }}</b></a>
    </div>
  </div>

  <div class="grid stats-5">
    <div class="card stat" style="--tint:#ede9fe"><div class="label">Total businesses</div><div class="value" id="admStatBizTotal">{{ $s['businesses_total'] }}</div><div class="trend">Registered tenants</div><div class="stat-icon">🏢</div></div>
    <div class="card stat" style="--tint:#e3f8f0"><div class="label">Active businesses</div><div class="value" id="admStatBizActive">{{ $s['businesses_active'] }}</div><div class="trend">{{ $s['active_rate'] }}% active rate</div><div class="stat-icon">✓</div></div>
    <div class="card stat" style="--tint:#ffeaec"><div class="label">Suspended</div><div class="value" id="admStatBizSusp">{{ $s['businesses_suspended'] }}</div><div class="trend" style="color:#c75b67">Review required</div><div class="stat-icon">⏸</div></div>
    <div class="card stat" style="--tint:#e8efff"><div class="label">Business users</div><div class="value">{{ $s['users'] }}</div><div class="trend">Owners &amp; staff</div><div class="stat-icon">👥</div></div>
    <div class="card stat" style="--tint:#fff1da"><div class="label">Active plans</div><div class="value">{{ $s['active_plans'] }}</div><div class="trend" style="color:#b37a21">{{ $s['expiring_soon'] }} expiring soon</div><div class="stat-icon">💳</div></div>
  </div>

  <div class="grid stats">
    <div class="card stat" style="--tint:#e8efff"><div class="label">Platform retailers</div><div class="value">{{ number_format($s['retailers']) }}</div><div class="trend">Across PK wholesale hubs</div><div class="stat-icon">♙</div></div>
    <div class="card stat" style="--tint:#eef4ff"><div class="label">Total invoices</div><div class="value">{{ number_format($s['invoices']) }}</div><div class="trend">Live ledger volume</div><div class="stat-icon">▤</div></div>
    <div class="card stat" style="--tint:#e3f8f0"><div class="label">Processed payments</div><div class="value">{{ $s['payments_sum_display'] }}</div><div class="trend">Reconciled &amp; tracked</div><div class="stat-icon">⇄</div></div>
    <div class="card stat" style="--tint:#ede9fe"><div class="label">Monthly platform activity</div><div class="value">{{ $s['match_rate'] }}%</div><div class="trend">Auto + confirmed match rate</div><div class="stat-icon">↗</div></div>
  </div>

  <div class="grid two">
    <div class="card">
      <div class="cardhead"><h3>Monthly platform activity</h3><span class="muted small">Last 6 months (PKR volume)</span></div>
      <div class="barlist">
        @foreach ($s['monthly_volume'] as $row)
          <div class="barrow">
            <span>{{ $row['label'] }}</span>
            <div class="track"><div class="fill" style="width:{{ max(8, $row['width']) }}%;background:linear-gradient(90deg,#6d5dfc,#38bdf8)"></div></div>
            <b>{{ $row['display'] }}</b>
          </div>
        @endforeach
      </div>
    </div>

    <div class="card">
      <div class="cardhead"><h3>Recent platform events</h3><a href="{{ route('superadmin.audit.index') }}" class="btn ghost sm">Full log</a></div>
      @forelse ($recentBusinesses as $b)
        @php
          $initials = collect(explode(' ', $b->name))->map(fn($w)=>strtoupper(substr($w,0,1)))->take(2)->implode('');
          $statusLabel = \App\Support\AdminDisplay::businessStatusLabel($b);
          $pill = match($statusLabel) {
            'Active' => 'success',
            'Suspended' => 'dangerpill',
            default => 'info',
          };
          $sub = match($statusLabel) {
            'Active' => ($b->plan?->name ?? 'Plan').' · '.$b->updated_at->format('d M Y'),
            'Suspended' => 'Account suspended · Past due',
            default => 'Registered · '.($b->city ?? ''),
          };
        @endphp
        <div class="riskrow" @if($loop->last) style="border:0" @endif>
          <div class="person">
            <div class="miniavatar admin-mini">{{ $initials }}</div>
            <div><b>{{ $b->name }}</b><div class="muted small">{{ $sub }}</div></div>
          </div>
          <span class="pill {{ $pill }}">{{ $statusLabel }}</span>
        </div>
      @empty
        <p class="muted small">No businesses yet.</p>
      @endforelse
    </div>
  </div>
</section>
@endsection