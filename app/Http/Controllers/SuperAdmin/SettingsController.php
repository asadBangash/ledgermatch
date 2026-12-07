<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Services\AuditLogService;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index()
    {
        return view('superadmin.settings.index', [
            'activeView' => 'adminSettings',
            'pageTitle' => 'Platform Settings',
            'settings' => [
                'platform_name' => PlatformSetting::getValue('platform_name', 'LedgerMatch'),
                'trial_days' => PlatformSetting::getValue('trial_days', '14'),
                'bank_upload_max_mb' => PlatformSetting::getValue('bank_upload_max_mb', '15'),
                'smtp_host' => PlatformSetting::getValue('smtp_host', 'smtp.ledgermatch.pk'),
                'smtp_port' => PlatformSetting::getValue('smtp_port', '587'),
                'smtp_sender' => PlatformSetting::getValue('smtp_sender', 'noreply@ledgermatch.pk'),
                'smtp_encryption' => PlatformSetting::getValue('smtp_encryption', 'TLS'),
                'alert_signup' => PlatformSetting::getValue('alert_signup', '1'),
                'alert_expiry' => PlatformSetting::getValue('alert_expiry', '1'),
                'alert_disputes' => PlatformSetting::getValue('alert_disputes', '1'),
                'enforce_admin_2fa' => PlatformSetting::getValue('enforce_admin_2fa', '1'),
                'tenant_isolation' => PlatformSetting::getValue('tenant_isolation', '1'),
                'session_idle' => PlatformSetting::getValue('session_idle', '30'),
            ],
        ]);
    }

    public function update(Request $request, AuditLogService $audit)
    {
        $data = $request->validate([
            'platform_name' => ['nullable', 'string', 'max:120'],
            'trial_days' => ['nullable', 'integer', 'min:0'],
            'bank_upload_max_mb' => ['nullable', 'integer', 'min:1'],
            'smtp_host' => ['nullable', 'string', 'max:180'],
            'smtp_port' => ['nullable', 'integer'],
            'smtp_sender' => ['nullable', 'email'],
            'smtp_encryption' => ['nullable', 'string', 'max:10'],
            'session_idle' => ['nullable', 'integer', 'min:5'],
        ]);

        foreach ($data as $key => $value) {
            if ($value !== null) {
                PlatformSetting::setValue($key, (string) $value);
            }
        }

        foreach (['alert_signup', 'alert_expiry', 'alert_disputes', 'enforce_admin_2fa', 'tenant_isolation'] as $toggle) {
            PlatformSetting::setValue($toggle, $request->has($toggle) ? '1' : '0');
        }

        $audit->log(
            'Platform Settings',
            'Saved platform-wide configuration settings',
            auth('superadmin')->user(),
            actorLabel: 'Super Admin',
        );

        return back()->with('status', 'Platform settings saved.');
    }
}