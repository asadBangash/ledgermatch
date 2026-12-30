<?php

namespace App\Services;

use App\Models\Business;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionLifecycleService
{
    public function __construct(
        private SubscriptionStateService $state,
        private SubscriptionLimitService $limits,
        private AuditLogService $audit,
        private NotificationService $notifications,
    ) {}

    public function processBusiness(Business $business): void
    {
        $subscription = $this->state->getSubscriptionState($business);

        $this->sendExpiryWarnings($business, $subscription);

        if ($subscription['state'] !== SubscriptionStateService::STATE_EXPIRED) {
            return;
        }

        $freePlan = $this->state->freePlan();
        if (! $freePlan || $business->subscription_plan_id === $freePlan->id) {
            $this->enforceStaffOnFree($business, $freePlan);

            return;
        }

        DB::transaction(function () use ($business, $freePlan) {
            $oldPlan = $business->plan?->name ?? 'Paid plan';
            $business->update([
                'subscription_plan_id' => $freePlan->id,
                'subscription_amount' => $freePlan->price_pkr,
                'subscription_expires_at' => null,
                'subscription_period_start' => now(),
                'bank_imports_used' => 0,
            ]);

            $this->enforceStaffOnFree($business, $freePlan);

            $this->audit->log(
                'Plans & Subscriptions',
                "Automatic downgrade to Free after grace period (was {$oldPlan})",
                null,
                $business->id,
                'System',
            );

            $owner = User::query()->where('business_id', $business->id)->where('role', 'owner')->first();
            if ($owner) {
                $this->notifications->notifyUser(
                    $owner,
                    'subscription_downgraded',
                    'Plan downgraded to Free',
                    'Your paid subscription ended. Your data is intact; Free plan limits now apply.',
                    route('business.subscription.index'),
                    "downgrade:{$business->id}:".now()->format('Y-m-d'),
                );
            }
        });
    }

    public function runForAllBusinesses(): int
    {
        $count = 0;
        Business::query()->where('status', 'active')->chunkById(50, function ($businesses) use (&$count) {
            foreach ($businesses as $business) {
                $this->processBusiness($business);
                $count++;
            }
        });

        return $count;
    }

    public function approvePayment(Business $business, SubscriptionPlan $plan, $superAdmin): void
    {
        $expiresBase = $business->subscription_expires_at
            ? Carbon::parse($business->subscription_expires_at)->endOfDay()
            : now();
        $startFrom = $expiresBase->isFuture() ? $expiresBase : now();
        $expiresAt = $startFrom->copy()->addMonth();

        $business->update([
            'subscription_plan_id' => $plan->id,
            'subscription_amount' => $plan->price_pkr,
            'subscription_expires_at' => $expiresAt->toDateString(),
            'subscription_period_start' => now(),
            'bank_imports_used' => 0,
        ]);

        $this->limits->resetBillingPeriod($business);

        $this->audit->log(
            'Plans & Subscriptions',
            "Approved manual payment — {$plan->name} until {$expiresAt->format('d M Y')}",
            $superAdmin,
            $business->id,
            'Super Admin',
        );

        $owner = User::query()->where('business_id', $business->id)->where('role', 'owner')->first();
        if ($owner) {
            $this->notifications->notifyUser(
                $owner,
                'payment_approved',
                'Subscription activated',
                "Your {$plan->name} plan is active until {$expiresAt->format('d M Y')}.",
                route('business.subscription.index'),
                "payment_approved:{$business->id}:".now()->timestamp,
            );
        }
    }

    private function enforceStaffOnFree(Business $business, ?SubscriptionPlan $plan): void
    {
        $maxStaff = $plan?->max_staff_users ?? 1;
        $staff = User::query()->where('business_id', $business->id)->where('role', 'staff')->get();
        if ($staff->count() <= max(0, $maxStaff - 1)) {
            return;
        }

        User::query()
            ->where('business_id', $business->id)
            ->where('role', 'staff')
            ->update(['status' => 'disabled']);
    }

    /** @param array<string, mixed> $subscription */
    private function sendExpiryWarnings(Business $business, array $subscription): void
    {
        if ($subscription['state'] === SubscriptionStateService::STATE_FREE) {
            return;
        }

        $days = $subscription['days_until_expiry'];
        if ($days === null || ! in_array($days, [7, 1], true)) {
            return;
        }

        $owner = User::query()->where('business_id', $business->id)->where('role', 'owner')->first();
        if ($owner) {
            $this->notifications->notifyUser(
                $owner,
                'expiry_warning',
                "Plan expires in {$days} day".($days === 1 ? '' : 's'),
                'Renew from Subscription & billing to avoid interruption.',
                route('business.subscription.index'),
                "expiry_warning:{$business->id}:{$days}:".($subscription['expires_at']?->format('Y-m-d') ?? ''),
            );
        }

        if (\App\Models\PlatformSetting::getValue('alert_expiry', '1') === '1') {
            $this->notifications->notifySuperAdmins(
                'expiry_warning',
                'Subscription expiring soon',
                "{$business->name} expires in {$days} day(s).",
                route('superadmin.businesses.show', $business),
                "expiry_warning_admin:{$business->id}:{$days}:".($subscription['expires_at']?->format('Y-m-d') ?? ''),
            );
        }
    }
}