@extends('layouts.business')
@section('content')
<section id="unallocated" class="view active">
  <div class="welcome">
    <div><h1>Unallocated cash</h1><p>Customer payments without a verified retailer match. Amount-only auto matching is disabled.</p></div>
    <form method="POST" action="{{ route('business.reconciliation.run') }}">@csrf<button class="btn" type="submit">Re-score pool</button></form>
  </div>
  <div class="card tablecard">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Reference</th><th>Date</th><th>Sender / narration</th><th>Amount</th><th>Remainder</th><th>Hint</th><th>Assign</th></tr></thead>
        <tbody>
          @foreach ($payments as $payment)
            <tr>
              <td>{{ $payment->transaction_reference ?: '—' }}</td>
              <td>{{ $payment->date_received->format('d M Y') }}</td>
              <td><b>{{ $payment->sender_name_raw ?: 'Unknown sender' }}</b><div class="muted small">{{ \Illuminate\Support\Str::limit($payment->narration_text, 80) }}</div></td>
              <td class="amount">{{ \App\Support\Money::pkr($payment->amount) }}</td>
              <td class="amount">{{ \App\Support\Money::pkr($payment->unallocatedRemainder()) }}</td>
              <td class="muted small">
                @if($payment->hint_score)<span class="pill info">{{ number_format((float)$payment->hint_score*100,1) }}%</span>@endif
                {{ $payment->hint_reasoning }}
              </td>
              <td>
                <form method="POST" action="{{ route('business.payments.assign', $payment) }}" class="filters" onsubmit="return confirm('Assign this payment to the selected retailer and allocate to invoices?')">@csrf
                  <select class="field" name="retailer_id" required>
                    <option value="">Select retailer</option>
                    @foreach ($retailers as $r)
                      <option value="{{ $r->id }}" @selected($payment->hint_retailer_id===$r->id)>{{ $r->name }}</option>
                    @endforeach
                  </select>
                  <input type="hidden" name="allocate_now" value="1">
                  <button class="btn sm" type="submit">Assign</button>
                </form>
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