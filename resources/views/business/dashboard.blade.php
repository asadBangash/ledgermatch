@extends('layouts.business')

@section('content')
<section id="dashboard" class="view active">
  <div class="welcome">
    <div>
      <h1 id="dashGreeting">{{ $greeting }}</h1>
      <p id="dashSubtitle">Here’s your receivables overview for today — scoped strictly to your business ledger.</p>
    </div>
    <div class="actions">
      <form method="POST" action="{{ route('business.reconciliation.run') }}" style="display:inline">@csrf
        <button type="submit" class="btn">⟲ Run reconciliation</button>
      </form>
      <a href="{{ route('business.invoices.create') }}" class="btn primary">＋ Create invoice</a>
    </div>
  </div>

  <div class="grid stats">
    <div class="card stat" style="--tint:#e8efff">
      <div class="label">Total outstanding</div>
      <div class="value" id="kpiOutstanding">{{ $kpiOutstanding }}</div>
      <div class="trend">Live ledger total</div>
      <div class="stat-icon">↗</div>
    </div>
    <div class="card stat" style="--tint:#fff1da">
      <div class="label">Unallocated cash</div>
      <div class="value" id="kpiUnallocated">{{ $kpiUnallocated }}</div>
      <div class="trend" style="color:#b37a21">Needs identification</div>
      <div class="stat-icon">◌</div>
    </div>
    <div class="card stat" style="--tint:#e3f8f0">
      <div class="label">Payments received</div>
      <div class="value" id="kpiReceived">{{ $kpiReceived }}</div>
      <div class="trend">All-time imported + manual</div>
      <div class="stat-icon">⇄</div>
    </div>
    <div class="card stat" style="--tint:#ffeaec">
      <div class="label">Pending confirmation</div>
      <div class="value" id="kpiPending">{{ $kpiPending }}</div>
      <div class="trend" style="color:#c75b67">Held matches</div>
      <div class="stat-icon">◷</div>
    </div>
  </div>

  <div class="grid two">
    <div class="card">
      <div class="cardhead"><h3>Receivables aging</h3><span class="muted small">Based on applied allocations</span></div>
      <div class="barlist">
        @foreach ($aging as $row)
          <div class="barrow">
            <span>{{ $row['label'] }}</span>
            <div class="track"><div class="fill" style="width:{{ $row['width'] }}%"></div></div>
            <b>{{ $row['display'] }}</b>
          </div>
        @endforeach
      </div>
      <div class="notice" style="margin:16px 0 0">Aging excludes pending, unallocated and disputed payments until they are validly allocated.</div>
    </div>

    <div class="card">
      <div class="cardhead"><h3>Highest-risk retailers</h3><a href="{{ route('business.risk.index') }}" class="btn ghost sm">View all</a></div>
      @forelse ($riskRetailers as $retailer)
        @php
          $initials = collect(explode(' ', $retailer->name))->map(fn($w)=>strtoupper(substr($w,0,1)))->take(2)->implode('');
          $pill = match($retailer->risk_label) {
            'high' => 'dangerpill',
            'medium' => 'warning',
            default => 'success',
          };
        @endphp
        <div class="riskrow" @if($loop->last) style="border:0" @endif>
          <div class="person">
            <div class="miniavatar">{{ $initials }}</div>
            <div><b>{{ $retailer->name }}</b>
              <div class="muted small">{{ \App\Support\Money::pkr(\App\Models\Invoice::query()->where('retailer_id',$retailer->id)->whereIn('status',['unpaid','partially_paid'])->get()->sum(fn($i)=>(float)$i->outstandingBalance())) }} outstanding</div>
            </div>
          </div>
          <span class="pill {{ $pill }}">{{ ucfirst($retailer->risk_label ?? 'low') }} · {{ $retailer->risk_score ?? 0 }}</span>
        </div>
      @empty
        <p class="muted small">No retailers yet.</p>
      @endforelse
    </div>
  </div>

  <div class="grid two" style="margin-top:16px">
    <div class="card">
      <div class="cardhead"><h3>Pending actions</h3><a href="{{ route('business.pending.index') }}" class="btn ghost sm">Review queue</a></div>
      <div class="metricline"><span>Payments awaiting retailer confirmation</span><b>{{ str_pad((string)$pendingCount, 2, '0', STR_PAD_LEFT) }}</b></div>
      <div class="metricline"><span>Disputed payment claims</span><b style="color:var(--red)">{{ str_pad((string)$disputeCount, 2, '0', STR_PAD_LEFT) }}</b></div>
      <div class="metricline"><span>Unallocated transactions</span><b>{{ $unallocatedCount }}</b></div>
    </div>
    <div class="card">
      <div class="cardhead"><h3>Recent ledger activity</h3><span class="muted small">Live</span></div>
      <div class="riskrow" style="border:0"><span>Business workspace connected to MySQL ledger.</span><span class="pill success">Live</span></div>
    </div>
  </div>
</section>
@endsection