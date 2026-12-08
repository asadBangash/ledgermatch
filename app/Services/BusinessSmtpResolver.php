<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessReminderSetting;
use App\Models\BusinessSmtpConfig;
use App\Models\PlatformSmtpConfig;

class BusinessSmtpResolver
{
    public function __construct(private SmtpTransportService $transport) {}

    /**
     * @return array{ok: bool, message?: string, config?: array, source?: string}
     */
    public function resolveForBusiness(Business $business): array
    {
        $settings = BusinessReminderSetting::forBusiness($business->id);

        if ($settings->smtp_mode === 'custom') {
            $smtp = BusinessSmtpConfig::query()->firstOrCreate(['business_id' => $business->id]);
            if (! $smtp->isConfigured()) {
                return ['ok' => false, 'message' => 'Business SMTP is not fully configured.'];
            }

            return [
                'ok' => true,
                'source' => 'business',
                'config' => $this->toArray($smtp),
            ];
        }

        $platform = PlatformSmtpConfig::current();
        if (! $platform->isConfigured()) {
            return ['ok' => false, 'message' => 'Platform SMTP is not configured by Super Admin.'];
        }

        return [
            'ok' => true,
            'source' => 'platform',
            'config' => $this->toArray($platform),
        ];
    }

    public function registerMailerForBusiness(Business $business): array
    {
        $resolved = $this->resolveForBusiness($business);
        if (! $resolved['ok']) {
            return $resolved;
        }

        $mailer = $this->transport->registerBusinessMailer($business->id, $resolved['config']);

        return $resolved + ['mailer' => $mailer];
    }

    public function platformSummary(): array
    {
        $platform = PlatformSmtpConfig::current();

        return [
            'configured' => $platform->isConfigured(),
            'from_email' => $platform->from_email,
            'from_name' => $platform->from_name,
            'last_connection_test_at' => $platform->last_connection_test_at,
            'last_connection_test_ok' => $platform->last_connection_test_ok,
        ];
    }

    /**
     * @param  BusinessSmtpConfig|PlatformSmtpConfig  $smtp
     */
    private function toArray($smtp): array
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