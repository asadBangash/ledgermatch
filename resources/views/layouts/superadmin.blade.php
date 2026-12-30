<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>LedgerMatch — {{ $pageTitle ?? 'Super Admin' }}</title>
<link rel="stylesheet" href="{{ asset('css/ledgermatch.css') }}">
</head>
<body>
@php
    $nav = config('ledgermatch.admin_nav');
    $activeView = $activeView ?? 'adminDashboard';
    $crumb = str_replace('Super Admin ', '', $pageTitle ?? 'Dashboard');
@endphp
<div id="adminPortal" class="app">
  <aside class="sidebar admin-side" id="adminSidebar">
    <div class="brand">
      <div class="logo admin-logo">SA</div>
      <div>
        <strong>LedgerMatch</strong>
        <small>SUPER ADMIN PORTAL</small>
      </div>
    </div>
    <nav class="nav" id="adminNav">
      @php $currentGroup = null; @endphp
      @foreach ($nav as $item)
        @if ($item['group'] && $item['group'] !== $currentGroup)
          @php $currentGroup = $item['group']; @endphp
          <div class="navlabel">{{ $item['group'] }}</div>
        @endif
        <a href="{{ route($item['route']) }}" class="nav-btn {{ $activeView === $item['view'] ? 'active' : '' }}" data-admin-view="{{ $item['view'] }}">
          <span class="ico">{{ $item['icon'] }}</span>{{ $item['label'] }}
        </a>
      @endforeach
    </nav>
    <div class="sidebar-foot">
      <div>Super Admin Scope · Platform-Wide</div>
      <div class="small" style="margin-top:4px;color:#a5b4fc">Isolated from Business Ledgers</div>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <div style="display:flex;align-items:center;gap:12px">
        <button type="button" class="btn mobilemenu" onclick="document.getElementById('adminSidebar').classList.toggle('open')">☰</button>
        <div>
          <div class="crumb">Super Admin / <span id="adminCrumb">{{ $crumb }}</span></div>
          <h2 id="adminPageTitle">{{ $pageTitle ?? 'Super Admin Dashboard' }}</h2>
        </div>
      </div>
      <div class="top-actions">
        <span class="pill purplepill">Super Admin Session</span>
        @include('partials.notification-bell', ['recipientType' => 'super_admin', 'recipientId' => auth('superadmin')->id()])
        <input class="search" id="adminGlobalSearch" placeholder="⌕  Filter platform..." oninput="globalAdminSearchNav(this.value)">
        <form method="POST" action="{{ route('superadmin.logout') }}" style="display:inline">@csrf
          <button type="submit" class="btn danger sm">Logout</button>
        </form>
        <div class="avatar admin-av">SA</div>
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
<script src="{{ asset('js/superadmin.js') }}"></script>
@stack('scripts')
</body>
</html>