@extends('layouts.business')
@section('content')
<section id="retailers" class="view active">
  <div class="welcome">
    <div><h1>Retailers</h1><p>Manage shopkeepers, contact details, reference codes, credit limits, and retailer portal access.</p></div>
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
        <thead><tr><th>Retailer</th><th>Reference code</th><th>Phone</th><th>Outstanding</th><th>Advance</th><th>Credit limit</th><th>Risk</th><th>Portal</th><th></th></tr></thead>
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
              <td>@if($retailer->portal_enabled)<span class="pill success">On</span>@else<span class="pill neutral">Off</span>@endif</td>
              <td>
                <button type="button" class="btn sm" data-edit-retailer
                  data-id="{{ $retailer->id }}"
                  data-name="{{ $retailer->name }}"
                  data-phone="{{ $retailer->phone }}"
                  data-email="{{ $retailer->email }}"
                  data-credit="{{ $retailer->credit_limit }}"
                  data-alternate="{{ $retailer->known_alternate_accounts }}"
                  data-portal="{{ $retailer->portal_enabled ? '1' : '0' }}"
                >Edit</button>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div style="padding:12px 16px">{{ $retailers->links() }}</div>
  </div>
  <div class="notice" style="margin-top:14px">Enable <b>Retailer portal</b> in Edit to let a shop sign in at <a href="{{ route('retailer.login') }}">/retailer/login</a> with email or reference code + portal password.</div>
</section>

<div id="editRetailerModal" class="modal-backdrop hidden">
  <div class="modal-card" style="max-width:560px">
    <div class="cardhead"><h3>Edit retailer</h3><button type="button" class="btn ghost sm" onclick="document.getElementById('editRetailerModal').classList.add('hidden')">✕</button></div>
    <form id="editRetailerForm" method="POST">@csrf @method('PUT')
      <div class="formgrid">
        <div class="formgroup"><label>Name</label><input class="field" name="name" id="erName" required></div>
        <div class="formgroup"><label>Phone</label><input class="field" name="phone" id="erPhone"></div>
        <div class="formgroup"><label>Email</label><input class="field" type="email" name="email" id="erEmail"></div>
        <div class="formgroup"><label>Credit limit</label><input class="field" type="number" step="0.01" min="0" name="credit_limit" id="erCredit"></div>
        <div class="formgroup full"><label>Known alternate accounts</label><input class="field" name="known_alternate_accounts" id="erAlternate"></div>
        <div class="formgroup full switch-row"><div><b>Retailer portal access</b><div class="muted small">Allows login to view invoices &amp; payment history</div></div><input type="checkbox" name="portal_enabled" value="1" id="erPortal"></div>
        <div class="formgroup full"><label>Portal password</label><input class="field" type="password" name="portal_password" placeholder="Set or change portal password (min 6 chars)"></div>
      </div>
      <div class="formactions"><button type="submit" class="btn primary">Save</button></div>
    </form>
  </div>
</div>

@push('scripts')
<script>
document.querySelectorAll('[data-edit-retailer]').forEach(btn => {
  btn.addEventListener('click', () => {
    document.getElementById('editRetailerForm').action = '/app/retailers/' + btn.dataset.id;
    document.getElementById('erName').value = btn.dataset.name || '';
    document.getElementById('erPhone').value = btn.dataset.phone || '';
    document.getElementById('erEmail').value = btn.dataset.email || '';
    document.getElementById('erCredit').value = btn.dataset.credit || 0;
    document.getElementById('erAlternate').value = btn.dataset.alternate || '';
    document.getElementById('erPortal').checked = btn.dataset.portal === '1';
    document.getElementById('editRetailerModal').classList.remove('hidden');
  });
});
</script>
@endpush
@endsection