@extends('layouts.business')
@section('content')
<section id="invoiceform" class="view active">
  <div class="welcome"><div><h1>Create invoice</h1><p>Record a new credit sale in your permanent ledger.</p></div></div>
  <div class="card" style="max-width:850px">
    <div class="notice">Invoice status and outstanding balance are computed from active allocations. Duplicate invoice numbers are skipped during imports.</div>
    <form method="POST" action="{{ route('business.invoices.store') }}">
      @csrf
      <div class="formgrid">
        <div class="formgroup">
          <label>Retailer *</label>
          <select class="field" name="retailer_id" required>
            <option value="">Select retailer</option>
            @foreach ($retailers as $retailer)
              <option value="{{ $retailer->id }}">{{ $retailer->name }} · {{ $retailer->reference_code }}</option>
            @endforeach
          </select>
        </div>
        <div class="formgroup"><label>Invoice number</label><input class="field" name="invoice_number" value="{{ $nextNumber }}" required></div>
        <div class="formgroup"><label>Invoice amount (PKR) *</label><input class="field" name="amount" placeholder="0.00" type="number" step="0.01" min="0.01" required></div>
        <div class="formgroup"><label>Issue date *</label><input class="field" name="date_issued" type="date" value="{{ now()->toDateString() }}" required></div>
        <div class="formgroup full"><div class="notice warn">Credit limit check: if current applied outstanding + this invoice exceeds the retailer's limit, show a warning before saving. Owner may still proceed. Pending/unallocated payments do not reduce applied outstanding.</div></div>
      </div>
      <div class="formactions">
        <a href="{{ route('business.invoices.index') }}" class="btn ghost">Cancel</a>
        <button type="submit" class="btn primary">Save invoice</button>
      </div>
    </form>
  </div>
</section>
@endsection