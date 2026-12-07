@extends('layouts.superadmin')
@section('content')
<section id="adminBusinessDetail" class="view active">
  <div class="welcome">
    <div><h1>Business Details · {{ $business->name }}</h1></div>
    <a href="{{ route('superadmin.businesses.index') }}" class="btn ghost">← Back</a>
  </div>
  <div class="card" style="max-width:720px">
    <div class="metricline"><span>Business ID</span><b>{{ $business->code }}</b></div>
    <div class="metricline"><span>Owner Name</span><b>{{ $business->owner_name }} ({{ $business->email }})</b></div>
    <div class="metricline"><span>Phone &amp; City</span><b>{{ $business->phone }} · {{ $business->city }}</b></div>
    <div class="metricline"><span>Registration Date</span><b>{{ $business->registered_at?->format('d M Y') }}</b></div>
    <div class="metricline"><span>Subscription Plan</span><b>{{ $business->plan?->name }} ({{ \App\Support\AdminDisplay::subscriptionLabel($business) }} until {{ $business->subscription_expires_at?->format('d M Y') }})</b></div>
    <div class="metricline"><span>Ledger Footprint</span><b>{{ $retailers }} Retailers · {{ $invoices }} Invoices · {{ $payments }}</b></div>
    <div class="formactions"><a href="{{ route('superadmin.businesses.index') }}" class="btn primary sm">Close</a></div>
  </div>
</section>
@endsection