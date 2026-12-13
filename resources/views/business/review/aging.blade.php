@extends('layouts.business')
@section('content')
<section id="aging" class="view active">
  <div class="welcome"><div><h1>Outstanding & aging</h1><p>Applied allocations only — excludes pending and unallocated payments.</p></div></div>
  <div class="card tablecard"><div class="table-wrap"><table>
    <thead><tr><th>Invoice</th><th>Retailer</th><th>Due</th><th>Outstanding</th></tr></thead>
    <tbody>
      @foreach ($invoices as $invoice)
        <tr>
          <td>{{ $invoice->invoice_number }}</td>
          <td>{{ $invoice->retailer->name }}</td>
          <td>{{ ($invoice->due_date ?? $invoice->date_issued)->format('d M Y') }}</td>
          <td class="amount">{{ \App\Support\Money::pkr($invoice->outstandingBalance()) }}</td>
        </tr>
      @endforeach
    </tbody>
  </table></div></div>
</section>
@endsection