<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Retailer;
use App\Support\Money;

class AskLedgerService
{
    public function __construct(
        private CreditLimitService $credit,
        private CollectionReminderService $reminders,
        private RetailerRiskService $risk,
    ) {}

    public function answer(int $businessId, string $questionKey): array
    {
        return match ($questionKey) {
            'overdue-customers' => $this->overdueCustomers($businessId),
            'risky-customers' => $this->riskyCustomers($businessId),
            'unpaid-invoices' => $this->unpaidInvoices($businessId),
            'total-outstanding' => $this->totalOutstanding($businessId),
            'top-outstanding-customers' => $this->topOutstandingCustomers($businessId),
            'overdue-invoices' => $this->overdueInvoices($businessId),
            'credit-limit-exceeded' => $this->creditLimitExceeded($businessId),
            'pending-confirmations' => $this->pendingConfirmations($businessId),
            'unallocated-cash' => $this->unallocatedCash($businessId),
            'late-payers' => $this->latePayers($businessId),
            default => ['type' => 'error', 'message' => 'Unknown question.'],
        };
    }

    private function overdueCustomers(int $businessId): array
    {
        $rows = [];
        $retailerIds = [];

        Invoice::query()
            ->with('retailer')
            ->where('business_id', $businessId)
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->get()
            ->each(function (Invoice $invoice) use (&$rows, &$retailerIds) {
                if ($this->reminders->overdueDays($invoice) <= 0) {
                    return;
                }
                if (bccomp($invoice->outstandingBalance(), '0', 2) <= 0) {
                    return;
                }
                $id = $invoice->retailer_id;
                $rows[$id] = ($rows[$id] ?? 0) + 1;
                $retailerIds[$id] = $invoice->retailer->name;
            });

        $details = collect($rows)->map(fn ($count, $id) => [
            'retailer' => $retailerIds[$id] ?? 'Unknown',
            'overdue_invoices' => $count,
        ])->values();

        return [
            'type' => 'summary_table',
            'title' => 'Overdue customers',
            'summary' => count($rows),
            'summary_label' => 'Retailers with overdue balance',
            'rows' => $details,
            'columns' => ['Retailer', 'Overdue invoices'],
        ];
    }

    private function riskyCustomers(int $businessId): array
    {
        $retailers = Retailer::query()
            ->where('business_id', $businessId)
            ->where('risk_label', 'high')
            ->orderByDesc('risk_score')
            ->get();

        return [
            'type' => 'summary_table',
            'title' => 'Risky customers',
            'summary' => $retailers->count(),
            'summary_label' => 'High-risk retailers',
            'rows' => $retailers->map(fn (Retailer $r) => [
                'retailer' => $r->name,
                'risk_level' => ucfirst($r->risk_label ?? 'high'),
                'score' => $r->risk_score ?? 0,
            ]),
            'columns' => ['Retailer', 'Risk level', 'Score'],
        ];
    }

    private function unpaidInvoices(int $businessId): array
    {
        $invoices = Invoice::query()
            ->where('business_id', $businessId)
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->get()
            ->filter(fn (Invoice $i) => bccomp($i->outstandingBalance(), '0', 2) > 0);

        $total = $invoices->sum(fn (Invoice $i) => (float) $i->outstandingBalance());

        return [
            'type' => 'summary',
            'title' => 'Unpaid invoices',
            'summary' => $invoices->count(),
            'summary_label' => 'Invoices with outstanding balance',
            'extra' => Money::pkr((string) $total).' total outstanding',
        ];
    }

    private function totalOutstanding(int $businessId): array
    {
        $total = Invoice::query()
            ->where('business_id', $businessId)
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->get()
            ->sum(fn (Invoice $i) => (float) $i->outstandingBalance());

        return [
            'type' => 'summary',
            'title' => 'Total outstanding',
            'summary' => Money::pkr((string) $total),
            'summary_label' => 'Applied-allocation balance',
        ];
    }

    private function topOutstandingCustomers(int $businessId): array
    {
        $retailers = Retailer::query()->where('business_id', $businessId)->get();
        $rows = $retailers->map(function (Retailer $r) {
            $outstanding = (float) $this->credit->appliedOutstanding($r);
            $hasOverdue = Invoice::query()
                ->where('retailer_id', $r->id)
                ->whereIn('status', ['unpaid', 'partially_paid'])
                ->get()
                ->contains(fn (Invoice $i) => $this->reminders->overdueDays($i) > 0 && bccomp($i->outstandingBalance(), '0', 2) > 0);

            return [
                'retailer' => $r->name,
                'outstanding' => Money::pkr((string) $outstanding),
                'overdue' => $hasOverdue ? 'Yes' : 'No',
                '_sort' => $outstanding,
            ];
        })->sortByDesc('_sort')->take(10)->values()->map(fn ($row) => collect($row)->except('_sort'));

        return [
            'type' => 'table',
            'title' => 'Highest outstanding balances',
            'rows' => $rows,
            'columns' => ['Retailer', 'Outstanding', 'Overdue'],
        ];
    }

