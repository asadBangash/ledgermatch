<?php

namespace App\Services;

use App\Models\ConfirmationRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Retailer;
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
            $retailerId = null;

            foreach ($targets as $target) {
                /** @var Invoice $invoice */
                $invoice = $target['invoice'];
                $amount = number_format((float) $target['amount'], 2, '.', '');
                $retailerId ??= $invoice->retailer_id;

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
                    $this->aliasLearning->learnFromAllocation($allocation, $payment->sender_name_raw, $matchType);
                }
            }

            if ($retailerId && bccomp($remaining, '0', 2) > 0) {
                $this->recordAdvance($payment, $retailerId, $remaining);
                $remaining = '0.00';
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
            abort_if($allocation->reversed_at, 400, 'Already reversed.');

            $payment = $allocation->payment;
            $invoice = $allocation->invoice;

            $allocation->reversed_at = now();
            $allocation->save();

            SenderAlias::query()->where('allocation_id', $allocation->id)->delete();

            $invoice->refreshStatus();

            $advanceReturned = min(
                (float) $payment->unapplied_advance,
                (float) $allocation->allocated_amount,
            );
            if ($advanceReturned > 0 && $invoice->retailer_id) {
                $retailer = Retailer::query()->lockForUpdate()->find($invoice->retailer_id);
                if ($retailer) {
                    $newAdvance = bcsub((string) $retailer->advance_balance, (string) $advanceReturned, 2);
                    $retailer->update(['advance_balance' => max(0, (float) $newAdvance)]);
                    $payment->unapplied_advance = bcsub((string) $payment->unapplied_advance, (string) $advanceReturned, 2);
                    $payment->save();
                }
            }

            $activeCount = $payment->activeAllocations()->count();
            if ($activeCount === 0 && bccomp($payment->unapplied_advance, '0', 2) <= 0) {
                ConfirmationRequest::query()->where('payment_id', $payment->id)->delete();
                $payment->update([
                    'status' => 'unallocated',
                    'assigned_retailer_id' => null,
                    'hint_retailer_id' => null,
                    'hint_score' => null,
                    'hint_reasoning' => 'Allocation reversed — payment returned to unallocated pool for re-matching.',
                ]);
            } else {
                $payment->refreshStatus();
            }
        });
    }

    public function assignToRetailer(Payment $payment, int $retailerId, bool $allocateNow = true): void
    {
        abort_unless($payment->business_id === Retailer::query()->where('id', $retailerId)->value('business_id'), 403);

        DB::transaction(function () use ($payment, $retailerId, $allocateNow) {
            $payment->update([
                'assigned_retailer_id' => $retailerId,
                'hint_retailer_id' => $retailerId,
                'hint_reasoning' => 'Manually assigned by business owner.',
            ]);

            if ($allocateNow && bccomp($payment->unallocatedRemainder(), '0', 2) > 0) {
                $this->applyToOldestInvoices(
                    $payment,
                    $retailerId,
                    'Manual Assignment',
                    1.0,
                    'Owner manually assigned payment to retailer.',
                    learnAlias: true,
                );
                $payment->refreshStatus();
            }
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

        if ($targets === []) {
            if (bccomp($payment->unallocatedRemainder(), '0', 2) > 0) {
                $this->recordAdvance($payment, $retailerId, $payment->unallocatedRemainder());
            }

            return [];
        }

        return $this->allocate($payment, $targets, $matchType, $confidence, $reasoning, $learnAlias);
    }

    private function recordAdvance(Payment $payment, int $retailerId, string $amount): void
    {
        if (bccomp($amount, '0', 2) <= 0) {
            return;
        }

        $retailer = Retailer::query()->lockForUpdate()->find($retailerId);
        if (! $retailer) {
            return;
        }

        $retailer->advance_balance = bcadd((string) $retailer->advance_balance, $amount, 2);
        $retailer->save();

        $payment->unapplied_advance = bcadd((string) $payment->unapplied_advance, $amount, 2);
        $payment->save();
    }
}