<?php

namespace App\Services;

use App\Models\PaymentAllocation;
use App\Models\SenderAlias;

class AliasLearningService
{
    public function learnFromAllocation(PaymentAllocation $allocation, string $senderNameRaw, ?string $source = null): void
    {
        $senderNameRaw = trim($senderNameRaw);
        if ($senderNameRaw === '') {
            return;
        }

        $invoice = $allocation->invoice()->with('retailer')->first();
        if (! $invoice) {
            return;
        }

        SenderAlias::query()->updateOrCreate(
            [
                'business_id' => $invoice->business_id,
                'sender_name_raw' => mb_strtolower($senderNameRaw),
            ],
            [
                'retailer_id' => $invoice->retailer_id,
                'allocation_id' => $allocation->id,
                'source' => $source ?? $allocation->match_type,
            ]
        );
    }
}