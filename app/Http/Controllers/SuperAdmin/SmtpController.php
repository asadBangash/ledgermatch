<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSmtpConfig;
use App\Services\AuditLogService;
use App\Services\SmtpTransportService;
use Illuminate\Http\Request;

class SmtpController extends Controller
{
    public function update(Request $request, AuditLogService $audit)
    {
        $data = $request->validate([
            'host' => ['required', 'string', 'max:180'],
            'port' => ['required', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['required', 'in:tls,ssl,none'],
            'username' => ['nullable', 'string', 'max:180'],
            'password' => ['nullable', 'string', 'max:255'],
            'from_email' => ['required', 'email', 'max:180'],
            'from_name' => ['nullable', 'string', 'max:120'],
        ]);

        $smtp = PlatformSmtpConfig::current();
        $payload = collect($data)->except('password')->all();
        if ($request->filled('password')) {
            $payload['password'] = $request->input('password');
        }
        $smtp->fill($payload)->save();

        $audit->log('Platform SMTP', 'Updated platform SMTP configuration', auth('superadmin')->user(), actorLabel: 'Super Admin');

        return back()->with('status', 'Platform SMTP settings saved.');
    }

    public function testConnection(SmtpTransportService $transport)
    {
        $smtp = PlatformSmtpConfig::current();
        $result = $transport->testConnection($this->configArray($smtp));
        $smtp->update([
            'last_connection_test_at' => now(),
            'last_connection_test_ok' => $result['ok'],
        ]);

        return back()->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    public function sendTestEmail(Request $request, SmtpTransportService $transport)
    {
        $data = $request->validate(['test_email' => ['required', 'email']]);
        $smtp = PlatformSmtpConfig::current();
        $result = $transport->sendTestEmail($this->configArray($smtp), $data['test_email']);
        $smtp->update([
            'last_test_email_at' => now(),
            'last_test_email_ok' => $result['ok'],
        ]);

        return back()->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    private function configArray(PlatformSmtpConfig $smtp): array
    {
        return [
            'host' => $smtp->host,
            'port' => $smtp->port,
            'encryption' => $smtp->encryption ?? 'tls',
            'username' => $smtp->username,
            'password' => $smtp->getDecryptedPassword(),
            'from_email' => $smtp->from_email,
            'from_name' => $smtp->from_name,
        ];
    }
}