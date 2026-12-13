@extends('layouts.auth')

@section('title', 'Register')
@section('hero_title'){!! 'Know what’s paid.<br><span style="color:#65d5dc">Own what’s outstanding.</span>' !!}@endsection
@section('hero_desc')Invoice and payment reconciliation built for wholesalers and distributors.@endsection

@section('content')
<div class="authbox" id="registerBox">
  <div class="logo" style="margin-bottom:16px">L</div>
  <h2>Create your business workspace</h2>
  <p>Register an isolated business ledger for your wholesale or distribution operations.</p>
  <form method="POST" action="{{ route('register') }}">
    @csrf
    <div class="formgrid">
      <div class="formgroup">
        <label>Owner full name *</label>
        <input class="field" name="owner_name" value="{{ old('owner_name') }}" placeholder="e.g. Tariq Mahmood" required>
      </div>
      <div class="formgroup">
        <label>Phone number *</label>
        <input class="field" name="phone" value="{{ old('phone') }}" placeholder="+92 3XX XXXXXXX" required>
      </div>
      <div class="formgroup full">
        <label>Business name *</label>
        <input class="field" name="business_name" value="{{ old('business_name') }}" placeholder="e.g. Khyber Wholesale & Distribution" required>
      </div>
      <div class="formgroup">
        <label>Email address *</label>
        <input class="field" name="email" type="email" value="{{ old('email') }}" placeholder="you@business.com" required>
      </div>
      <div class="formgroup">
        <label>City *</label>
        <select class="field" name="city" required>
          @foreach (['Peshawar','D.I. Khan','Bannu','Mardan','Other'] as $city)
            <option @selected(old('city') === $city)>{{ $city }}</option>
          @endforeach
        </select>
      </div>
      <div class="formgroup">
        <label>Password *</label>
        <input class="field" name="password" type="password" placeholder="Create password" required>
      </div>
      <div class="formgroup">
        <label>Confirm password *</label>
        <input class="field" name="password_confirmation" type="password" placeholder="Repeat password" required>
      </div>
    </div>
    <button type="submit" class="btn primary" style="width:100%;justify-content:center;margin-top:16px">Create business workspace →</button>
  </form>
  <div class="authswitch">Already registered? <a class="link" href="{{ route('login') }}">Back to login</a></div>
</div>
@endsection