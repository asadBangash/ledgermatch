@extends('layouts.business')
@section('content')
<section id="retailerportal" class="view active">
  <div class="welcome"><div><h1>Retailer confirmation preview</h1><p>Blind challenge page — no payment amount or date revealed.</p></div></div>
  <div class="card">
    @if ($token)
      <p>Sample link for an open held payment:</p>
      <p><a href="{{ route('confirmation.show', $token) }}">{{ route('confirmation.show', $token) }}</a></p>
    @else
      <p class="muted small">Run reconciliation to create a pending confirmation request, then revisit this screen.</p>
    @endif
  </div>
</section>
@endsection