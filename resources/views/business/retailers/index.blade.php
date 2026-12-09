@extends('layouts.business')
@section('content')
<section id="retailers" class="view active">
  <div class="welcome">
    <div><h1>Retailers</h1><p>Manage shopkeepers, contact details, reference codes and credit limits.</p></div>
    <button type="button" class="btn primary" onclick="document.getElementById('addRetailerForm').classList.toggle('hidden')">＋ Add retailer</button>
  </div>

  <div id="addRetailerForm" class="card hidden" style="margin-bottom:16px;max-width:780px">
    <form method="POST" action="{{ route('business.retailers.store') }}">
      @csrf
      <div class="formgrid">
        <div class="formgroup"><label>Name *</label><input class="field" name="name" required></div>
        <div class="formgroup"><label>Phone</label><input class="field" name="phone"></div>
        <div class="formgroup"><label>Email (reminders)</label><input class="field" type="email" name="email" placeholder="retailer@example.com"></div>
        <div class="formgroup"><label>Credit limit (PKR)</label><input class="field" name="credit_limit" type="number" min="0" step="0.01"></div>
        <div class="formgroup full"><label>Known alternate accounts</label><input class="field" name="known_alternate_accounts" placeholder="Comma-separated sender names"></div>
      </div>
      <div class="formactions"><button type="submit" class="btn primary">Save retailer</button></div>
    </form>
  </div>

  <div class="card tablecard">
    <div class="tabletop">
      <h3>Retailer directory <span class="muted small">· Your business retailers</span></h3>
      <form class="filters" method="GET">
        <input class="field" name="q" value="{{ request('q') }}" placeholder="Search retailers...">
        <button class="btn sm" type="submit">Search</button>
      </form>
    </div>
    <div class="table-wrap">
      <table id="retailerTable">
        <thead><tr><th>Retailer</th><th>Reference code</th><th>Phone</th><th>Outstanding</th><th>Advance</th><th>Credit limit</th><th>Risk</th></tr></thead>
        <tbody>
          @foreach ($retailers as $retailer)
            @php
              $outstanding = \App\Models\Invoice::query()->where('retailer_id',$retailer->id)->whereIn('status',['unpaid','partially_paid'])->get()->sum(fn($i)=>(float)$i->outstandingBalance());
              $pill = match($retailer->risk_label){ 'high'=>'dangerpill','medium'=>'warning',default=>'success' };
            @endphp
            <tr data-risk="{{ $retailer->risk_label ?? 'low' }}">
              <td><b>{{ $retailer->name }}</b></td>
              <td>{{ $retailer->reference_code }}</td>
              <td>{{ $retailer->phone }}</td>
              <td class="amount">{{ \App\Support\Money::pkr($outstanding) }}</td>
              <td class="amount">{{ \App\Support\Money::pkr($retailer->advance_balance) }}</td>
              <td>{{ \App\Support\Money::pkr($retailer->credit_limit) }}</td>
              <td><span class="pill {{ $pill }}">{{ ucfirst($retailer->risk_label ?? 'low') }} · {{ $retailer->risk_score ?? 0 }}</span></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div style="padding:12px 16px">{{ $retailers->links() }}</div>
  </div>
  <div class="notice" style="margin-top:14px">Retailers are created and managed by the business owner. Retailers do not receive full workspace logins; they receive secure, limited confirmation links only when a payment needs verification.</div>
</section>
@endsection