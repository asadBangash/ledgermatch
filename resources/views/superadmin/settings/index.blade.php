@extends('layouts.superadmin')
@section('content')
<section id="adminSettings" class="view active">
  <div class="welcome"><div><h1>Platform Settings</h1><p>Global application configuration, mail delivery, notifications, and security policies.</p></div></div>
  <form method="POST" action="{{ route('superadmin.settings.update') }}">
    @csrf
    <div class="subtabs">
      <button type="button" class="subtab admin-sub active" onclick="switchAdminSettingsTab('general', this)">General</button>
      <button type="button" class="subtab admin-sub" onclick="switchAdminSettingsTab('email', this)">Email / SMTP</button>
      <button type="button" class="subtab admin-sub" onclick="switchAdminSettingsTab('notifications', this)">Notifications</button>
      <button type="button" class="subtab admin-sub" onclick="switchAdminSettingsTab('billing', this)">Subscription billing</button>
      <button type="button" class="subtab admin-sub" onclick="switchAdminSettingsTab('security', this)">Security</button>
    </div>

    <div class="card" style="max-width:860px">
      <div id="admTabGeneral">
        <h3>General platform configuration</h3>
        <div class="formgrid">
          <div class="formgroup"><label>Platform name</label><input class="field" name="platform_name" value="{{ $settings['platform_name'] }}"></div>
          <div class="formgroup"><label>Default currency</label><input class="field" value="PKR (Pakistani Rupee)" disabled></div>
          <div class="formgroup"><label>Default trial days</label><input class="field" type="number" name="trial_days" value="{{ $settings['trial_days'] }}"></div>
          <div class="formgroup"><label>Global bank statement max size (MB)</label><input class="field" type="number" name="bank_upload_max_mb" value="{{ $settings['bank_upload_max_mb'] }}"></div>
        </div>
      </div>

      <div id="admTabEmail" class="hidden">
        <h3>Email / SMTP configuration</h3>
        <p class="muted small">Default SMTP for businesses that choose &quot;Use Super Admin SMTP&quot;. Passwords are stored encrypted and never shown.</p>
      </div>

      <div id="admTabNotifications" class="hidden">
        <h3>Platform alert defaults</h3>
        <div class="switch-row"><div><b>New business signup alerts</b><div class="muted small">Notify Super Admin when a distributor registers</div></div><input type="checkbox" name="alert_signup" @checked($settings['alert_signup']==='1')></div>
        <div class="switch-row"><div><b>Subscription expiry warnings</b><div class="muted small">Alert 7 days before plan renewal</div></div><input type="checkbox" name="alert_expiry" @checked($settings['alert_expiry']==='1')></div>
        <div class="switch-row"><div><b>Elevated claim activity flag</b><div class="muted small">Highlight workspaces with unusual confirmation or claim patterns</div></div><input type="checkbox" name="alert_elevated_claims" @checked($settings['alert_elevated_claims']==='1')></div>
      </div>

      <div id="admTabBilling" class="hidden">
        <h3>Stripe subscription payments</h3>
        <p class="muted small">Businesses pay for plans via Stripe Checkout. Create recurring Prices in your Stripe Dashboard, then link each plan under <a href="{{ route('superadmin.plans.index') }}">Plans &amp; Subscriptions</a> using the Stripe Price ID (<code>price_…</code>).</p>
      </div>

      <div id="admTabSecurity" class="hidden">
        <h3>Platform security policies</h3>
        <div class="switch-row"><div><b>Enforce Super Admin 2FA / OTP</b><div class="muted small">Require verification code on admin sign-in</div></div><input type="checkbox" name="enforce_admin_2fa" @checked($settings['enforce_admin_2fa']==='1')></div>
        <div class="switch-row"><div><b>Strict tenant data isolation</b><div class="muted small">Scope business queries exclusively to owner's tenant ID</div></div><input type="checkbox" name="tenant_isolation" @checked($settings['tenant_isolation']==='1')></div>
        <div class="formgroup" style="margin-top:12px;max-width:260px"><label>Session idle timeout (minutes)</label><input class="field" type="number" name="session_idle" value="{{ $settings['session_idle'] }}"></div>
      </div>

      <div class="formactions">
        <button type="submit" class="btn purple">Save platform settings</button>
      </div>
    </div>
  </form>

  <div class="card hidden" style="max-width:860px;margin-top:16px" id="admStripeCard">
    <h3>Stripe API credentials</h3>
    <p class="muted small">Webhook endpoint: <code>{{ url('/stripe/webhook') }}</code> — add this URL in Stripe → Developers → Webhooks and subscribe to <code>checkout.session.completed</code>, <code>customer.subscription.updated</code>, and <code>customer.subscription.deleted</code>.</p>
    <form method="POST" action="{{ route('superadmin.settings.stripe.update') }}">@csrf
      <div class="switch-row"><div><b>Enable Stripe checkout for businesses</b><div class="muted small">When off, owners cannot pay online (manual renewal only)</div></div>
        <input type="checkbox" name="payments_enabled" @checked($platformStripe->payments_enabled)></div>
      <div class="switch-row"><div><b>Test mode</b><div class="muted small">Use test API keys (pk_test_ / sk_test_)</div></div>
        <input type="checkbox" name="test_mode" @checked($platformStripe->test_mode)></div>
      <div class="formgrid" style="margin-top:12px">
        <div class="formgroup full"><label>Publishable key</label><input class="field" name="publishable_key" value="{{ $platformStripe->publishable_key }}" placeholder="pk_test_… or pk_live_…"></div>
        <div class="formgroup full"><label>Secret key</label><input class="field" type="password" name="secret_key" placeholder="Leave blank to keep existing"></div>
        <div class="formgroup full"><label>Webhook signing secret</label><input class="field" type="password" name="webhook_secret" placeholder="whsec_… (leave blank to keep existing)"></div>
      </div>
      @if($platformStripe->last_connection_test_at)
        <p class="muted small">Last API test: {{ $platformStripe->last_connection_test_at->format('d M Y H:i') }} — {{ $platformStripe->last_connection_test_ok ? 'Success' : 'Failed' }}</p>
      @endif
      <div class="formactions"><button type="submit" class="btn purple">Save Stripe settings</button></div>
    </form>
    <form method="POST" action="{{ route('superadmin.settings.stripe.test-connection') }}" style="margin-top:10px">@csrf
      <button class="btn sm" type="submit">Test Stripe connection</button>
    </form>
  </div>

  <div class="card hidden" style="max-width:860px;margin-top:16px" id="admSmtpCard">
    <h3>Platform SMTP credentials</h3>
    <form method="POST" action="{{ route('superadmin.settings.smtp.update') }}">@csrf
      <div class="formgrid">
        <div class="formgroup"><label>SMTP Host</label><input class="field" name="host" value="{{ $platformSmtp->host }}" required></div>
        <div class="formgroup"><label>SMTP Port</label><input class="field" type="number" name="port" value="{{ $platformSmtp->port ?? 587 }}" required></div>
        <div class="formgroup"><label>Encryption</label>
          <select class="field" name="encryption" required>
            @foreach (['tls'=>'TLS','ssl'=>'SSL','none'=>'None'] as $val=>$label)
              <option value="{{ $val }}" @selected(($platformSmtp->encryption ?? 'tls')===$val)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="formgroup"><label>Username</label><input class="field" name="username" value="{{ $platformSmtp->username }}"></div>
        <div class="formgroup"><label>Password</label><input class="field" type="password" name="password" placeholder="Leave blank to keep existing"></div>
        <div class="formgroup"><label>From email</label><input class="field" name="from_email" value="{{ $platformSmtp->from_email }}" required></div>
        <div class="formgroup"><label>From name</label><input class="field" name="from_name" value="{{ $platformSmtp->from_name }}"></div>
      </div>
      @if($platformSmtp->last_connection_test_at)
        <p class="muted small">Last connection test: {{ $platformSmtp->last_connection_test_at->format('d M Y H:i') }} — {{ $platformSmtp->last_connection_test_ok ? 'Success' : 'Failed' }}</p>
      @endif
      <div class="formactions"><button type="submit" class="btn purple">Save SMTP settings</button></div>
    </form>
    <form method="POST" action="{{ route('superadmin.settings.smtp.test-connection') }}" style="margin-top:10px">@csrf
      <button class="btn sm" type="submit">Test SMTP connection</button>
    </form>
    <form method="POST" action="{{ route('superadmin.settings.smtp.test-email') }}" class="filters" style="margin-top:8px">@csrf
      <input class="field" type="email" name="test_email" placeholder="Test recipient email" required>
      <button class="btn sm" type="submit">Send test email</button>
    </form>
  </div>
</section>
@endsection