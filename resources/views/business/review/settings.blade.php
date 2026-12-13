@extends('layouts.business')
@section('content')
<section id="settings" class="view active">
  <div class="welcome"><div><h1>Business settings</h1><p>Workspace profile for your isolated ledger.</p></div></div>
  <div class="card" style="max-width:700px">
    <form method="POST" action="{{ route('business.settings.update') }}">@csrf
      <div class="formgrid">
        <div class="formgroup full"><label>Business name</label><input class="field" name="name" id="setBizName" value="{{ $business->name }}"></div>
        <div class="formgroup"><label>City</label><input class="field" name="city" id="setBizCity" value="{{ $business->city }}"></div>
        <div class="formgroup"><label>Phone</label><input class="field" name="phone" value="{{ $business->phone }}"></div>
      </div>
      <div class="formactions">
        <button class="btn primary" type="submit">Save settings</button>
        <a class="btn ghost sm" href="{{ route('business.subscription.index') }}">Subscription &amp; billing</a>
        <a class="btn ghost sm" href="{{ route('business.smtp.index') }}">Email / SMTP configuration</a>
      </div>
    </form>
  </div>
</section>
@endsection