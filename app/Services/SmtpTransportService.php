<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;

class SmtpTransportService
{
    /**
     * @return array{ok: bool, message: string}
     */
    public function testConnection(array $config): array
    {
        try {
            $transport = $this->buildTransport($config);
            if (method_exists($transport, 'start')) {
                $transport->start();
                if (method_exists($transport, 'stop')) {
                    $transport->stop();
                }
            }

            return ['ok' => true, 'message' => 'SMTP connection and authentication succeeded.'];
        } catch (TransportExceptionInterface $e) {
            return ['ok' => false, 'message' => 'SMTP connection failed: '.$this->safeMessage($e->getMessage())];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'SMTP test failed: '.$this->safeMessage($e->getMessage())];
        }
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function sendTestEmail(array $config, string $to): array
    {
        try {
            $mailer = new Mailer($this->buildTransport($config));
            $fromEmail = $config['from_email'] ?? $config['username'] ?? 'no-reply@localhost';
            $fromName = $config['from_name'] ?? 'LedgerMatch';

            $email = (new Email())
                ->from(sprintf('%s <%s>', $fromName, $fromEmail))
                ->to($to)
                ->subject('LedgerMatch SMTP test')
                ->text('This is a test email from LedgerMatch. SMTP configuration is working correctly.');

            $mailer->send($email);

            return ['ok' => true, 'message' => 'Test email sent to '.$to.'.'];
        } catch (TransportExceptionInterface $e) {
            return ['ok' => false, 'message' => 'Failed to send test email: '.$this->safeMessage($e->getMessage())];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Failed to send test email: '.$this->safeMessage($e->getMessage())];
        }
    }

    /**
     * Configure a temporary named mailer for one send operation.
     */
    public function registerBusinessMailer(int $mailerKey, array $config): string
    {
        $name = 'ledgermatch_'.$mailerKey;
        $encryption = $this->normalizeEncryption($config['encryption'] ?? null);

        config([
            "mail.mailers.{$name}" => [
                'transport' => 'smtp',
                'host' => $config['host'],
                'port' => (int) $config['port'],
                'encryption' => $encryption,
                'username' => $config['username'] ?? null,
                'password' => $config['password'] ?? null,
                'timeout' => null,
            ],
            "mail.from" => [
                'address' => $config['from_email'],
                'name' => $config['from_name'] ?? 'LedgerMatch',
            ],
        ]);

        return $name;
    }

    public function sendUsingMailer(string $mailerName, string $to, string $subject, string $body): void
    {
        Mail::mailer($mailerName)->raw($body, function ($message) use ($to, $subject) {
            $message->to($to)->subject($subject);
        });
    }

    private function buildTransport(array $config)
    {
        $host = $config['host'] ?? '';
        $port = (int) ($config['port'] ?? 587);
        $user = urlencode((string) ($config['username'] ?? ''));
        $pass = urlencode((string) ($config['password'] ?? ''));
        $encryption = $this->normalizeEncryption($config['encryption'] ?? 'tls');

        $auth = ($user !== '' || $pass !== '') ? "{$user}:{$pass}@" : '';
        $query = $encryption ? '?encryption='.$encryption : '';

        return Transport::fromDsn("smtp://{$auth}{$host}:{$port}{$query}");
    }

    private function normalizeEncryption(?string $encryption): ?string
    {
        return match (strtolower((string) $encryption)) {
            'ssl' => 'ssl',
            'tls' => 'tls',
            'none', '' => null,
            default => 'tls',
        };
    }

    private function safeMessage(string $message): string
    {
        return preg_replace('/\S+@\S+:\S+/', '[credentials hidden]', $message) ?? $message;
    }
}