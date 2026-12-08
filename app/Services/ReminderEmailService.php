<?php

namespace App\Services;

use App\Jobs\SendReminderEmailJob;
use App\Models\Business;
use App\Models\BusinessReminderSetting;
use App\Models\CollectionReminder;
use App\Models\Invoice;
use App\Support\Money;
use Illuminate\Support\Carbon;

class ReminderEmailService
{
    public function __construct(
        private CollectionReminderService $reminders,
        private BusinessSmtpResolver $smtpResolver,
    ) {}

    public function eligibleInvoices(int $businessId): \Illuminate\Support\Collection
    {
        $settings = BusinessReminderSetting::forBusiness($businessId);

        return $this->reminders->overdueInvoices($businessId, $settings->overdue_threshold_days)
            ->filter(fn (Invoice $invoice) => bccomp($invoice->outstandingBalance(), '0', 2) > 0)
            ->filter(fn (Invoice $invoice) => ! $this->isInCooldown($businessId, $invoice->id, $settings->cooldown_days));
    }

    public function queueManualReminder(Invoice $invoice, Business $business): CollectionReminder
    {
        $settings = BusinessReminderSetting::forBusiness($business->id);
        $reminder = $this->createPendingReminder($invoice, $settings, 'manual');
        SendReminderEmailJob::dispatch($reminder->id);

        return $reminder;
    }

    public function processAutomaticForBusiness(Business $business): int
    {
        $settings = BusinessReminderSetting::forBusiness($business->id);
        if (! $settings->auto_reminders_enabled) {
            return 0;
        }

        $queued = 0;
        foreach ($this->eligibleInvoices($business->id) as $invoice) {
            $reminder = $this->createPendingReminder($invoice, $settings, 'automatic');
            SendReminderEmailJob::dispatch($reminder->id);
            $queued++;
        }

        $settings->update(['last_scheduler_run_at' => now()]);

        return $queued;
    }

    public function sendReminder(CollectionReminder $reminder): void
    {
        $reminder->load(['invoice.retailer', 'business']);
        $invoice = $reminder->invoice;
        $business = Business::query()->find($reminder->business_id);
        $retailer = $invoice->retailer;
        $settings = BusinessReminderSetting::forBusiness($reminder->business_id);

        $reminder->increment('attempts');
        $reminder->update(['last_attempt_at' => now(), 'email_status' => 'pending']);

        if ($reminder->trigger_type === 'automatic' && ! $settings->auto_reminders_enabled) {
            $this->markSkipped($reminder, 'Automatic reminders are disabled.');

            return;
        }

        $email = $retailer->email;
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->markSkipped($reminder, 'Retailer does not have a valid email address.');

            return;
        }

        $resolved = $this->smtpResolver->registerMailerForBusiness($business);
        if (! $resolved['ok']) {
            $this->markFailed($reminder, $resolved['message'] ?? 'SMTP not available.');

            return;
        }

        $subject = $this->renderTemplate($settings->email_subject, $business, $retailer, $invoice, $settings);
        $body = $this->renderTemplate(
            $settings->email_body_template ?: BusinessReminderSetting::DEFAULT_TEMPLATE,
            $business,
            $retailer,
            $invoice,
            $settings,
        );

        try {
            app(SmtpTransportService::class)->sendUsingMailer($resolved['mailer'], $email, $subject, $body);
            $reminder->update([
                'email_status' => 'sent',
                'recipient_email' => $email,
                'subject' => $subject,
                'message' => $body,
                'failure_reason' => null,
                'sent_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $this->markFailed($reminder, 'Email delivery failed.');
        }
    }

    public function retryFailed(int $businessId): int
    {
        $count = 0;
        CollectionReminder::query()
            ->where('business_id', $businessId)
            ->where('email_status', 'failed')
            ->where('attempts', '<', 5)
            ->latest('id')
            ->limit(25)
            ->get()
            ->each(function (CollectionReminder $reminder) use (&$count) {
                SendReminderEmailJob::dispatch($reminder->id);
                $count++;
            });

        return $count;
    }

    private function createPendingReminder(Invoice $invoice, BusinessReminderSetting $settings, string $trigger): CollectionReminder
    {
        $business = $invoice->business ?? Business::query()->find($invoice->business_id);
        $retailer = $invoice->retailer;
        $subject = $this->renderTemplate($settings->email_subject, $business, $retailer, $invoice, $settings);
        $body = $this->renderTemplate(
            $settings->email_body_template ?: BusinessReminderSetting::DEFAULT_TEMPLATE,
            $business,
            $retailer,
            $invoice,
            $settings,
        );

        return CollectionReminder::query()->create([
            'business_id' => $invoice->business_id,
            'retailer_id' => $retailer->id,
            'invoice_id' => $invoice->id,
            'language' => 'English',
            'tone' => 'standard',
            'message' => $body,
            'subject' => $subject,
            'email_status' => 'pending',
            'trigger_type' => $trigger,
            'drafted_at' => now(),
        ]);
    }

    private function isInCooldown(int $businessId, int $invoiceId, int $cooldownDays): bool
    {
        return CollectionReminder::query()
            ->where('business_id', $businessId)
            ->where('invoice_id', $invoiceId)
            ->where('email_status', 'sent')
            ->where('sent_at', '>=', now()->subDays($cooldownDays))
            ->exists();
    }

    private function markSkipped(CollectionReminder $reminder, string $reason): void
    {
        $reminder->update([
            'email_status' => 'skipped',
            'failure_reason' => $reason,
        ]);
    }

    private function markFailed(CollectionReminder $reminder, string $reason): void
    {
        $reminder->update([
            'email_status' => 'failed',
            'failure_reason' => $reason,
        ]);
    }

    private function renderTemplate(
        string $template,
        Business $business,
        $retailer,
        Invoice $invoice,
        BusinessReminderSetting $settings,
    ): string {
        $due = $invoice->due_date ?? $invoice->date_issued->copy()->addDays(30);
        $instructions = trim((string) $settings->payment_instructions);

        $replacements = [
            '{{business_name}}' => $business->name,
            '{{business_phone}}' => $business->phone ?? '',
            '{{business_email}}' => $business->email,
            '{{retailer_name}}' => $retailer->name,
            '{{invoice_number}}' => $invoice->invoice_number,
            '{{invoice_date}}' => $invoice->date_issued->format('d M Y'),
            '{{due_date}}' => Carbon::parse($due)->format('d M Y'),
            '{{outstanding_amount}}' => Money::pkr($invoice->outstandingBalance()),
            '{{payment_instructions}}' => $instructions !== '' ? "Payment instructions:\n{$instructions}" : '',
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $template);
    }
}