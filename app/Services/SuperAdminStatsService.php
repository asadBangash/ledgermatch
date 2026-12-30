<?php

namespace App\Services;

use App\Models\Business;
use App\Models\SubscriptionPayment;
use App\Services\SubscriptionStateService;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Retailer;
use App\Models\User;
use Illuminate\Support\Carbon;

class SuperAdminStatsService
{
    public function dashboard(): array
    {
        $totalBiz = Business::count();
        $activeBiz = Business::where('status', 'active')->count();
        $suspendedBiz = Business::where('status', 'suspended')->count();
        $users = User::whereNotNull('business_id')->count();
        $activePlans = Business::where('subscription_status', 'active')->count();
        $paymentTotal = (float) Payment::sum('amount');
        $allocated = PaymentAllocation::query()->whereNull('reversed_at')->count();
        $paymentsCount = max(1, Payment::count());
        $matchRate = min(99.9, round(($allocated / $paymentsCount) * 100, 1));

        $state = app(SubscriptionStateService::class);
        $expiringSoon = Business::query()->get()->filter(function ($biz) use ($state) {
            $s = $state->getSubscriptionState($biz);

            return in_array($s['days_until_expiry'], [7, 6, 5, 4, 3, 2, 1, 0], true) && $s['state'] !== SubscriptionStateService::STATE_FREE;
        })->count();

        return [
            'pending_payment_proofs' => SubscriptionPayment::query()->where('status', 'pending')->count(),
            'new_businesses_7d' => Business::query()->where('registered_at', '>=', now()->subDays(7))->count(),
            'businesses_total' => $totalBiz,
            'businesses_active' => $activeBiz,
            'businesses_suspended' => $suspendedBiz,
            'users' => $users,
            'active_plans' => $activePlans,
            'expiring_soon' => $expiringSoon,
            'active_rate' => $totalBiz > 0 ? round(($activeBiz / $totalBiz) * 100, 1) : 0,
            'retailers' => Retailer::count(),
            'invoices' => Invoice::count(),
            'payments_sum' => $paymentTotal,
            'payments_sum_display' => $this->formatMillions($paymentTotal),
            'match_rate' => $matchRate,
            'monthly_volume' => $this->monthlyPaymentVolume(),
        ];
    }

    /** @return array<int, array{label: string, amount: float, display: string, width: int}> */
    public function monthlyPaymentVolume(): array
    {
        $months = collect(range(5, 0))->map(fn ($i) => now()->subMonths($i)->startOfMonth());
        $rows = [];
        $max = 1.0;

        foreach ($months as $month) {
            $sum = (float) Payment::query()
                ->whereBetween('date_received', [$month, $month->copy()->endOfMonth()])
                ->sum('amount');
            $max = max($max, $sum);
            $rows[] = ['month' => $month, 'sum' => $sum];
        }

        return collect($rows)->map(function ($row) use ($max) {
            return [
                'label' => $row['month']->format('M'),
                'amount' => $row['sum'],
                'display' => $this->formatMillions($row['sum']),
                'width' => (int) round(($row['sum'] / $max) * 100),
            ];
        })->all();
    }

    private function formatMillions(float $amount): string
    {
        if ($amount >= 1_000_000) {
            return 'Rs. '.number_format($amount / 1_000_000, 1).'M';
        }

        return 'Rs. '.number_format($amount, 0);
    }
}