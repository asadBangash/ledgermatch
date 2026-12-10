<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>LedgerMatch — Retailer Portal</title>
<link rel="stylesheet" href="{{ asset('css/ledgermatch.css') }}">
</head>
<body>
@php $retailer = auth('retailer')->user(); $business = $retailer->business; @endphp
<div class="app">
  <aside class="sidebar" style="min-width:240px">
    <div class="brand">
      <div class="logo">R</div>
      <div><strong>Retailer Portal</strong><small>{{ $business->name }}</small></div>
    </div>
    <nav class="nav">
      <a href="{{ route('retailer.dashboard') }}" class="nav-btn active"><span class="ico">▦</span>My ledger</a>
    </nav>
    <div class="sidebar-foot"><div>{{ $retailer->name }}</div></div>
  </aside>
  <main class="main">
    <header class="topbar">
      <div>
        <div class="crumb">Retailer / {{ $retailer->reference_code }}</div>
        <h2>Account history</h2>
      </div>
      <div class="top-actions">
        <span class="pill info">{{ $retailer->name }}</span>
        <form method="POST" action="{{ route('retailer.logout') }}">@csrf
          <button class="btn danger sm" type="submit">Logout</button>
        </form>
      </div>
    </header>
    @if (session('status'))<div class="notice ok">{{ session('status') }}</div>@endif
    @yield('content')
  </main>
</div>
</body>
</html>