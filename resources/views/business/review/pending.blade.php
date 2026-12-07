@extends('layouts.business')
@section('content')
<section id="pending" class="view active">
  <div class="welcome"><div><h1>Pending confirmation</h1><p>Held payments awaiting blind retailer transaction ID proof.</p></div></div>
  <div class="card tablecard">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Payment</th><th>Amount</th><th>Hint retailer</th><th>Score</th><th>Confirmation link</th></tr></thead>
        <tbody>
          @forelse ($payments as $payment)
            @php $req = $requests[$payment->id] ?? null; @endphp
            <tr>
              <td>{{ $payment->transaction_reference ?: 'PMT-'.$payment->id }}</td>
              <td class="amount">{{ \App\Support\Money::pkr($payment->amount) }}</td>
              <td>{{ $payment->hintRetailer?->name }}</td>
              <td>{{ $payment->hint_score ? number_format((float)$payment->hint_score*100,0).'%' : '—' }}</td>
              <td>@if($req)<a href="{{ route('confirmation.show', $req->token) }}">Copy link</a>@else—@endif</td>
            </tr>
          @empty
            <tr><td colspan="5" class="muted small">No held payments.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</section>
@endsection