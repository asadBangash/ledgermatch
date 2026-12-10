<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\BusinessReminderSetting;
use App\Models\BusinessSmtpConfig;
use App\Services\AuditLogService;
use App\Services\BusinessSmtpResolver;
use App\Services\SmtpTransportService;
use Illuminate\Http\Request;

class BusinessSmtpController extends Controller
{
    public function show(BusinessSmtpResolver $resolver)
    {
        $businessId = auth()->user()->business_id;
        $smtp = BusinessSmtpConfig::query()->firstOrCreate(['business_id' => $businessId]);
        $reminderSettings = BusinessReminderSetting::forBusiness($businessId);
        $platform = $resolver->platformSummary();

        return view('business.review.smtp', compact('smtp', 'reminderSettings', 'platform') + [
            'activeView' => 'settings',
            'pageTitle' => 'Email / SMTP configuration',
        ]);
    }

    public function update(Request $request, AuditLogService $audit)
    {
        $businessId = auth()->user()->business_id;
        $smtp = BusinessSmtpConfig::query()->firstOrCreate(['business_id' => $businessId]);

        $data = $request->validate([
            'host' => ['nullable', 'string', 'max:180'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['nullable', 'in:tls,ssl,none'],
            'username' => ['nullable', 'string', 'max:180'],
            'password' => ['nullable', 'string', 'max:255'],
            'from_email' => ['nullable', 'email', 'max:180'],
            'from_name' => ['nullable', 'string', 'max:120'],
            'smtp_mode' => ['required', 'in:platform,custom'],
        ]);

        BusinessReminderSetting::forBusiness($businessId)->update(['smtp_mode' => $data['smtp_mode']]);

        $update = collect($data)->except(['password', 'smtp_mode'])->filter(fn ($v) => $v !== null)->all();
        if ($request->filled('password')) {
            $update['password'] = $request->input('password');
        }
        $smtp->fill($update)->save();

        $audit->log('Email / SMTP', 'Updated business SMTP configuration', auth()->user(), $businessId);

        return back()->with('status', 'SMTP settings saved.');
    }

    public function testConnection(Request $request, SmtpTransportService $transport)
    {
        $config = $this->buildConfigFromRequest($request);
        if (blank($config['password'])) {
            return back()->with('error', 'No SMTP password on file. Enter your password (Gmail: use a 16-character App Password), save settings, then test again.');
        }
        $result = $transport->testConnection($config);
        $this->persistTestResult($config, $result['ok'], connection: true);

        return back()->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    public function sendTestEmail(Request $request, SmtpTransportService $transport)
    {
        $data = $request->validate(['test_email' => ['required', 'email']]);
        $config = $this->buildConfigFromRequest($request);
        $result = $transport->sendTestEmail($config, $data['test_email']);
        $this->persistTestResult($config, $result['ok'], connection: false);

        return back()->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    private function buildConfigFromRequest(Request $request): array
    {
        $businessId = auth()->user()->business_id;
        $smtp = BusinessSmtpConfig::query()->firstOrCreate(['business_id' => $businessId]);
        $password = $request->filled('password') ? $request->input('password') : $smtp->getDecryptedPassword();

        return [
            'host' => $request->input('host', $smtp->host),
            'port' => (int) $request->input('port', $smtp->port ?? 587),
            'encryption' => $request->input('encryption', $smtp->encryption ?? 'tls'),
            'username' => $request->input('username', $smtp->username),
            'password' => $password,
            'from_email' => $request->input('from_email', $smtp->from_email),
            'from_name' => $request->input('from_name', $smtp->from_name),
        ];
    }

    private function persistTestResult(array $config, bool $ok, bool $connection): void
    {
        $smtp = BusinessSmtpConfig::query()->firstOrCreate(['business_id' => auth()->user()->business_id]);
        if ($connection) {
            $smtp->update([
                'last_connection_test_at' => now(),
                'last_connection_test_ok' => $ok,
            ]);
        } else {
            $smtp->update([
                'last_test_email_at' => now(),
                'last_test_email_ok' => $ok,
            ]);
        }
    }
}