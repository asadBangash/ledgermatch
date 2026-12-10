@extends('layouts.auth')

@section('title', 'Sign In')
@section('hero_title'){!! 'Know what’s paid.<br><span style="color:#65d5dc">Own what’s outstanding.</span>' !!}@endsection
@section('hero_desc')Invoice and payment reconciliation built for wholesalers and distributors. Keep your business ledger clear with automated matching, credit risk visibility, or switch to Super Admin to oversee platform tenants.@endsection

@section('content')
<div class="authbox" id="loginBox">
  <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px">
    <div class="logo" style="margin:0">L</div>
    <span class="pill info">Frontend Prototype</span>
  </div>
  <h2>Sign in to LedgerMatch</h2>
  <p>Choose a quick demo workspace below or sign in with your business owner credentials.</p>

  <div class="gateway-options">
    <div class="opt-card">
      <div>
        <span class="opt-tag success">Option A · Business</span>
        <strong style="display:block;margin-top:7px;font-size:14px">Demo Business User</strong>
        <small class="muted" style="font-size:11.5px;display:block;margin-top:3px">Instant access to a sample wholesaler ledger (Peshawar).</small>
      </div>
      <form method="POST" action="{{ route('login.demo') }}">@csrf
        <button type="submit" class="btn primary sm" style="width:100%;justify-content:center">
          Demo Business User →
        </button>
      </form>
    </div>

    <div class="opt-card admin-opt">
      <div>
        <span class="opt-tag purplepill">Option B · Platform</span>
        <strong style="display:block;margin-top:7px;font-size:14px">Super Admin Login</strong>
        <small class="muted" style="font-size:11.5px;display:block;margin-top:3px">Dedicated authentication for platform businesses, plans & logs.</small>
      </div>
      <a href="{{ route('superadmin.login') }}" class="btn purple sm" style="width:100%;justify-content:center;display:inline-flex">
        Super Admin Login →
      </a>
    </div>
  </div>

  <div class="auth-divider">Or Business Owner Sign In</div>

  <form method="POST" action="{{ route('login') }}">
    @csrf
    <div class="formgroup">
      <label>Business Email or Username</label>
      <input class="field" name="email" placeholder="owner@business.com" value="{{ old('email', 'assad@rehmandist.pk') }}" required>
    </div>
    <div class="formgroup">
      <label>Password</label>
      <input class="field" name="password" type="password" placeholder="Enter password" value="" required>
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;font-size:11.5px;margin:6px 0 16px">
      <label style="display:flex;align-items:center;gap:6px;cursor:pointer"><input type="checkbox" name="remember" checked> Remember workspace</label>
      <span class="link">Forgot password?</span>
    </div>
    <button type="submit" class="btn dark" style="width:100%;justify-content:center">Sign in as Business Owner →</button>
  </form>

  <div class="authswitch">
    New wholesaler or distributor? <a class="link" href="{{ route('register') }}">Create a business account</a><br>
    Retailer shop account? <a class="link" href="{{ route('retailer.login') }}">Retailer portal login</a>
  </div>
</div>
@endsection