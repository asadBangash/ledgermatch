<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Retailer;

class RetailerRiskService
{
    public function refresh(Retailer $retailer): Retailer
    {
        $invoices = Invoice::query()
            ->where('business_id', $retailer->business_id)
            ->where('retailer_id', $retailer->id)
            ->get();

        if ($invoices->isEmpty()) {
            $retailer->update(['risk_score' => 0, 'risk_label' => 'low']);

            return $retailer->fresh();
        }

        $late = 0;
        $partial = 0;
        $overdueDays = [];

        foreach ($invoices as $invoice) {
            $due = $invoice->due_date ?? $invoice->date_issued->copy()->addDays(30);
            if ($invoice->status !== 'paid' && now()->greaterThan($due)) {
                $late++;
                $overdueDays[] = now()->diffInDays($due);
            }
            if ($invoice->status === 'partially_paid') {
                $partial++;
            }
        }

        $total = max(1, $invoices->count());
        $latePct = $late / $total;
        $partialPct = $partial / $total;
        $avgOverdue = $overdueDays === [] ? 0 : array_sum($overdueDays) / count($overdueDays);

        $score = (int) round(min(100, ($latePct * 45) + ($partialPct * 35) + min(20, $avgOverdue / 3)));

        $label = match (true) {
            $score >= 70 => 'high',
            $score >= 40 => 'medium',
            default => 'low',
        };

        $retailer->update(['risk_score' => $score, 'risk_label' => $label]);

        return $retailer->fresh();
    }
}