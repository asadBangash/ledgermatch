@extends('layouts.business')
@section('content')
<section id="invoices" class="view active">
  <div class="welcome">
    <div><h1>Invoices</h1><p>Continuous ledger of credit sales — scoped to your business.</p></div>
    <div class="actions">
      <a href="{{ route('business.invoices.create') }}" class="btn">＋ Add invoice</a>
      <a href="{{ route('business.bank.index') }}" class="btn primary">⇧ Import records</a>
    </div>
  </div>
  <div class="card tablecard">
    <div class="tabletop"><h3>Invoice ledger</h3></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Invoice</th><th>Retailer</th><th>Issued</th><th>Amount</th><th>Outstanding</th><th>Status</th><th></th></tr></thead>
        <tbody>
          @foreach ($invoices as $invoice)
            <tr>
              <td><b>{{ $invoice->invoice_number }}</b></td>
              <td>{{ $invoice->retailer->name }}</td>
              <td>{{ $invoice->date_issued->format('d M Y') }}</td>
              <td class="amount">{{ \App\Support\Money::pkr($invoice->amount) }}</td>
              <td class="amount">{{ \App\Support\Money::pkr($invoice->outstandingBalance()) }}</td>
              <td><span class="pill {{ $invoice->status === 'paid' ? 'success' : ($invoice->status === 'partially_paid' ? 'warning' : 'dangerpill') }}">{{ str_replace('_',' ', ucfirst($invoice->status)) }}</span></td>
              <td><a class="btn sm" href="{{ route('business.invoices.edit', $invoice) }}">Edit</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div style="padding:12px 16px">{{ $invoices->links() }}</div>
  </div>
</section>
@endsection