@extends('layouts.business')
@section('content')
<section id="invoiceform" class="view active">
  <div class="welcome"><div><h1>Edit invoice</h1><p>Update invoice details. Amount cannot fall below allocations already applied.</p></div></div>
  <div class="card" style="max-width:850px">
    @if($hasAllocations)
      <div class="notice warn">This invoice has payment allocations — retailer cannot be changed. Increase amount only if needed; allocated total is locked.</div>
    @endif
    <form method="POST" action="{{ route('business.invoices.update', $invoice) }}">@csrf @method('PUT')
      <div class="formgrid">
        <div class="formgroup">
          <label>Retailer *</label>
          <select class="field" name="retailer_id" @disabled($hasAllocations) @if(!$hasAllocations) required @endif>
            @foreach ($retailers as $retailer)
              <option value="{{ $retailer->id }}" @selected($invoice->retailer_id===$retailer->id)>{{ $retailer->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="formgroup"><label>Invoice number</label><input class="field" name="invoice_number" value="{{ old('invoice_number', $invoice->invoice_number) }}" required></div>
        <div class="formgroup"><label>Invoice amount (PKR) *</label><input class="field" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount', $invoice->amount) }}" required></div>
        <div class="formgroup"><label>Issue date *</label><input class="field" name="date_issued" type="date" value="{{ old('date_issued', $invoice->date_issued->toDateString()) }}" required></div>
        <div class="formgroup"><label>Due date</label><input class="field" name="due_date" type="date" value="{{ old('due_date', $invoice->due_date?->toDateString()) }}"></div>
      </div>
      <div class="formactions">
        <a href="{{ route('business.invoices.index') }}" class="btn ghost">Cancel</a>
        <button type="submit" class="btn primary">Save changes</button>
      </div>
    </form>
  </div>
</section>
@endsection