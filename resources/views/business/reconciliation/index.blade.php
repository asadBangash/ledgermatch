@extends('layouts.business')
@section('content')
<section id="reconciliation" class="view active">
  <div class="welcome">
    <div><h1>Reconciliation</h1><p>Two-tier matching engine — Tier 1 direct passes, then weighted confidence scoring.</p></div>
    <form method="POST" action="{{ route('business.reconciliation.run') }}">@csrf<button class="btn primary" type="submit">Run reconciliation</button></form>
  </div>
  <div class="grid stats" style="grid-template-columns:repeat(3,1fr)">
    <div class="card stat" style="--tint:#e8efff"><div class="label">Open matching pool</div><div class="value">{{ $pool }}</div></div>
    <div class="card stat" style="--tint:#e3f8f0"><div class="label">Auto threshold</div><div class="value">85%</div></div>
    <div class="card stat" style="--tint:#fff1da"><div class="label">Hold band</div><div class="value">60–84%</div></div>
  </div>
  <div class="card tablecard" style="margin-top:16px">
    <div class="tabletop"><h3>Recent runs</h3></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Completed</th><th>Auto</th><th>Pending</th><th>Unallocated</th></tr></thead>
        <tbody>
          @forelse ($runs as $run)
            <tr>
              <td>{{ $run->completed_at?->format('d M Y H:i') ?: '—' }}</td>
              <td>{{ $run->auto_allocated }}</td>
              <td>{{ $run->pending_confirmation }}</td>
              <td>{{ $run->unallocated }}</td>
            </tr>
          @empty
            <tr><td colspan="4" class="muted small">No reconciliation runs yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</section>
@endsection