@extends('layouts.business')
@section('content')
<section id="reminders" class="view active">
  <div class="welcome"><div><h1>Reminders</h1><p>Overdue drafts with softer wording when pending payments exist.</p></div></div>
  <div class="card" style="margin-bottom:16px">
    <h3>Overdue invoices (15+ days)</h3>
    @forelse ($overdue as $invoice)
      <form method="POST" action="{{ route('business.reminders.draft') }}" class="metricline">@csrf
        <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">
        <span>{{ $invoice->retailer->name }} · {{ $invoice->invoice_number }}</span>
        <select name="language" class="field" style="width:auto"><option>English</option><option>Urdu</option><option>Roman Urdu</option></select>
        <button class="btn sm" type="submit">Draft</button>
      </form>
    @empty
      <p class="muted small">No invoices past the overdue threshold.</p>
    @endforelse
  </div>
  <div class="card">
    <h3>Draft history</h3>
    @forelse ($drafts as $draft)
      <div class="notice" style="margin-bottom:10px">{{ $draft->message }}</div>
    @empty
      <p class="muted small">No reminder drafts yet.</p>
    @endforelse
  </div>
</section>
@endsection