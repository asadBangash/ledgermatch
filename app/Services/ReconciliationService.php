<?php

namespace App\Services;

use App\Models\ConfirmationRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ReconciliationRun;
use App\Models\Retailer;
use App\Models\SenderAlias;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReconciliationService
{
    public const AUTO_THRESHOLD = 0.85;

    public const HOLD_THRESHOLD = 0.60;

    /** Minimum sender-name confidence required before any auto allocation. */
    public const MIN_NAME_FOR_AUTO = 0.70;

    /** Minimum sender-name confidence before amount-based rules run. */
    public const MIN_NAME_FOR_AMOUNT_RULES = 0.75;

    public function __construct(
        private readonly PaymentAllocationService $allocations,
    ) {}

    public function run(int $businessId): ReconciliationRun
    {
        return DB::transaction(function () use ($businessId) {
            $run = ReconciliationRun::query()->create([
                'business_id' => $businessId,
            ]);

            $auto = 0;
            $pending = 0;
            $unallocated = 0;

            $payments = Payment::query()
                ->where('business_id', $businessId)
                ->where('entry_type', 'customer_payment')
                ->whereIn('status', ['unallocated', 'pending_confirmation', 'partially_allocated'])
                ->lockForUpdate()
                ->get();

            foreach ($payments as $payment) {
                $result = $this->matchPayment($payment);

                match ($result) {
                    'auto' => $auto++,
                    'pending' => $pending++,
                    default => $unallocated++,
                };
            }

            $run->update([
                'auto_allocated' => $auto,
                'pending_confirmation' => $pending,
                'unallocated' => $unallocated,
                'completed_at' => now(),
            ]);

            return $run->fresh();
        });
    }

    public function matchPayment(Payment $payment): string
    {
        if ($payment->entry_type === 'bank_credit') {
            return 'none';
        }

        if (bccomp($payment->unallocatedRemainder(), '0', 2) <= 0) {
            return 'none';
        }

        $businessId = $payment->business_id;
        $retailers = Retailer::query()->where('business_id', $businessId)->get();
        $aliases = SenderAlias::query()->where('business_id', $businessId)->get();

        if ($payment->assigned_retailer_id) {
            $retailer = $retailers->firstWhere('id', $payment->assigned_retailer_id);
            if ($retailer) {
                return $this->autoAllocateIdentifiedRetailer($payment, $retailer, $aliases, fromAssignment: true);
            }
        }

        if ($tier1 = $this->tier1ReferenceCode($payment, $retailers)) {
            return $tier1;
        }

        $identified = $this->identifyRetailer($payment, $retailers, $aliases, self::MIN_NAME_FOR_AMOUNT_RULES);
        if ($identified) {
            $result = $this->autoAllocateIdentifiedRetailer($payment, $identified, $aliases, fromAssignment: false);
            if ($result === 'auto') {
                return 'auto';
            }
        }

        return $this->tier2Weighted($payment, $retailers, $aliases);
    }

    private function tier1ReferenceCode(Payment $payment, Collection $retailers): ?string
    {
        $haystack = mb_strtolower(($payment->narration_text ?? '').' '.($payment->sender_name_raw ?? ''));

        foreach ($retailers as $retailer) {
            $code = mb_strtolower($retailer->reference_code);
            if ($code !== '' && str_contains($haystack, $code)) {
                $this->allocations->applyToOldestInvoices(
                    $payment,
                    $retailer->id,
                    'Reference Code',
                    1.0,
                    "Reference code {$retailer->reference_code} found in narration.",
                    learnAlias: true,
                );
                $payment->update([
                    'status' => $this->statusAfterApply($payment),
                    'hint_retailer_id' => null,
                    'hint_score' => null,
                    'hint_reasoning' => null,
                    'assigned_retailer_id' => $retailer->id,
                ]);

                return 'auto';
            }
        }

        return null;
    }

    private function autoAllocateIdentifiedRetailer(
        Payment $payment,
        Retailer $retailer,
        Collection $aliases,
        bool $fromAssignment,
    ): string {
        $nameScore = $this->nameScore($payment, $retailer, $aliases);
        $amount = $payment->unallocatedRemainder();
        $windowStart = $payment->date_received->copy()->subDays(30);

        $open = Invoice::query()
            ->where('business_id', $payment->business_id)
            ->where('retailer_id', $retailer->id)
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->where('date_issued', '>=', $windowStart)
            ->orderBy('date_issued')
            ->limit(20)
            ->get();

        $exact = $open->filter(fn (Invoice $i) => bccomp($i->outstandingBalance(), $amount, 2) === 0);
        if ($exact->count() === 1) {
            $invoice = $exact->first();
            $reason = sprintf(
                'Sender matched %s (%.0f%% name). Exact invoice %s outstanding equals payment.',
                $retailer->name,
                $nameScore * 100,
                $invoice->invoice_number,
            );
            $this->allocations->allocate($payment, [
                ['invoice' => $invoice, 'amount' => $amount],
            ], 'Exact Amount (retailer verified)', 1.0, $reason, learnAlias: false);

            $payment->update([
                'status' => $this->statusAfterApply($payment),
                'assigned_retailer_id' => $retailer->id,
                'hint_retailer_id' => null,
                'hint_score' => null,
                'hint_reasoning' => null,
            ]);

            return 'auto';
        }

        $target = (float) $amount;
        $combo = $this->findInvoiceCombination($open, $target, 1.0);
        if ($combo) {
            $targets = [];
            foreach ($combo as $invoice) {
                $targets[] = ['invoice' => $invoice, 'amount' => $invoice->outstandingBalance()];
            }
            $reason = sprintf(
                'Sender matched %s (%.0f%% name). Invoice batch equals payment total.',
                $retailer->name,
                $nameScore * 100,
            );
            $this->allocations->allocate(
                $payment,
                $targets,
                'Split (retailer verified)',
                1.0,
                $reason,
                learnAlias: false,
            );
            $payment->update([
                'status' => $this->statusAfterApply($payment),
                'assigned_retailer_id' => $retailer->id,
                'hint_retailer_id' => null,
                'hint_score' => null,
                'hint_reasoning' => null,
            ]);

            return 'auto';
        }

        if ($fromAssignment || $nameScore >= self::MIN_NAME_FOR_AUTO) {
            $reason = sprintf(
                'Sender matched %s (%.0f%% name). Applying to oldest open invoices (FIFO).',
                $retailer->name,
                $nameScore * 100,
            );
            $this->allocations->applyToOldestInvoices(
                $payment,
                $retailer->id,
                $fromAssignment ? 'Manual Assignment' : 'FIFO (retailer verified)',
                max($nameScore, 0.85),
                $reason,
                learnAlias: $fromAssignment,
            );
            $payment->update([
                'status' => $this->statusAfterApply($payment),
                'assigned_retailer_id' => $retailer->id,
                'hint_retailer_id' => null,
                'hint_score' => null,
                'hint_reasoning' => null,
            ]);

            return 'auto';
        }

        return 'none';
    }

    private function tier2Weighted(Payment $payment, Collection $retailers, Collection $aliases): string
    {
        $bestScore = 0.0;
        $bestRetailer = null;
        $secondScore = 0.0;
        $secondRetailer = null;
        $bestNameScore = 0.0;
        $bestReason = '';

        foreach ($retailers as $retailer) {
            $nameScore = $this->nameScore($payment, $retailer, $aliases);
            if ($nameScore < 0.35) {
                continue;
            }

            $open = Invoice::query()
                ->where('business_id', $payment->business_id)
                ->where('retailer_id', $retailer->id)
                ->whereIn('status', ['unpaid', 'partially_paid'])
                ->orderBy('date_issued')
                ->limit(20)
                ->get();

            $amountScore = $this->amountFitScore($open, (float) $payment->unallocatedRemainder());
            $dateScore = $this->dateProximityScore($open, $payment);

            $confidence = (0.55 * $nameScore) + (0.35 * $amountScore) + (0.10 * $dateScore);

            if ($confidence > $bestScore) {
                $secondScore = $bestScore;
                $secondRetailer = $bestRetailer;
                $bestScore = $confidence;
                $bestNameScore = $nameScore;
                $bestRetailer = $retailer;
                $bestReason = sprintf(
                    'Name %.0f%% · amount fit %.0f%% · date %.0f%% — candidate %s',
                    $nameScore * 100,
                    $amountScore * 100,
                    $dateScore * 100,
                    $retailer->name,
                );
            } elseif ($confidence > $secondScore) {
                $secondScore = $confidence;
                $secondRetailer = $retailer;
            }
        }

        if ($bestRetailer && $secondRetailer && abs($bestScore - $secondScore) <= 0.05) {
            $payment->update([
                'status' => 'unallocated',
                'hint_retailer_id' => null,
                'hint_score' => $bestScore,
                'hint_reasoning' => 'Ambiguous: two possible retailers',
            ]);

            return 'unallocated';
        }

        $canAuto = $bestRetailer
            && $bestScore >= self::AUTO_THRESHOLD
            && $bestNameScore >= self::MIN_NAME_FOR_AUTO;

        if ($canAuto) {
            $this->allocations->applyToOldestInvoices(
                $payment,
                $bestRetailer->id,
                'Weighted Score',
                $bestScore,
                $bestReason.' (auto requires strong sender match)',
                learnAlias: false,
            );
            $payment->update([
                'status' => $this->statusAfterApply($payment),
                'hint_retailer_id' => null,
                'hint_score' => null,
                'hint_reasoning' => null,
                'assigned_retailer_id' => $bestRetailer->id,
            ]);

            return 'auto';
        }

        if ($bestScore >= self::HOLD_THRESHOLD && $bestRetailer) {
            $payment->update([
                'status' => 'pending_confirmation',
                'hint_retailer_id' => $bestRetailer->id,
                'hint_score' => $bestScore,
                'hint_reasoning' => $bestReason.' — confirm retailer before allocating.',
            ]);
            $this->ensureConfirmationRequest($payment, $bestRetailer);

            return 'pending';
        }

        $payment->update([
            'status' => 'unallocated',
            'hint_retailer_id' => $bestRetailer?->id,
            'hint_score' => $bestScore > 0 ? $bestScore : null,
            'hint_reasoning' => $bestRetailer
                ? $bestReason.' — insufficient confidence for auto match.'
                : 'No credible retailer from sender identity. Amount-only matching is disabled.',
        ]);

        return 'unallocated';
    }

    private function statusAfterApply(Payment $payment): string
    {
        $payment->refresh();
        if (bccomp($payment->unallocatedRemainder(), '0', 2) <= 0) {
            return 'allocated';
        }

        return bccomp($payment->allocatedTotal(), '0', 2) > 0 ? 'partially_allocated' : 'unallocated';
    }

    private function identifyRetailer(Payment $payment, Collection $retailers, Collection $aliases, float $min): ?Retailer
    {
        $best = null;
        $bestScore = 0.0;

        foreach ($retailers as $retailer) {
            $score = $this->nameScore($payment, $retailer, $aliases);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $retailer;
            }
        }

        return $bestScore >= $min ? $best : null;
    }

    private function nameScore(Payment $payment, Retailer $retailer, Collection $aliases): float
    {
        $sender = trim($payment->sender_name_raw ?? '');
        if ($sender === '') {
            return 0.0;
        }

        $candidates = array_filter([
            $retailer->name,
            ...preg_split('/[,;|]/', (string) $retailer->known_alternate_accounts),
        ]);

        foreach ($aliases->where('retailer_id', $retailer->id) as $alias) {
            if (mb_strtolower($sender) === mb_strtolower($alias->sender_name_raw)) {
                return 1.0;
            }
            $candidates[] = $alias->sender_name_raw;
        }

        return StringSimilarity::bestAgainstHaystack($sender, $candidates);
    }

    private function amountFitScore(Collection $open, float $amount): float
    {
        if ($open->isEmpty()) {
            return 0.0;
        }

        foreach ($open as $invoice) {
            if (bccomp($invoice->outstandingBalance(), (string) $amount, 2) === 0) {
                return 1.0;
            }
        }

        if ($this->findInvoiceCombination($open, $amount, 1.0)) {
            return 0.85;
        }

        $totalOutstanding = $open->sum(fn (Invoice $i) => (float) $i->outstandingBalance());
        $diff = abs($totalOutstanding - $amount);
        $ratio = 1 - min(1, $diff / max($amount, 1));

        return max(0, $ratio * 0.5);
    }

    private function dateProximityScore(Collection $open, Payment $payment): float
    {
        if ($open->isEmpty()) {
            return 0.0;
        }

        $first = $open->first();
        $days = abs($payment->date_received->diffInDays($first->date_issued));

        return max(0.0, 1 - min(1, $days / 60));
    }

    /**
     * @return array<int, Invoice>|null
     */
    private function findInvoiceCombination(Collection $open, float $target, float $tolerance): ?array
    {
        $items = $open->map(fn (Invoice $i) => [
            'invoice' => $i,
            'amount' => (float) $i->outstandingBalance(),
        ])->values()->all();

        $n = count($items);
        if ($n === 0) {
            return null;
        }

        $limit = min($n, 15);

        for ($mask = 2; $mask < (1 << $limit); $mask++) {
            $sum = 0.0;
            $picked = [];
            for ($i = 0; $i < $limit; $i++) {
                if ($mask & (1 << $i)) {
                    $sum += $items[$i]['amount'];
                    $picked[] = $items[$i]['invoice'];
                }
            }
            if (count($picked) < 2) {
                continue;
            }
            if (abs($sum - $target) <= $tolerance) {
                return $picked;
            }
        }

        return null;
    }

    private function ensureConfirmationRequest(Payment $payment, Retailer $retailer): void
    {
        $existing = ConfirmationRequest::query()
            ->where('payment_id', $payment->id)
            ->where('status', 'open')
            ->first();

        if ($existing) {
            return;
        }

        ConfirmationRequest::query()->create([
            'retailer_id' => $retailer->id,
            'payment_id' => $payment->id,
            'token' => Str::random(48),
            'expires_at' => now()->addDays(7),
            'status' => 'open',
        ]);
    }
}