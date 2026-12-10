@extends('layouts.auth')

@section('title', 'Retailer Portal Login')
@section('hero_title'){!! 'Your ledger.<br><span style="color:#65d5dc">Clear outstanding history.</span>' !!}@endsection
@section('hero_desc')Secure retailer view of invoices and payments applied by your distributor. This portal is read-only and scoped to your shop only.@endsection

@section('content')
<div class="authbox">
  <h2>Retailer portal sign in</h2>
  <p>Use the email or reference code your distributor enabled for portal access.</p>
  <form method="POST" action="{{ route('retailer.login') }}">@csrf
    <div class="formgroup"><label>Email or reference code</label><input class="field" name="login" value="{{ old('login', 'AT-045') }}" required></div>
    <div class="formgroup"><label>Portal password</label><input class="field" type="password" name="password" required></div>
    <button type="submit" class="btn primary" style="width:100%;justify-content:center">Sign in →</button>
  </form>
  <form method="POST" action="{{ route('retailer.login.demo') }}" style="margin-top:10px">@csrf
    <button type="submit" class="btn ghost sm" style="width:100%;justify-content:center">⚡ Demo retailer login</button>
  </form>
  <div class="authswitch"><a class="link" href="{{ route('login') }}">← Business owner login</a></div>
</div>
@endsection