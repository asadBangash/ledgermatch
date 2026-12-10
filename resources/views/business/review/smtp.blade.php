@extends('layouts.business')
@section('content')
<section id="settings" class="view active">
  <div class="welcome"><div><h1>Email / SMTP configuration</h1><p>Choose platform SMTP or configure your own credentials for reminder emails.</p></div></div>

  <div class="card" style="margin-bottom:16px;max-width:860px">
    <h3>Delivery mode</h3>
    <p class="muted small">Platform SMTP: {{ $platform['configured'] ? 'configured' : 'not configured' }}
      @if($platform['from_email']) · From {{ $platform['from_name'] ?? 'LedgerMatch' }} &lt;{{ $platform['from_email'] }}&gt; @endif
    </p>
  </div>

  <div class="card" style="max-width:860px">
    <div class="notice" style="margin-bottom:14px">
      <b>Gmail / Google Workspace:</b> normal account passwords usually fail with <code>535 BadCredentials</code>.
      Enable 2-Step Verification on the Google account, create an <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">App Password</a> for “Mail”, and paste that 16-character password here (not your login password).
      Use host <code>smtp.gmail.com</code>, port <code>587</code>, encryption <code>TLS</code>, username = full email address.
    </div>
    <form method="POST" action="{{ route('business.smtp.update') }}">@csrf
      <div class="formgrid">
        <div class="formgroup full">
          <label>SMTP source for reminders</label>
          <select class="field" name="smtp_mode">
            <option value="platform" @selected($reminderSettings->smtp_mode==='platform')>Use Super Admin SMTP</option>
            <option value="custom" @selected($reminderSettings->smtp_mode==='custom')>Use My Own SMTP</option>
          </select>
        </div>
        <div class="formgroup"><label>SMTP Host</label><input class="field" name="host" value="{{ $smtp->host }}"></div>
        <div class="formgroup"><label>SMTP Port</label><input class="field" type="number" name="port" value="{{ $smtp->port ?? 587 }}"></div>
        <div class="formgroup"><label>Encryption</label>
          <select class="field" name="encryption">
            @foreach (['tls'=>'TLS','ssl'=>'SSL','none'=>'None'] as $val=>$label)
              <option value="{{ $val }}" @selected(($smtp->encryption ?? 'tls')===$val)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="formgroup"><label>Username</label><input class="field" name="username" value="{{ $smtp->username }}" autocomplete="off"></div>
        <div class="formgroup"><label>Password</label><input class="field" type="password" name="password" placeholder="Leave blank to keep existing" autocomplete="new-password"></div>
        <div class="formgroup"><label>From email</label><input class="field" name="from_email" value="{{ $smtp->from_email }}"></div>
        <div class="formgroup"><label>From name</label><input class="field" name="from_name" value="{{ $smtp->from_name }}"></div>
      </div>
      @if($smtp->last_connection_test_at)
        <p class="muted small">Last connection test: {{ $smtp->last_connection_test_at->format('d M Y H:i') }} — {{ $smtp->last_connection_test_ok ? 'OK' : 'Failed' }}</p>
      @endif
      <div class="formactions"><button class="btn primary" type="submit">Save SMTP settings</button></div>
    </form>

    <form method="POST" action="{{ route('business.smtp.test-connection') }}" style="margin-top:12px">@csrf
      <input type="hidden" name="host" value="{{ $smtp->host }}">
      <input type="hidden" name="port" value="{{ $smtp->port }}">
      <input type="hidden" name="encryption" value="{{ $smtp->encryption }}">
      <input type="hidden" name="username" value="{{ $smtp->username }}">
      <input type="hidden" name="from_email" value="{{ $smtp->from_email }}">
      <input type="hidden" name="from_name" value="{{ $smtp->from_name }}">
      <button class="btn sm" type="submit">Test SMTP connection</button>
    </form>
    <form method="POST" action="{{ route('business.smtp.test-email') }}" class="filters" style="margin-top:8px">@csrf
      <input class="field" type="email" name="test_email" placeholder="Test recipient email" required>
      <button class="btn sm" type="submit">Send test email</button>
    </form>
    <p class="muted small" style="margin-top:12px"><a href="{{ route('business.settings.index') }}">← Back to business settings</a></p>
  </div>
</section>
@endsection