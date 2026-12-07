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
        <div class="formgroup full"><label>Sender name</label><input class="field" name="sender_name_raw"></div>
        <div class="formgroup full"><label>Narration</label><textarea class="field" name="narration_text"></textarea></div>
      </div>
      <div class="formactions"><button class="btn primary" type="submit">Record payment</button></div>
    </form>
  </div>
  <div class="card tablecard">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Reference</th><th>Date</th><th>Sender</th><th>Amount</th><th>Status</th><th>Hint</th></tr></thead>
        <tbody>
          @foreach ($payments as $payment)
            <tr>
              <td>{{ $payment->transaction_reference ?: '—' }}</td>
              <td>{{ $payment->date_received->format('d M Y') }}</td>
              <td>{{ $payment->sender_name_raw ?: '—' }}</td>
              <td class="amount">{{ \App\Support\Money::pkr($payment->amount) }}</td>
              <td><span class="pill info">{{ str_replace('_',' ', ucfirst($payment->status)) }}</span></td>
              <td class="muted small">{{ $payment->hintRetailer?->name }} @if($payment->hint_score)· {{ number_format((float)$payment->hint_score*100,0) }}%@endif</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div style="padding:12px 16px">{{ $payments->links() }}</div>
  </div>
</section>
@endsection