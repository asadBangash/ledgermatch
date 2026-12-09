@extends('layouts.business')
@section('content')
<section id="payments" class="view active">
  <div class="welcome"><div><h1>Payments</h1><p>Bank transfers, cash and cheque receipts in your business ledger.</p></div></div>
  <div class="card" style="margin-bottom:16px;max-width:820px">
    <form method="POST" action="{{ route('business.payments.store') }}">@csrf
      <div class="formgrid">
        <div class="formgroup"><label>Transaction reference</label><input class="field" name="transaction_reference"></div>
        <div class="formgroup"><label>Amount (PKR) *</label><input class="field" name="amount" type="number" step="0.01" min="0.01" required></div>
        <div class="formgroup"><label>Date received *</label><input class="field" name="date_received" type="date" value="{{ now()->toDateString() }}" required></div>
        <div class="formgroup"><label>Method *</label><select class="field" name="method"><option value="bank_transfer">Bank Transfer</option><option value="cash">Cash</option><option value="cheque">Cheque</option></select></div>
        <div class="formgroup"><label>Assign retailer (optional)</label>
          <select class="field" name="retailer_id">
            <option value="">— Leave unassigned —</option>
            @foreach (\App\Models\Retailer::query()->where('business_id', auth()->user()->business_id)->orderBy('name')->get() as $r)
              <option value="{{ $r->id }}">{{ $r->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="formgroup full"><label>Sender name</label><input class="field" name="sender_name_raw"></div>
        <div class="formgroup full"><label>Narration</label><textarea class="field" name="narration_text"></textarea></div>
      </div>
      <div class="formactions"><button class="btn primary" type="submit">Record payment</button></div>
    </form>
  </div>
  <div class="card tablecard">
    <div class="tabletop">
      <form class="filters" method="GET">
        <select class="field" name="status">
          <option value="">All statuses</option>
          @foreach (['unallocated','partially_allocated','allocated','pending_confirmation','disputed'] as $st)
            <option value="{{ $st }}" @selected(request('status')===$st)>{{ str_replace('_',' ',ucfirst($st)) }}</option>
          @endforeach
        </select>
        <button class="btn sm" type="submit">Filter</button>
      </form>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Reference</th><th>Date</th><th>Sender</th><th>Amount</th><th>Remaining</th><th>Status</th><th>Match insight</th></tr></thead>
        <tbody>
          @foreach ($payments as $payment)
            <tr>
              <td>{{ $payment->transaction_reference ?: '—' }} @if($payment->entry_type==='bank_credit')<span class="pill warning">Bank credit</span>@endif</td>
              <td>{{ $payment->date_received->format('d M Y') }}</td>
              <td>{{ $payment->sender_name_raw ?: '—' }}</td>
              <td class="amount">{{ \App\Support\Money::pkr($payment->amount) }}</td>
              <td class="amount">{{ \App\Support\Money::pkr($payment->unallocatedRemainder()) }}</td>
              <td><span class="pill info">{{ str_replace('_',' ', ucfirst($payment->status)) }}</span></td>
              <td class="muted small">
                @if($payment->assignedRetailer)<b>{{ $payment->assignedRetailer->name }}</b> · @endif
                @if($payment->hint_score)Score {{ number_format((float)$payment->hint_score*100,1) }}% · @endif
                {{ $payment->hint_reasoning ?: '—' }}
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div style="padding:12px 16px">{{ $payments->links() }}</div>
  </div>
</section>
@endsection