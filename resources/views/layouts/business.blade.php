<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>LedgerMatch — @yield('title', 'Business Workspace')</title>
<link rel="stylesheet" href="{{ asset('css/ledgermatch.css') }}">
</head>
<body>
@php
    $business = auth()->user()->business;
    $initials = collect(explode(' ', auth()->user()->name))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('');
    $nav = config('ledgermatch.business_nav');
@endphp
<div id="workspace" class="app">
  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <div class="logo">L</div>
      <div>
        <strong>LedgerMatch</strong>
        <small id="sideBizBadge">BUSINESS WORKSPACE</small>
      </div>
    </div>
    <nav class="nav" id="ownerNav">
      @php $currentGroup = null; @endphp
      @foreach ($nav as $item)
        @if ($item['group'] && $item['group'] !== $currentGroup)
          @php $currentGroup = $item['group']; @endphp
          <div class="navlabel">{{ $item['group'] }}</div>
        @endif
        <a href="{{ route($item['route']) }}" class="nav-btn {{ ($activeView ?? '') === $item['view'] ? 'active' : '' }}">
          <span class="ico">{{ $item['icon'] }}</span>{{ $item['label'] }}
        </a>
      @endforeach
    </nav>
    <div class="sidebar-foot">
      <div id="sideTenantInfo">Tenant: {{ $business->name }} · Isolated Ledger</div>
      <div class="small" style="margin-top:4px;color:#7186aa">Live workspace · {{ $business->city ?? 'PK' }}</div>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <div style="display:flex;align-items:center;gap:12px">
        <button type="button" class="btn mobilemenu" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
        <div>
          <div class="crumb">Business Workspace / <span id="crumb">{{ $pageTitle ?? 'Overview' }}</span></div>
          <h2 id="pageTitle">{{ $pageTitle ?? 'Dashboard' }}</h2>
        </div>
      </div>
      <div class="top-actions">
        <span class="pill info" id="tenantPill">{{ $business->name }}</span>
        <input class="search" id="globalSearchInput" placeholder="⌕  Jump to screen or search..." oninput="globalSearchNav(this.value)">
        @include('partials.notification-bell', ['recipientType' => 'user', 'recipientId' => auth()->id()])
        <button type="button" class="btn ghost sm" onclick="toast('Ledger isolation active: only your business records are shown.')">⛨ Isolated</button>
        <form method="POST" action="{{ route('logout') }}" style="display:inline">@csrf
          <button type="submit" class="btn danger sm">Logout</button>
        </form>
        <div class="avatar" id="ownerAvatar">{{ $initials }}</div>
      </div>
    </header>

    @if (session('status'))
      <div class="notice ok">{{ session('status') }}</div>
    @endif
    @if (session('error'))
      <div class="notice warn">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
      <div class="notice warn">{{ $errors->first() }}</div>
    @endif

    @yield('content')
  </main>
</div>

@include('partials.modal-toast')
<script src="{{ asset('js/ledgermatch-ui.js') }}"></script>
<script>
function globalSearchNav(q) {
  q = (q || '').toLowerCase().trim();
  document.querySelectorAll('#ownerNav a.nav-btn').forEach(a => {
    a.style.display = !q || a.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}
</script>
@stack('scripts')
</body>
</html>