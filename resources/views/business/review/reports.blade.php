@extends('layouts.business')
@section('content')
<section id="reports" class="view active">
  <div class="welcome"><div><h1>Reports</h1><p>Operational summaries from live ledger data.</p></div></div>
  <div class="grid three">
    <div class="card"><h3>Unallocated cash</h3><h2>{{ \App\Support\Money::pkr($unallocated) }}</h2><p class="muted small">Cash received but not yet applied</p><a href="{{ route('business.unallocated.index') }}" class="btn sm">Review pool</a></div>
    <div class="card"><h3>Retailer risk</h3><h2>{{ $highRisk }} high risk</h2><p class="muted small">Ranked using payment history</p><a href="{{ route('business.risk.index') }}" class="btn sm">View ranking</a></div>
  </div>
</section>
@endsection