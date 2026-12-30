@extends('layouts.superadmin')
@section('content')
<section class="view active">
  <div class="welcome"><div><h1>Subscription payments</h1><p>Approve or reject manual payment proofs from distributors.</p></div></div>

  <div class="card" style="margin-bottom:18px">
    <h3>Pending verification</h3>
    @forelse ($pending as $payment)
      <div class="riskrow" style="align-items:flex-start;flex-wrap:wrap;gap:12px">
        <div>
          <b>{{ $payment->business->name }}</b> — {{ $payment->plan->name }} — Rs. {{ number_format((float) $payment->amount, 0) }}
          <div class="muted small">Txn: {{ $payment->txn_id }} · Paid {{ $payment->paid_at->format('d M Y') }} · Submitted {{ $payment->created_at->diffForHumans() }}</div>
        </div>
        <div class="actions" style="display:flex;gap:8px;flex-wrap:wrap">
          <form method="POST" action="{{ route('superadmin.payments.approve', $payment) }}">@csrf
            <button type="submit" class="btn sm success">Approve</button>
          </form>
          <form method="POST" action="{{ route('superadmin.payments.reject', $payment) }}" style="display:flex;gap:6px;align-items:center">@csrf
            <input class="field sm" name="reject_reason" placeholder="Reason (required)" required style="min-width:200px">
            <button type="submit" class="btn sm danger">Reject</button>
          </form>
        </div>
      </div>
    @empty
      <p class="muted small">No pending proofs.</p>
    @endforelse
  </div>

  <div class="card">
    <h3>Recent decisions</h3>
    <table class="table">
      <thead><tr><th>Business</th><th>Plan</th><th>Status</th><th>Reviewed</th></tr></thead>
      <tbody>
        @foreach ($history as $payment)
          <tr>
            <td>{{ $payment->business->name }}</td>
            <td>{{ $payment->plan->name }}</td>
            <td>{{ ucfirst($payment->status) }}@if($payment->reject_reason) — {{ $payment->reject_reason }}@endif</td>
            <td>{{ $payment->reviewed_at?->format('d M Y H:i') ?? '—' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</section>
@endsection