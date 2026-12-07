@extends('layouts.auth')

@section('title', 'Super Admin Login')
@section('hero_class', 'admin-hero')
@section('logo_class', 'admin-logo')
@section('logo_text', 'SA')
@section('hero_title'){!! 'Platform oversight.<br><span style="color:#a5b4fc">Clean tenant governance.</span>' !!}@endsection
@section('hero_desc')Super Admin portal for managing registered businesses, subscriptions, user access, and platform audit logs—separate from individual business ledgers.@endsection

@section('content')
<div class="authbox" id="adminLoginBox">
  <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px">
    <div class="logo admin-logo" style="margin:0">SA</div>
    <span class="pill purplepill">Platform Administration</span>
  </div>
  <h2>Super Admin Login</h2>
  <p>Authenticate to the separate LedgerMatch Super Admin portal. Business ledger access is intentionally separated.</p>

  <form method="POST" action="{{ route('superadmin.login') }}">
    @csrf
    <div class="formgroup">
      <label>Super Admin Email or Handle</label>
      <input class="field" name="email" value="{{ old('email', 'superadmin@ledgermatch.pk') }}" required>
    </div>
    <div class="formgroup">
      <label>Security Passcode / Password</label>
      <input class="field" name="password" type="password" required>
    </div>
    <div class="formgroup">
      <label>MFA Verification Code (Simulated)</label>
      <input class="field" name="otp" maxlength="6" required>
    </div>
    <button type="submit" class="btn purple" style="width:100%;justify-content:center;margin-top:6px">
      Enter Super Admin Portal →
    </button>
  </form>

  <form method="POST" action="{{ route('superadmin.login.demo') }}" style="margin-top:10px">@csrf
    <button type="submit" class="btn ghost sm" style="width:100%;justify-content:center">
      ⚡ Quick Demo Super Admin Sign-In
    </button>
  </form>

  <div class="authswitch">
    <a class="link" href="{{ route('login') }}">← Back to main login options</a>
  </div>
</div>
@endsection