<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Retailer;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $businessId = auth()->user()->business_id;
        $business = auth()->user()->business;

        $outstanding = Invoice::query()
            ->where('business_id', $businessId)
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->get()
            ->sum(fn (Invoice $i) => (float) $i->outstandingBalance());

        $unallocated = Payment::query()
            ->where('business_id', $businessId)
            ->whereIn('status', ['unallocated', 'pending_confirmation', 'partially_allocated'])
            ->get()
            ->sum(fn (Payment $p) => (float) $p->unallocatedRemainder());

        $received = Payment::query()->where('business_id', $businessId)->sum('amount');
        $pendingCount = Payment::query()->where('business_id', $businessId)->where('status', 'pending_confirmation')->count();

        $riskRetailers = Retailer::query()
            ->where('business_id', $businessId)
            ->orderByDesc('risk_score')
            ->limit(4)
            ->get();

        $disputeCount = Dispute::query()->where('business_id', $businessId)->where('status', 'open')->count();
        $unallocatedCount = Payment::query()->where('business_id', $businessId)->where('status', 'unallocated')->count();

        return view('business.dashboard', [
            'activeView' => 'dashboard',
            'pageTitle' => 'Dashboard',
            'business' => $business,
            'greeting' => 'Good morning, '.explode(' ', auth()->user()->name)[0].' 👋',
            'kpiOutstanding' => Money::pkr($outstanding),
            'kpiUnallocated' => Money::pkr($unallocated),
            'kpiReceived' => Money::pkr($received),
            'kpiPending' => str_pad((string) $pendingCount, 2, '0', STR_PAD_LEFT),
            'riskRetailers' => $riskRetailers,
            'pendingCount' => $pendingCount,
            'disputeCount' => $disputeCount,
            'unallocatedCount' => $unallocatedCount,
            'aging' => $this->agingBuckets($businessId),
        ]);
    }

    private function agingBuckets(int $businessId): array
    {
        $buckets = [
            '0-15' => 0.0,
            '15-30' => 0.0,
            '30-60' => 0.0,
            '60+' => 0.0,
        ];

        $invoices = Invoice::query()
            ->where('business_id', $businessId)
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->get();

        foreach ($invoices as $invoice) {
            $due = $invoice->due_date ?? $invoice->date_issued->copy()->addDays(30);
            $days = now()->diffInDays($due, false);
            $out = (float) $invoice->outstandingBalance();

            if ($days >= -15) {
                $buckets['0-15'] += $out;
            } elseif ($days >= -30) {
                $buckets['15-30'] += $out;
            } elseif ($days >= -60) {
                $buckets['30-60'] += $out;
            } else {
                $buckets['60+'] += $out;
            }
        }

        $max = max(1.0, max($buckets));

        return collect($buckets)->map(fn ($amount, $label) => [
            'label' => $label === '60+' ? '60+ days' : $label.' days',
            'amount' => $amount,
            'display' => Money::pkr($amount),
            'width' => round(($amount / $max) * 100),
        ])->values()->all();
    }
}