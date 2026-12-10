@extends('layouts.retailer')
@section('content')
<div class="grid stats" style="margin-bottom:16px">
  <div class="card stat" style="--tint:#e8efff"><div class="label">Distributor</div><div class="value" style="font-size:1.1rem">{{ $business->name }}</div></div>
  <div class="card stat" style="--tint:#ffeaec"><div class="label">Outstanding</div><div class="value">{{ \App\Support\Money::pkr($outstanding) }}</div></div>
  <div class="card stat" style="--tint:#e3f8f0"><div class="label">Advance credit</div><div class="value">{{ \App\Support\Money::pkr($retailer->advance_balance) }}</div></div>
</div>

<div class="grid two">
  <div class="card tablecard">
    <h3>My invoices</h3>
    <div class="table-wrap"><table>
      <thead><tr><th>Invoice</th><th>Issued</th><th>Due</th><th>Amount</th><th>Outstanding</th><th>Status</th></tr></thead>
      <tbody>
        @foreach ($invoices as $invoice)
          <tr>
            <td>{{ $invoice->invoice_number }}</td>
            <td>{{ $invoice->date_issued->format('d M Y') }}</td>
            <td>{{ $invoice->due_date?->format('d M Y') ?? '—' }}</td>
            <td>{{ \App\Support\Money::pkr($invoice->amount) }}</td>
            <td>{{ \App\Support\Money::pkr($invoice->outstandingBalance()) }}</td>
            <td><span class="pill info">{{ str_replace('_',' ', ucfirst($invoice->status)) }}</span></td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    <div style="padding:12px">{{ $invoices->links() }}</div>
  </div>

  <div class="card tablecard">
    <h3>Payments applied to my account</h3>
    <div class="table-wrap"><table>
      <thead><tr><th>Date</th><th>Reference</th><th>Invoice</th><th>Allocated</th><th>Match type</th></tr></thead>
      <tbody>
        @forelse ($payments as $row)
          <tr>
            <td>{{ $row->payment->date_received->format('d M Y') }}</td>
            <td>{{ $row->payment->transaction_reference ?: '—' }}</td>
            <td>{{ $row->invoice->invoice_number }}</td>
            <td>{{ \App\Support\Money::pkr($row->allocated_amount) }}</td>
            <td class="muted small">{{ $row->match_type }}</td>
          </tr>
        @empty
          <tr><td colspan="5" class="muted small">No applied payments yet.</td></tr>
        @endforelse
      </tbody>
    </table></div>
    <div style="padding:12px">{{ $payments->links() }}</div>
  </div>
</div>
@endsection