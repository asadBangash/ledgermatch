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
                ->whereIn('status', ['unallocated', 'pending_confirmation', 'partially_allocated'])
                ->lockForUpdate()
                ->get();

            foreach ($payments as $payment) {
                if ($payment->status === 'disputed') {
                    continue;
                }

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
        if (bccomp($payment->unallocatedRemainder(), '0', 2) <= 0) {
            return 'none';
        }

        $businessId = $payment->business_id;
        $retailers = Retailer::query()->where('business_id', $businessId)->get();
        $aliases = SenderAlias::query()->where('business_id', $businessId)->get();

        if ($tier1 = $this->tier1ReferenceCode($payment, $retailers)) {
            return $tier1;
        }

        if ($tier1 = $this->tier1ExactAmount($payment, $retailers)) {
            return $tier1;
        }

        if ($tier1 = $this->tier1SplitBatch($payment, $retailers, $aliases)) {
            return $tier1;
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
                    true,
                );
                $payment->update(['status' => 'allocated', 'hint_retailer_id' => null, 'hint_score' => null, 'hint_reasoning' => null]);

                return 'auto';
            }
        }

        return null;
    }

    private function tier1ExactAmount(Payment $payment, Collection $retailers): ?string
    {
        $amount = $payment->unallocatedRemainder();
        $windowStart = $payment->date_received->copy()->subDays(30);

        $candidates = Invoice::query()
            ->where('business_id', $payment->business_id)
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->where('date_issued', '>=', $windowStart)
            ->get()
            ->filter(fn (Invoice $i) => bccomp($i->outstandingBalance(), $amount, 2) === 0);

        if ($candidates->count() === 1) {
            $invoice = $candidates->first();
            $this->allocations->allocate($payment, [
                ['invoice' => $invoice, 'amount' => $amount],
            ], 'Exact Amount', 1.0, 'Exact outstanding balance match within date window.', true);
            $payment->update(['status' => 'allocated']);

            return 'auto';
        }

        return null;
    }

    private function tier1SplitBatch(Payment $payment, Collection $retailers, Collection $aliases): ?string
    {
        $retailer = $this->identifyRetailer($payment, $retailers, $aliases, 0.75);
        if (! $retailer) {
            return null;
        }

        $open = Invoice::query()
            ->where('business_id', $payment->business_id)
            ->where('retailer_id', $retailer->id)
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->orderBy('date_issued')
            ->limit(20)
            ->get();

        $target = (float) $payment->unallocatedRemainder();
        $combo = $this->findInvoiceCombination($open, $target, 1.0);

        if ($combo) {
            $targets = [];
            foreach ($combo as $invoice) {
                $targets[] = ['invoice' => $invoice, 'amount' => $invoice->outstandingBalance()];
            }
            $this->allocations->allocate(
                $payment,
                $targets,
                'Split',
                1.0,
                'Batched invoices matched payment total for '.$retailer->name.'.',
                true,
            );
            $payment->update(['status' => 'allocated']);

            return 'auto';
        }

        return null;
    }

    private function tier2Weighted(Payment $payment, Collection $retailers, Collection $aliases): string
    {
        $bestScore = 0.0;
        $bestRetailer = null;
        $bestReason = '';

        foreach ($retailers as $retailer) {
            $nameScore = $this->nameScore($payment, $retailer, $aliases);
            $open = Invoice::query()
                ->where('business_id', $payment->business_id)
                ->where('retailer_id', $retailer->id)
                ->whereIn('status', ['unpaid', 'partially_paid'])
                ->orderBy('date_issued')
                ->limit(20)
                ->get();

            $amountScore = $this->amountFitScore($open, (float) $payment->unallocatedRemainder());
            $dateScore = $this->dateProximityScore($open, $payment);

            $confidence = (0.5 * $nameScore) + (0.4 * $amountScore) + (0.1 * $dateScore);

            if ($confidence > $bestScore) {
                $bestScore = $confidence;
                $bestRetailer = $retailer;
                $bestReason = sprintf(
                    '%.0f%% name similarity + %.0f%% amount fit + %.0f%% date proximity',
                    $nameScore * 100,
                    $amountScore * 100,
                    $dateScore * 100,
                );
            }
        }

        if ($bestScore >= self::AUTO_THRESHOLD && $bestRetailer) {
            $learnAlias = $this->nameScore($payment, $bestRetailer, $aliases) >= 0.7;
            $this->allocations->applyToOldestInvoices(
                $payment,
                $bestRetailer->id,
                'Weighted Score',
                $bestScore,
                $bestReason,
                $learnAlias,
            );
            $payment->update([
                'status' => 'allocated',
                'hint_retailer_id' => null,
                'hint_score' => null,
                'hint_reasoning' => null,
            ]);

            return 'auto';
        }

        if ($bestScore >= self::HOLD_THRESHOLD && $bestRetailer) {
            $payment->update([
                'status' => 'pending_confirmation',
                'hint_retailer_id' => $bestRetailer->id,
                'hint_score' => $bestScore,
                'hint_reasoning' => "Possibly {$bestRetailer->name}, score ".number_format($bestScore, 2),
            ]);
            $this->ensureConfirmationRequest($payment, $bestRetailer);

            return 'pending';
        }

        $payment->update([
            'status' => 'unallocated',
            'hint_retailer_id' => $bestRetailer?->id,
            'hint_score' => $bestScore > 0 ? $bestScore : null,
            'hint_reasoning' => $bestRetailer
                ? "Weak candidate {$bestRetailer->name} (".number_format($bestScore, 2).')'
                : 'No credible retailer candidate.',
        ]);

        return 'unallocated';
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
        $sender = $payment->sender_name_raw ?? '';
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

        $totalOutstanding = $open->sum(fn (Invoice $i) => (float) $i->outstandingBalance());

        if (abs($totalOutstanding - $amount) < 0.01) {
            return 1.0;
        }

        foreach ($open as $invoice) {
            if (abs((float) $invoice->outstandingBalance() - $amount) < 0.01) {
                return 1.0;
            }
        }

        if ($this->findInvoiceCombination($open, $amount, 1.0)) {
            return 1.0;
        }

        $diff = abs($totalOutstanding - $amount);
        $ratio = 1 - min(1, $diff / max($amount, 1));

        return max(0, $ratio);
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
        $best = null;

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

        return $best;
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