<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>LedgerMatch — @yield('title', 'Sign In')</title>
<link rel="stylesheet" href="{{ asset('css/ledgermatch.css') }}">
</head>
<body>
<div id="auth" class="authwrap">
  <section class="authhero @yield('hero_class')" id="authHero">
    <div>
      <div class="brand" style="padding:0">
        <div class="logo @yield('logo_class', '')">@yield('logo_text', 'L')</div>
        <div><strong>LedgerMatch</strong><small id="heroTagline">@yield('hero_tagline', 'SMART RECEIVABLES & RECONCILIATION PLATFORM')</small></div>
      </div>
      <h1 id="heroTitle">@yield('hero_title')</h1>
      <p id="heroDesc">@yield('hero_desc')</p>
      <div class="authfeatures">
        <span>✦ Intelligent 2-Tier Matching</span>
        <span>◈ Retailer Credit & Risk</span>
        <span>⛨ Isolated Business Workspaces</span>
      </div>
    </div>
  </section>
  <section class="authpanel">
    @if (session('status'))
      <div class="notice ok" style="margin-bottom:14px">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
      <div class="notice warn" style="margin-bottom:14px">{{ $errors->first() }}</div>
    @endif
    @yield('content')
  </section>
</div>
<script src="{{ asset('js/ledgermatch-ui.js') }}"></script>
@stack('scripts')
</body>
</html>