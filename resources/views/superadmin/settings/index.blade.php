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
        <h3>Email &amp; notification gateway (UI Config)</h3>
        <div class="formgrid">
          <div class="formgroup"><label>SMTP Host</label><input class="field" name="smtp_host" value="{{ $settings['smtp_host'] }}"></div>
          <div class="formgroup"><label>SMTP Port</label><input class="field" type="number" name="smtp_port" value="{{ $settings['smtp_port'] }}"></div>
          <div class="formgroup"><label>Sender Email</label><input class="field" name="smtp_sender" value="{{ $settings['smtp_sender'] }}"></div>
          <div class="formgroup"><label>Encryption</label><select class="field" name="smtp_encryption"><option @selected($settings['smtp_encryption']==='TLS')>TLS</option><option @selected($settings['smtp_encryption']==='SSL')>SSL</option></select></div>
        </div>
      </div>

      <div id="admTabNotifications" class="hidden">
        <h3>Platform alert defaults</h3>
        <div class="switch-row"><div><b>New business signup alerts</b><div class="muted small">Notify Super Admin when a distributor registers</div></div><input type="checkbox" name="alert_signup" @checked($settings['alert_signup']==='1')></div>
        <div class="switch-row"><div><b>Subscription expiry warnings</b><div class="muted small">Alert 7 days before plan renewal</div></div><input type="checkbox" name="alert_expiry" @checked($settings['alert_expiry']==='1')></div>
        <div class="switch-row"><div><b>High dispute rate flag</b><div class="muted small">Highlight workspaces with elevated claim disputes</div></div><input type="checkbox" name="alert_disputes" @checked($settings['alert_disputes']==='1')></div>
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
</section>
@endsection