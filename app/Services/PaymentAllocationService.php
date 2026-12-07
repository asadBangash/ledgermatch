<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\SenderAlias;
use Illuminate\Support\Facades\DB;

class PaymentAllocationService
{
    public function __construct(private readonly AliasLearningService $aliasLearning) {}

    /**
     * @param  array<int, array{invoice: Invoice, amount: string}>  $targets
     */
    public function allocate(
        Payment $payment,
        array $targets,
        string $matchType,
        ?float $confidence = null,
        ?string $reasoning = null,
        bool $learnAlias = false,
    ): array {
        return DB::transaction(function () use ($payment, $targets, $matchType, $confidence, $reasoning, $learnAlias) {
            $payment->refresh();
            $remaining = $payment->unallocatedRemainder();

            $created = [];

            foreach ($targets as $target) {
                /** @var Invoice $invoice */
                $invoice = $target['invoice'];
                $amount = (string) $target['amount'];

                if (bccomp($amount, '0', 2) <= 0) {
                    continue;
                }

                if (bccomp($amount, $remaining, 2) > 0) {
                    throw new \InvalidArgumentException('Allocation exceeds available payment amount.');
                }

                if (bccomp($amount, $invoice->outstandingBalance(), 2) > 0) {
                    throw new \InvalidArgumentException('Allocation exceeds invoice outstanding balance.');
                }

                $allocation = PaymentAllocation::query()->create([
                    'payment_id' => $payment->id,
                    'invoice_id' => $invoice->id,
                    'allocated_amount' => $amount,
                    'match_type' => $matchType,
                    'confidence' => $confidence,
                    'reasoning' => $reasoning,
                ]);

                $invoice->refreshStatus();
                $remaining = bcsub($remaining, $amount, 2);
                $created[] = $allocation;

                if ($learnAlias && $payment->sender_name_raw) {
                    $this->aliasLearning->learnFromAllocation($allocation, $payment->sender_name_raw);
                }
            }

            if (! in_array($payment->status, ['pending_confirmation', 'disputed'], true)) {
                $payment->refreshStatus();
            }

            return $created;
        });
    }

    public function reverse(PaymentAllocation $allocation): void
    {
        DB::transaction(function () use ($allocation) {
            $allocation->reversed_at = now();
            $allocation->save();

            SenderAlias::query()
                ->where('allocation_id', $allocation->id)
                ->delete();

            $allocation->payment->refreshStatus();
            $allocation->invoice->refreshStatus();
        });
    }

    public function applyToOldestInvoices(
        Payment $payment,
        int $retailerId,
        string $matchType,
        ?float $confidence,
        ?string $reasoning,
        bool $learnAlias = false,
    ): array {
        $invoices = Invoice::query()
            ->where('business_id', $payment->business_id)
            ->where('retailer_id', $retailerId)
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->orderBy('date_issued')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $remaining = $payment->unallocatedRemainder();
        $targets = [];

        foreach ($invoices as $invoice) {
            if (bccomp($remaining, '0', 2) <= 0) {
                break;
            }
            $outstanding = $invoice->outstandingBalance();
            if (bccomp($outstanding, '0', 2) <= 0) {
                continue;
            }
            $use = bccomp($remaining, $outstanding, 2) >= 0 ? $outstanding : $remaining;
            $targets[] = ['invoice' => $invoice, 'amount' => $use];
            $remaining = bcsub($remaining, $use, 2);
        }

        return $this->allocate($payment, $targets, $matchType, $confidence, $reasoning, $learnAlias);
    }
}