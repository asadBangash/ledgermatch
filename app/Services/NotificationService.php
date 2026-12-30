<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\PlatformSetting;
use App\Models\PlatformSmtpConfig;
use App\Models\SuperAdmin;
use App\Models\User;

class NotificationService
{
    public function notifyUser(User $user, string $type, string $title, string $message, ?string $link = null, ?string $dedupeKey = null): ?AppNotification
    {
        return $this->create('user', $user->id, $user->business_id, $type, $title, $message, $link, $dedupeKey, $user->email);
    }

    public function notifySuperAdmins(string $type, string $title, string $message, ?string $link = null, ?string $dedupeKey = null): void
    {
        foreach (SuperAdmin::query()->get() as $admin) {
            $this->create('super_admin', $admin->id, null, $type, $title, $message, $link, $dedupeKey ? "{$dedupeKey}:sa:{$admin->id}" : null, $admin->email);
        }
    }

    public function unreadCount(string $recipientType, int $recipientId): int
    {
        return AppNotification::query()
            ->where('recipient_type', $recipientType)
            ->where('recipient_id', $recipientId)
            ->where('is_read', false)
            ->count();
    }

    public function smtpConfigured(): bool
    {
        $smtp = PlatformSmtpConfig::current();

        return filled($smtp->host) && filled($smtp->getDecryptedPassword());
    }

    public function signupAlertEnabled(): bool
    {
        return PlatformSetting::getValue('alert_signup', '1') === '1';
    }

    private function create(
        string $recipientType,
        int $recipientId,
        ?int $businessId,
        string $type,
        string $title,
        string $message,
        ?string $link,
        ?string $dedupeKey,
        ?string $email,
    ): ?AppNotification {
        if ($dedupeKey && AppNotification::query()->where('dedupe_key', $dedupeKey)->exists()) {
            return null;
        }

        $notification = AppNotification::query()->create([
            'recipient_type' => $recipientType,
            'recipient_id' => $recipientId,
            'business_id' => $businessId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'link_url' => $link,
            'dedupe_key' => $dedupeKey,
        ]);

        if ($this->smtpConfigured() && $email) {
            try {
                $smtp = PlatformSmtpConfig::current();
                $transport = app(SmtpTransportService::class);
                $mailer = $transport->registerBusinessMailer(0, [
                    'host' => $smtp->host,
                    'port' => $smtp->port,
                    'encryption' => $smtp->encryption,
                    'username' => $smtp->username,
                    'password' => $smtp->getDecryptedPassword(),
                    'from_email' => $smtp->from_email,
                    'from_name' => $smtp->from_name ?? 'LedgerMatch',
                ]);
                $transport->sendUsingMailer($mailer, $email, $title, $message.($link ? "\n\n".$link : ''));
            } catch (\Throwable) {
                // In-app notification remains primary.
            }
        }

        return $notification;
    }
}