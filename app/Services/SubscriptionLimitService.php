<?php

namespace App\Services;

use App\Models\BankStatement;
use App\Models\Business;
use App\Models\Retailer;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SubscriptionLimitService
{
    public function __construct(
        private SubscriptionStateService $state,
    ) {}

    public function retailerCount(Business $business): int
    {
        return Retailer::query()->where('business_id', $business->id)->count();
    }

    public function bankImportsThisPeriod(Business $business): int
    {
        if ($business->subscription_period_start) {
            return (int) $business->bank_imports_used;
        }

        return BankStatement::query()
            ->where('business_id', $business->id)
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
    }

    public function syncImportCounter(Business $business): void
    {
        if (! $business->subscription_period_start) {
            $business->update([
                'subscription_period_start' => now(),
                'bank_imports_used' => $this->bankImportsThisPeriod($business),
            ]);
        }
    }

    public function recordBankImport(Business $business): void
    {
        $this->syncImportCounter($business);
        $business->increment('bank_imports_used');
    }

    public function resetBillingPeriod(Business $business): void
    {
        $business->update([
            'subscription_period_start' => now(),
            'bank_imports_used' => 0,
        ]);
    }

    public function assertCanAddRetailer(Business $business): void
    {
        $plan = $this->state->effectivePlan($business);
        if (! $plan) {
            return;
        }

        $count = $this->retailerCount($business);
        if ($count >= $plan->max_retailers) {
            throw ValidationException::withMessages([
                'name' => "Limit reached ({$plan->max_retailers} of {$plan->max_retailers} retailers). Upgrade to continue.",
            ])->redirectTo(route('business.subscription.index'));
        }
    }

    public function assertCanUploadBankStatement(Business $business): void
    {
        $plan = $this->state->effectivePlan($business);
        if (! $plan) {
            return;
        }

        $used = $this->bankImportsThisPeriod($business);
        if ($used >= $plan->max_bank_uploads) {
            throw ValidationException::withMessages([
                'file' => "Limit reached ({$plan->max_bank_uploads} of {$plan->max_bank_uploads} bank imports this period). Upgrade to continue.",
            ])->redirectTo(route('business.subscription.index'));
        }
    }

    public function hasFeature(Business $business, string $feature): bool
    {
        $plan = $this->state->effectivePlan($business);
        if (! $plan) {
            return false;
        }

        return (bool) ($plan->{"feature_{$feature}"} ?? false);
    }

    public function assertFeature(Business $business, string $feature, string $label): void
    {
        if (! $this->hasFeature($business, $feature)) {
            throw ValidationException::withMessages([
                'feature' => "{$label} is not on your current plan. Upgrade to continue.",
            ])->redirectTo(route('business.subscription.index'));
        }
    }

    public function usageSnapshot(Business $business): array
    {
        $plan = $this->state->effectivePlan($business);
        $state = $this->state->getSubscriptionState($business);

        return [
            'state' => $state,
            'plan' => $plan,
            'retailers_used' => $this->retailerCount($business),
            'retailers_max' => $plan?->max_retailers ?? 0,
            'imports_used' => $this->bankImportsThisPeriod($business),
            'imports_max' => $plan?->max_bank_uploads ?? 0,
            'staff_used' => User::query()->where('business_id', $business->id)->where('status', 'active')->count(),
            'staff_max' => $plan?->max_staff_users ?? 1,
        ];
    }
}