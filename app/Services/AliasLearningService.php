<?php

namespace App\Services;

use App\Models\PaymentAllocation;
use App\Models\SenderAlias;

class AliasLearningService
{
    /** Match types that may create/update learned aliases. */
    public const TRUSTED_MATCH_TYPES = [
        'Reference Code',
        'Retailer-Confirmed',
        'Manual Assignment',
    ];

    public function learnFromAllocation(PaymentAllocation $allocation, string $senderNameRaw, ?string $source = null): void
    {
        $matchType = $source ?? $allocation->match_type;
        if (! in_array($matchType, self::TRUSTED_MATCH_TYPES, true)) {
            return;
        }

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
                'source' => $matchType,
            ]
        );
    }
}