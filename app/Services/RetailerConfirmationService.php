<?php

namespace App\Services;

use App\Models\ConfirmationClaim;
use App\Models\ConfirmationRequest;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class RetailerConfirmationService
{
    public function __construct(private readonly PaymentAllocationService $allocations) {}

    public function submit(string $token, string $transactionId): array
    {
        $request = ConfirmationRequest::query()->where('token', $token)->with(['payment', 'retailer'])->firstOrFail();

        if ($request->status === 'locked') {
            return ['ok' => false, 'message' => 'This confirmation link is locked.'];
        }

        if ($request->expires_at->isPast() || $request->status === 'expired') {
            $request->update(['status' => 'expired']);

            return ['ok' => false, 'message' => 'This confirmation link has expired.'];
        }

        $payment = $request->payment;
        $transactionId = trim($transactionId);

        $valid = $payment->transaction_reference
            && strcasecmp($payment->transaction_reference, $transactionId) === 0;

        ConfirmationClaim::query()->create([
            'payment_id' => $payment->id,
            'retailer_id' => $request->retailer_id,
            'claimed_transaction_id' => $transactionId,
            'is_valid' => $valid,
        ]);

        if (! $valid) {
            $request->increment('attempts');
            if ($request->attempts >= 3) {
                $request->update(['status' => 'locked']);
            }

            return ['ok' => false, 'message' => 'We could not verify that transaction ID. Please try again.'];
        }

        $otherClaims = ConfirmationClaim::query()
            ->where('payment_id', $payment->id)
            ->where('is_valid', true)
            ->where('retailer_id', '!=', $request->retailer_id)
            ->exists();

        if ($otherClaims) {
            DB::transaction(function () use ($payment) {
                $payment->update([
                    'status' => 'unallocated',
                    'status_note' => 'Conflicting retailer confirmation claims.',
                    'hint_retailer_id' => null,
                    'hint_score' => null,
                    'hint_reasoning' => 'Ambiguous: two possible retailers',
                ]);
            });

            return ['ok' => false, 'message' => 'This payment could not be confirmed automatically. The distributor will review it.'];
        }

        DB::transaction(function () use ($request, $payment) {
            $this->allocations->applyToOldestInvoices(
                $payment,
                $request->retailer_id,
                'Retailer-Confirmed',
                1.0,
                'Retailer supplied a valid transaction ID.',
                true,
            );
            $payment->update([
                'status' => 'allocated',
                'hint_retailer_id' => null,
                'hint_score' => null,
                'hint_reasoning' => null,
            ]);
            $request->update(['status' => 'confirmed']);
        });

        return ['ok' => true, 'message' => 'Thank you. Your payment has been recorded.'];
    }
}