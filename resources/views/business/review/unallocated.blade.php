@extends('layouts.business')
@section('content')
<section id="unallocated" class="view active">
  <div class="welcome">
    <div><h1>Unallocated cash</h1><p>Received funds with no confident retailer match.</p></div>
    <form method="POST" action="{{ route('business.reconciliation.run') }}">@csrf<button class="btn" type="submit">Re-score pool</button></form>
  </div>
  <div class="card tablecard">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Reference</th><th>Date</th><th>Sender</th><th>Amount</th><th>Hint</th></tr></thead>
        <tbody>
          @foreach ($payments as $payment)
            <tr>
              <td>{{ $payment->transaction_reference ?: '—' }}</td>
              <td>{{ $payment->date_received->format('d M Y') }}</td>
              <td>{{ $payment->sender_name_raw ?: '—' }}</td>
              <td class="amount">{{ \App\Support\Money::pkr($payment->amount) }}</td>
              <td class="muted small">{{ $payment->hint_reasoning }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div style="padding:12px 16px">{{ $payments->links() }}</div>
  </div>
</section>
@endsection