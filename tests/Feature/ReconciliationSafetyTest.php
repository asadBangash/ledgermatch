<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Retailer;
use App\Models\SenderAlias;
use App\Models\SubscriptionPlan;
use App\Services\AliasLearningService;
use App\Services\ReconciliationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReconciliationSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_exact_amount_does_not_auto_match_without_sender_identity(): void
    {
        $plan = SubscriptionPlan::query()->create([
            'code' => 'P1', 'name' => 'Plan', 'price_pkr' => 100, 'billing_cycle' => 'Monthly',
            'max_retailers' => 10, 'max_bank_uploads' => 5,
        ]);
        $business = Business::query()->create([
            'code' => 'B1', 'name' => 'Biz', 'owner_name' => 'O', 'email' => 'o@test.pk', 'status' => 'active',
            'subscription_plan_id' => $plan->id,
        ]);

        $aizaz = Retailer::query()->create(['business_id' => $business->id, 'name' => 'Aizaz Traders', 'reference_code' => 'AZ-01', 'credit_limit' => 0]);
        $random = Retailer::query()->create(['business_id' => $business->id, 'name' => 'Random Traders', 'reference_code' => 'RT-99', 'credit_limit' => 0]);

        foreach ([$aizaz, $random] as $retailer) {
            Invoice::query()->create([
                'business_id' => $business->id,
                'retailer_id' => $retailer->id,
                'invoice_number' => 'INV-'.$retailer->reference_code,
                'amount' => 5000,
                'date_issued' => now()->subDays(20),
                'due_date' => now()->subDays(5),
                'status' => 'unpaid',
            ]);
        }

        $payment = Payment::query()->create([
            'business_id' => $business->id,
            'transaction_reference' => 'TXN-NO-SENDER-5K',
            'amount' => 5000,
            'date_received' => now(),
            'sender_name_raw' => 'WIRE CREDIT',
            'status' => 'unallocated',
            'entry_type' => 'customer_payment',
            'method' => 'bank_transfer',
        ]);

        app(ReconciliationService::class)->matchPayment($payment->fresh());

        $payment->refresh();
        $this->assertSame('unallocated', $payment->status);
        $this->assertSame(0, $payment->activeAllocations()->count());

        $payment2 = Payment::query()->create([
            'business_id' => $business->id,
            'transaction_reference' => 'TXN-AIZAZ-5K',
            'amount' => 5000,
            'date_received' => now(),
            'sender_name_raw' => 'AIZAZ TRADERS',
            'status' => 'unallocated',
            'entry_type' => 'customer_payment',
            'method' => 'bank_transfer',
        ]);

        app(ReconciliationService::class)->matchPayment($payment2->fresh());
        $payment2->refresh();
        $this->assertContains($payment2->status, ['allocated', 'partially_allocated']);
    }

    public function test_aliases_only_from_trusted_match_types(): void
    {
        $service = app(AliasLearningService::class);
        $this->assertContains('Reference Code', AliasLearningService::TRUSTED_MATCH_TYPES);
        $this->assertNotContains('Weighted Score', AliasLearningService::TRUSTED_MATCH_TYPES);
    }
}