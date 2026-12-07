<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Retailer;

class CreditLimitService
{
    public function appliedOutstanding(Retailer $retailer): string
    {
        return (string) Invoice::query()
            ->where('business_id', $retailer->business_id)
            ->where('retailer_id', $retailer->id)
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->get()
            ->sum(fn (Invoice $invoice) => (float) $invoice->outstandingBalance());
    }

  public function checkNewInvoice(Retailer $retailer, string $newAmount): array
    {
        $current = $this->appliedOutstanding($retailer);
        $projected = bcadd($current, $newAmount, 2);
        $limit = (string) $retailer->credit_limit;

        $hasHints = Payment::query()
            ->where('business_id', $retailer->business_id)
            ->where('hint_retailer_id', $retailer->id)
            ->whereIn('status', ['pending_confirmation', 'unallocated'])
            ->exists();

        $exceeded = bccomp($projected, $limit, 2) > 0 && bccomp($limit, '0', 2) > 0;

        return [
            'exceeded' => $exceeded,
            'current' => $current,
            'projected' => $projected,
            'limit' => $limit,
            'has_pending_hints' => $hasHints,
        ];
    }
}