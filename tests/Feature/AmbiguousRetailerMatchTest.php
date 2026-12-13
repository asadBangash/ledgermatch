<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Retailer;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\ReconciliationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AmbiguousRetailerMatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_review_url_returns_not_found(): void
    {
        $user = $this->seedBusinessUser();

        $this->actingAs($user)->get('/app/disputes')->assertNotFound();
    }

    public function test_ambiguous_retailers_leave_payment_unallocated_with_reason(): void
    {
        $user = $this->seedBusinessUser();
        $businessId = $user->business_id;

        $lahore = Retailer::query()->create([
            'business_id' => $businessId,
            'name' => 'Khan Brothers Lahore',
            'reference_code' => 'KB-L',
            'credit_limit' => 0,
        ]);
        $karachi = Retailer::query()->create([
            'business_id' => $businessId,
            'name' => 'Khan Brothers Karachi',
            'reference_code' => 'KB-K',
            'credit_limit' => 0,
        ]);

        foreach ([$lahore, $karachi] as $retailer) {
            Invoice::query()->create([
                'business_id' => $businessId,
                'retailer_id' => $retailer->id,
                'invoice_number' => 'INV-'.$retailer->reference_code,
                'amount' => 8000,
                'date_issued' => now()->subDays(10),
                'due_date' => now()->subDays(2),
                'status' => 'unpaid',
            ]);
        }

        $payment = Payment::query()->create([
            'business_id' => $businessId,
            'transaction_reference' => 'TXN-KHAN-AMB',
            'amount' => 8000,
            'date_received' => now()->subDay(),
            'sender_name_raw' => 'KHAN BROS',
            'status' => 'unallocated',
            'entry_type' => 'customer_payment',
            'method' => 'bank_transfer',
        ]);

        app(ReconciliationService::class)->matchPayment($payment->fresh());
        $payment->refresh();

        $this->assertSame('unallocated', $payment->status);
        $this->assertSame('Ambiguous: two possible retailers', $payment->hint_reasoning);
        $this->assertSame(0, $payment->activeAllocations()->count());
    }

    private function seedBusinessUser(): User
    {
        $plan = SubscriptionPlan::query()->create([
            'code' => 'P1', 'name' => 'Plan', 'price_pkr' => 100, 'billing_cycle' => 'Monthly',
            'max_retailers' => 10, 'max_bank_uploads' => 5,
        ]);
        $business = Business::query()->create([
            'code' => 'B1', 'name' => 'Biz', 'owner_name' => 'O', 'email' => 'o@test.pk', 'status' => 'active',
            'subscription_plan_id' => $plan->id,
        ]);

        return User::factory()->create([
            'business_id' => $business->id,
            'email' => 'owner@test.pk',
            'role' => 'owner',
        ]);
    }
}