@extends('layouts.business')
@section('content')
<section id="allocations" class="view active">
  <div class="welcome">
    <div><h1>Allocation audit</h1><p>Every match with type, confidence, reasoning, and reversal controls.</p></div>
    <a class="btn sm" href="{{ route('business.allocations.export', request()->query()) }}">Export CSV</a>
  </div>
  <div class="card tablecard">
    <div class="tabletop">
      <form class="filters" method="GET">
        <input class="field" name="q" value="{{ request('q') }}" placeholder="Search ref, sender, invoice, retailer">
        <select class="field" name="match_type">
          <option value="">All match types</option>
          @foreach ($matchTypes as $type)
            <option value="{{ $type }}" @selected(request('match_type')===$type)>{{ $type }}</option>
          @endforeach
        </select>
        <select class="field" name="active_only">
          <option value="">Active + reversed</option>
          <option value="1" @selected(request()->boolean('active_only'))>Active only</option>
        </select>
        <button class="btn sm" type="submit">Apply</button>
      </form>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Payment</th><th>Sender</th><th>Invoice</th><th>Retailer</th><th>Amount</th><th>Type</th><th>Confidence</th><th>Reasoning</th><th></th></tr></thead>
        <tbody>
          @foreach ($allocations as $allocation)
            <tr @if($allocation->reversed_at) style="opacity:.65" @endif>
              <td>{{ $allocation->payment->transaction_reference ?: 'PMT-'.$allocation->payment_id }}</td>
              <td class="muted small">{{ $allocation->payment->sender_name_raw ?: '—' }}</td>
              <td>{{ $allocation->invoice->invoice_number }}</td>
              <td>{{ $allocation->invoice->retailer->name }}</td>
              <td class="amount">{{ \App\Support\Money::pkr($allocation->allocated_amount) }}</td>
              <td>{{ $allocation->match_type }}</td>
              <td>{{ $allocation->confidence ? number_format((float)$allocation->confidence*100,1).'%' : '—' }}</td>
              <td class="muted small">{{ $allocation->reasoning ?: '—' }}</td>
              <td>
                @if(!$allocation->reversed_at)
                  <form method="POST" action="{{ route('business.allocations.reverse', $allocation) }}" onsubmit="return confirm('Reverse this allocation? Related aliases will be removed and the payment can be re-matched.')">@csrf
                    <button class="iconbtn" type="submit">Reverse</button>
                  </form>
                @else
                  <span class="pill neutral">Reversed {{ $allocation->reversed_at->format('d M Y') }}</span>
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