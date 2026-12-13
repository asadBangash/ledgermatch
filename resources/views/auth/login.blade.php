@extends('layouts.auth')

@section('title', 'Sign In')
@section('hero_title'){!! 'Know what’s paid.<br><span style="color:#65d5dc">Own what’s outstanding.</span>' !!}@endsection
@section('hero_desc')Invoice and payment reconciliation built for wholesalers and distributors. Sign in with the account you created at registration, or open Super Admin to manage platform tenants.@endsection

@section('content')
<div class="authbox" id="loginBox">
  <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px">
    <div class="logo" style="margin:0">L</div>
    <a href="{{ route('superadmin.login') }}" class="pill purplepill" style="text-decoration:none">Super Admin</a>
  </div>
  <h2>Sign in to LedgerMatch</h2>
  <p>Enter the email and password for your business workspace.</p>

  @if ($errors->any())
    <div class="notice" style="margin-bottom:14px;border-color:var(--red);font-size:12px">
      {{ $errors->first() }}
    </div>
  @endif
  @if (session('status'))
    <div class="notice success" style="margin-bottom:14px;font-size:12px">{{ session('status') }}</div>
  @endif

  <form method="POST" action="{{ route('login') }}">
    @csrf
    <div class="formgroup">
      <label>Business email</label>
      <input class="field" name="email" type="email" placeholder="you@business.com" value="{{ old('email') }}" required autofocus>
    </div>
    <div class="formgroup">
      <label>Password</label>
      <input class="field" name="password" type="password" placeholder="Enter password" required>
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;font-size:11.5px;margin:6px 0 16px">
      <label style="display:flex;align-items:center;gap:6px;cursor:pointer"><input type="checkbox" name="remember"> Remember me</label>
      <span class="link muted">Forgot password?</span>
    </div>
    <button type="submit" class="btn dark" style="width:100%;justify-content:center">Sign in →</button>
  </form>

  <div class="authswitch">
    New wholesaler or distributor? <a class="link" href="{{ route('register') }}">Create a business account</a><br>
    Retailer shop account? <a class="link" href="{{ route('retailer.login') }}">Retailer portal login</a>
  </div>
</div>
@endsection