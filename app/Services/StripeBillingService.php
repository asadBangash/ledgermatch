<?php

namespace App\Services;

use App\Models\Business;
use App\Models\PlatformStripeConfig;
use App\Models\SubscriptionPlan;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;
use Stripe\Webhook;

class StripeBillingService
{
    public function config(): PlatformStripeConfig
    {
        return PlatformStripeConfig::current();
    }

    public function isReady(): bool
    {
        return $this->config()->isConfigured();
    }

    public function publishableKey(): ?string
    {
        $config = $this->config();

        return $config->isConfigured() ? $config->publishable_key : null;
    }

    public function client(): StripeClient
    {
        $secret = $this->config()->getDecryptedSecretKey();
        if (! $secret) {
            throw new \RuntimeException('Stripe secret key is not configured.');
        }

        return new StripeClient($secret);
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array
    {
        try {
            $account = $this->client()->accounts->retrieve();
            $label = $account->settings?->dashboard?->display_name ?? ($account->email ?? 'Stripe account');

            return ['ok' => true, 'message' => 'Connected to Stripe: '.$label.'.'];
        } catch (ApiErrorException $e) {
            return ['ok' => false, 'message' => 'Stripe connection failed: '.$e->getMessage()];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => 'Stripe connection failed: '.$e->getMessage()];
        }
    }

    public function createCheckoutSession(Business $business, SubscriptionPlan $plan, string $successUrl, string $cancelUrl): Session
    {
        if (! $this->isReady()) {
            throw new \RuntimeException('Stripe payments are not enabled.');
        }

        if (! $plan->stripe_price_id) {
            throw new \RuntimeException('This plan is not linked to a Stripe Price ID yet. Contact platform support.');
        }

        $customerId = $this->ensureCustomer($business);

        return $this->client()->checkout->sessions->create([
            'customer' => $customerId,
            'mode' => 'subscription',
            'line_items' => [
                ['price' => $plan->stripe_price_id, 'quantity' => 1],
            ],
            'success_url' => $successUrl.'?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $cancelUrl,
            'client_reference_id' => (string) $business->id,
            'metadata' => [
                'business_id' => (string) $business->id,
                'plan_id' => (string) $plan->id,
            ],
            'subscription_data' => [
                'metadata' => [
                    'business_id' => (string) $business->id,
                    'plan_id' => (string) $plan->id,
                ],
            ],
        ]);
    }

    public function fulfillCheckoutSession(string $sessionId): ?Business
    {
        $session = $this->client()->checkout->sessions->retrieve($sessionId, [
            'expand' => ['subscription'],
        ]);

        if ($session->payment_status !== 'paid' && $session->status !== 'complete') {
            return null;
        }

        return $this->activateFromSession($session);
    }

    public function handleWebhookPayload(string $payload, ?string $signature): void
    {
        $secret = $this->config()->getDecryptedWebhookSecret();
        if (! $secret) {
            throw new \RuntimeException('Webhook secret not configured.');
        }

        $event = Webhook::constructEvent($payload, $signature ?? '', $secret);

        match ($event->type) {
            'checkout.session.completed' => $this->activateFromSession($event->data->object),
            'customer.subscription.updated' => $this->syncSubscription($event->data->object),
            'customer.subscription.deleted' => $this->expireSubscription($event->data->object),
            default => null,
        };
    }

    private function ensureCustomer(Business $business): string
    {
        if ($business->stripe_customer_id) {
            return $business->stripe_customer_id;
        }

        $customer = $this->client()->customers->create([
            'email' => $business->email,
            'name' => $business->name,
            'metadata' => ['business_id' => (string) $business->id],
        ]);

        $business->update(['stripe_customer_id' => $customer->id]);

        return $customer->id;
    }

    private function activateFromSession(Session $session): ?Business
    {
        $businessId = (int) ($session->metadata['business_id'] ?? $session->client_reference_id ?? 0);
        $planId = (int) ($session->metadata['plan_id'] ?? 0);
        if (! $businessId) {
            return null;
        }

        $business = Business::query()->find($businessId);
        $plan = $planId ? SubscriptionPlan::query()->find($planId) : null;
        if (! $business) {
            return null;
        }

        $subscriptionId = is_string($session->subscription)
            ? $session->subscription
            : ($session->subscription->id ?? null);

        $periodEnd = null;
        if ($subscriptionId) {
            $sub = $this->client()->subscriptions->retrieve($subscriptionId);
            $periodEnd = $sub->current_period_end ?? null;
        }

        $this->markBusinessActive($business, $plan, $subscriptionId, $periodEnd);

        if ($session->customer && ! $business->stripe_customer_id) {
            $business->update(['stripe_customer_id' => $session->customer]);
        }

        return $business->fresh();
    }

    private function syncSubscription(object $subscription): void
    {
        $businessId = (int) ($subscription->metadata['business_id'] ?? 0);
        if (! $businessId) {
            $business = Business::query()->where('stripe_subscription_id', $subscription->id)->first();
        } else {
            $business = Business::query()->find($businessId);
        }

        if (! $business) {
            return;
        }

        $planId = (int) ($subscription->metadata['plan_id'] ?? 0);
        $plan = $planId ? SubscriptionPlan::query()->find($planId) : $business->plan;

        if (in_array($subscription->status, ['active', 'trialing'], true)) {
            $this->markBusinessActive($business, $plan, $subscription->id, $subscription->current_period_end ?? null);
        } elseif (in_array($subscription->status, ['canceled', 'unpaid', 'past_due'], true)) {
            $business->update([
                'subscription_status' => 'expired',
            ]);
        }
    }

    private function expireSubscription(object $subscription): void
    {
        $business = Business::query()
            ->where('stripe_subscription_id', $subscription->id)
            ->first();

        if ($business) {
            $business->update(['subscription_status' => 'expired']);
        }
    }

    private function markBusinessActive(
        Business $business,
        ?SubscriptionPlan $plan,
        ?string $subscriptionId,
        ?int $periodEndTimestamp,
    ): void {
        $expiresAt = $periodEndTimestamp
            ? now()->createFromTimestamp($periodEndTimestamp)
            : now()->addMonth();

        $business->update([
            'subscription_status' => 'active',
            'subscription_plan_id' => $plan?->id ?? $business->subscription_plan_id,
            'subscription_amount' => $plan?->price_pkr ?? $business->subscription_amount,
            'subscription_cycle' => $plan?->billing_cycle ?? $business->subscription_cycle,
            'subscription_expires_at' => $expiresAt,
            'stripe_subscription_id' => $subscriptionId ?? $business->stripe_subscription_id,
        ]);
    }
}