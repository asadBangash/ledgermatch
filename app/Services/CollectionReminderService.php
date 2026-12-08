<?php

namespace App\Services;

use App\Models\CollectionReminder;
use App\Models\ConfirmationRequest;
use App\Models\Invoice;
use App\Models\Payment;

class CollectionReminderService
{
    public const OVERDUE_DAYS = 15;

    public function draftForInvoice(Invoice $invoice, string $language = 'English'): CollectionReminder
    {
        $retailer = $invoice->retailer;
        $outstanding = $invoice->outstandingBalance();

        $hasHint = Payment::query()
            ->where('business_id', $invoice->business_id)
            ->where('hint_retailer_id', $retailer->id)
            ->whereIn('status', ['pending_confirmation', 'unallocated'])
            ->exists();

        $confirmation = null;
        if ($hasHint) {
            $payment = Payment::query()
                ->where('business_id', $invoice->business_id)
                ->where('hint_retailer_id', $retailer->id)
                ->where('status', 'pending_confirmation')
                ->latest('id')
                ->first();

            if ($payment) {
                $confirmation = ConfirmationRequest::query()
                    ->where('payment_id', $payment->id)
                    ->where('status', 'open')
                    ->latest('id')
                    ->first();
            }
        }

        $message = $this->composeMessage(
            $retailer->name,
            $outstanding,
            $language,
            $hasHint,
            $confirmation?->token,
        );

        return CollectionReminder::query()->create([
            'business_id' => $invoice->business_id,
            'retailer_id' => $retailer->id,
            'invoice_id' => $invoice->id,
            'language' => $language,
            'tone' => $hasHint ? 'soft_with_confirmation' : 'standard',
            'message' => $message,
            'has_pending_payment_hint' => $hasHint,
        ]);
    }

    public function overdueInvoices(int $businessId, ?int $thresholdDays = null)
    {
        $thresholdDays ??= self::OVERDUE_DAYS;

        return Invoice::query()
            ->with('retailer')
            ->where('business_id', $businessId)
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->get()
            ->filter(function (Invoice $invoice) use ($thresholdDays) {
                $due = $invoice->due_date ?? $invoice->date_issued->copy()->addDays(30);

                return now()->diffInDays($due, false) <= -$thresholdDays;
            })
            ->values();
    }

    public function overdueDays(Invoice $invoice): int
    {
        $due = $invoice->due_date ?? $invoice->date_issued->copy()->addDays(30);
        if (now()->lessThanOrEqualTo($due)) {
            return 0;
        }

        return (int) now()->diffInDays($due);
    }

    private function composeMessage(
        string $retailerName,
        string $amount,
        string $language,
        bool $hasHint,
        ?string $token,
    ): string {
        $formatted = 'Rs. '.number_format((float) $amount, 0);
        $link = $token ? url('/confirm/'.$token) : null;

        if ($language === 'Urdu') {
            if ($hasHint && $link) {
                return "السلام علیکم {$retailerName}، آپ کے کھاتے میں {$formatted} واجب الادا ہیں۔ اگر آپ نے رقم منتقل کر دی ہے تو براہ کرم تصدیقی لنک پر ٹرانزیکشن آئی ڈی درج کریں: {$link}۔ شکریہ۔";
            }

            return "السلام علیکم {$retailerName}، آپ کے کھاتے میں {$formatted} واجب الادا ہیں۔ براہ کرم ادائیگی کی تصدیق کریں۔ شکریہ۔";
        }

        if ($hasHint && $link) {
            return "Hello {$retailerName}, your account currently has an outstanding balance of {$formatted}. If you have already transferred payment, please enter your bank transaction ID via the secure confirmation link: {$link}. Thank you.";
        }

        return "Hello {$retailerName}, your account currently has an outstanding balance of {$formatted}. Please arrange payment at your earliest convenience. Thank you.";
    }
}