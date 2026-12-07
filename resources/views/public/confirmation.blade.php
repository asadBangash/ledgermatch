<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>LedgerMatch — Payment confirmation</title>
<link rel="stylesheet" href="{{ asset('css/ledgermatch.css') }}">
</head>
<body class="public-shell" style="padding:40px 20px">
<div style="max-width:520px;margin:0 auto">
  <div class="public-brand"><div class="logo">L</div><div><strong>LedgerMatch</strong><small>SECURE CONFIRMATION</small></div></div>
  <div class="card">
    <h2 style="margin-top:0">Confirm your payment</h2>
    <p class="muted">Hello {{ $request->retailer->name }}, we received a payment we could not identify. If it was yours, enter your bank transaction ID below. No amount or date is shown on this page.</p>
    @if (session('status'))<div class="notice ok">{{ session('status') }}</div>@endif
    @if (session('error'))<div class="notice warn">{{ session('error') }}</div>@endif
    <form method="POST" action="{{ route('confirmation.submit', $request->token) }}">@csrf
      <div class="formgroup"><label>Bank transaction ID</label><input class="field" name="transaction_id" required maxlength="120"></div>
      <button class="btn primary" type="submit" style="width:100%;justify-content:center;margin-top:12px">Submit</button>
    </form>
  </div>
</div>
</body>
</html>