    private function overdueInvoices(int $businessId): array
    {
        $rows = Invoice::query()
            ->with('retailer')
            ->where('business_id', $businessId)
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->get()
            ->filter(fn (Invoice $i) => $this->reminders->overdueDays($i) > 0 && bccomp($i->outstandingBalance(), '0', 2) > 0)
            ->map(fn (Invoice $i) => [
                'invoice' => $i->invoice_number,
                'retailer' => $i->retailer->name,
                'due_date' => ($i->due_date ?? $i->date_issued->copy()->addDays(30))->format('d M Y'),
                'overdue_days' => $this->reminders->overdueDays($i),
                'outstanding' => Money::pkr($i->outstandingBalance()),
            ])
            ->values();

        return [
            'type' => 'table',
            'title' => 'Overdue invoices',
            'rows' => $rows,
            'columns' => ['Invoice', 'Retailer', 'Due date', 'Days overdue', 'Outstanding'],
        ];
    }

    private function creditLimitExceeded(int $businessId): array
    {
        $rows = Retailer::query()
            ->where('business_id', $businessId)
            ->get()
            ->map(function (Retailer $r) {
                $applied = $this->credit->appliedOutstanding($r);
                $limit = (string) $r->credit_limit;
                if (bccomp($limit, '0', 2) <= 0 || bccomp($applied, $limit, 2) <= 0) {
                    return null;
                }

                return [
                    'retailer' => $r->name,
                    'limit' => Money::pkr($limit),
                    'outstanding' => Money::pkr($applied),
                    'excess' => Money::pkr(bcsub($applied, $limit, 2)),
                ];
            })
            ->filter()
            ->values();

        return [
            'type' => 'summary_table',
            'title' => 'Credit limit exceeded',
            'summary' => $rows->count(),
            'summary_label' => 'Retailers over limit',
            'rows' => $rows,
            'columns' => ['Retailer', 'Credit limit', 'Outstanding', 'Excess'],
        ];
    }

    private function pendingConfirmations(int $businessId): array
    {
        $payments = Payment::query()
            ->with('hintRetailer')
            ->where('business_id', $businessId)
            ->where('status', 'pending_confirmation')
            ->latest()
            ->get();

        return [
            'type' => 'summary_table',
            'title' => 'Payments awaiting confirmation',
            'summary' => $payments->count(),
            'summary_label' => 'Pending confirmation',
            'rows' => $payments->map(fn (Payment $p) => [
                'reference' => $p->transaction_reference ?? '—',
                'retailer' => $p->hintRetailer?->name ?? '—',
                'amount' => Money::pkr((string) $p->amount),
                'date' => $p->date_received->format('d M Y'),
            ]),
            'columns' => ['Reference', 'Retailer hint', 'Amount', 'Date'],
        ];
    }

    private function unallocatedCash(int $businessId): array
    {
        $payments = Payment::query()
            ->where('business_id', $businessId)
            ->where('status', 'unallocated')
            ->get();
        $total = $payments->sum(fn (Payment $p) => (float) $p->unallocatedRemainder());

        return [
            'type' => 'summary',
            'title' => 'Unallocated cash',
            'summary' => Money::pkr((string) $total),
            'summary_label' => 'Across '.$payments->count().' unallocated payment(s)',
        ];
    }

    private function latePayers(int $businessId): array
    {
        $rows = Retailer::query()
            ->where('business_id', $businessId)
            ->with('invoices')
            ->get()
            ->map(function (Retailer $r) {
                $overdueDays = [];
                foreach ($r->invoices as $invoice) {
                    if ($invoice->status !== 'paid' && $this->reminders->overdueDays($invoice) > 0) {
                        $overdueDays[] = $this->reminders->overdueDays($invoice);
                    }
                }
                if ($overdueDays === []) {
                    return null;
                }

                return [
                    'retailer' => $r->name,
                    'risk' => ucfirst($r->risk_label ?? 'low'),
                    'avg_overdue_days' => (int) round(array_sum($overdueDays) / count($overdueDays)),
                ];
            })
            ->filter()
            ->sortByDesc('avg_overdue_days')
            ->values();

        return [
            'type' => 'table',
            'title' => 'Late-paying customers',
            'rows' => $rows,
            'columns' => ['Retailer', 'Risk', 'Avg. overdue days'],
        ];
    }
}