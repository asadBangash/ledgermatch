@extends('layouts.business')
@section('content')
<section id="allocations" class="view active">
  <div class="welcome"><div><h1>Allocation audit</h1><p>Every match recorded with type, confidence and reasoning.</p></div></div>
  <div class="card tablecard">
    <div class="table-wrap">
      <table>
        <thead><tr><th>Payment</th><th>Invoice</th><th>Retailer</th><th>Amount</th><th>Type</th><th>Confidence</th><th></th></tr></thead>
        <tbody>
          @foreach ($allocations as $allocation)
            <tr>
              <td>{{ $allocation->payment->transaction_reference ?: 'PMT-'.$allocation->payment_id }}</td>
              <td>{{ $allocation->invoice->invoice_number }}</td>
              <td>{{ $allocation->invoice->retailer->name }}</td>
              <td class="amount">{{ \App\Support\Money::pkr($allocation->allocated_amount) }}</td>
              <td>{{ $allocation->match_type }}</td>
              <td>{{ $allocation->confidence ? number_format((float)$allocation->confidence*100,1).'%' : '—' }}</td>
              <td>
                @if(!$allocation->reversed_at)
                  <form method="POST" action="{{ route('business.allocations.reverse', $allocation) }}" onsubmit="return confirm('Reverse this allocation?')">@csrf
                    <button class="iconbtn" type="submit">Reverse</button>
                  </form>
                @else
                  <span class="pill neutral">Reversed</span>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div style="padding:12px 16px">{{ $allocations->links() }}</div>
  </div>
</section>
@endsection