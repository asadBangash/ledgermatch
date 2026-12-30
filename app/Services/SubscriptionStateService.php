<?php

namespace App\Services;

use App\Models\Business;
use App\Models\SubscriptionPlan;
use Carbon\Carbon;

class SubscriptionStateService
{
    public const STATE_FREE = 'free';

    public const STATE_ACTIVE = 'active';

    public const STATE_GRACE = 'grace';

    public const STATE_EXPIRED = 'expired';

    public const GRACE_DAYS = 3;

    public function freePlan(): ?SubscriptionPlan
    {
        return SubscriptionPlan::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('is_free', true)->orWhere('price_pkr', 0))
            ->orderBy('id')
            ->first();
    }

    /** @return array{state: string, plan: SubscriptionPlan|null, expires_at: ?Carbon, days_until_expiry: ?int, in_grace: bool} */
    public function getSubscriptionState(Business $business): array
    {
        $business->loadMissing('plan');
        $plan = $business->plan;
        $expiresAt = $business->subscription_expires_at
            ? Carbon::parse($business->subscription_expires_at)->endOfDay()
            : null;

        if (! $plan || $plan->is_free || (float) $plan->price_pkr <= 0 || $expiresAt === null) {
            return [
                'state' => self::STATE_FREE,
                'plan' => $plan ?? $this->freePlan(),
                'expires_at' => null,
                'days_until_expiry' => null,
                'in_grace' => false,
            ];
        }

        $now = now();
        if ($now->lte($expiresAt)) {
            return [
                'state' => self::STATE_ACTIVE,
                'plan' => $plan,
                'expires_at' => $expiresAt,
                'days_until_expiry' => (int) $now->diffInDays($expiresAt, false),
                'in_grace' => false,
            ];
        }

        $graceEnds = $expiresAt->copy()->addDays(self::GRACE_DAYS);
        if ($now->lte($graceEnds)) {
            return [
                'state' => self::STATE_GRACE,
                'plan' => $plan,
                'expires_at' => $expiresAt,
                'days_until_expiry' => (int) $now->diffInDays($expiresAt, false),
                'in_grace' => true,
            ];
        }

        return [
            'state' => self::STATE_EXPIRED,
            'plan' => $plan,
            'expires_at' => $expiresAt,
            'days_until_expiry' => (int) $now->diffInDays($expiresAt, false),
            'in_grace' => false,
        ];
    }

    /** Plan whose limits apply (paid active/grace keeps paid plan; expired uses Free). */
    public function effectivePlan(Business $business): ?SubscriptionPlan
    {
        $state = $this->getSubscriptionState($business);

        if ($state['state'] === self::STATE_EXPIRED) {
            return $this->freePlan() ?? $state['plan'];
        }

        return $state['plan'] ?? $this->freePlan();
    }

    public function displayLabel(Business $business): string
    {
        if ($business->status === 'suspended') {
            return 'Suspended';
        }

        return match ($this->getSubscriptionState($business)['state']) {
            self::STATE_FREE => 'Free',
            self::STATE_ACTIVE => 'Active',
            self::STATE_GRACE => 'Grace period',
            self::STATE_EXPIRED => 'Expired (Free limits)',
            default => 'Unknown',
        };
    }
}