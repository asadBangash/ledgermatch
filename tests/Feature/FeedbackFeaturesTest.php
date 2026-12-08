<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Retailer;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FeedbackFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function businessWithOwner(): array
    {
        $plan = SubscriptionPlan::query()->create([
            'code' => 'T-1', 'name' => 'Test', 'price_pkr' => 1000,
            'billing_cycle' => 'Monthly', 'max_retailers' => 10, 'max_bank_uploads' => 5,
        ]);
        $business = Business::query()->create([
            'code' => 'BIZ-T', 'name' => 'Test Biz', 'owner_name' => 'Owner',
            'email' => 'owner@test.pk', 'status' => 'active', 'subscription_plan_id' => $plan->id,
        ]);
        $user = User::query()->create([
            'business_id' => $business->id,
            'name' => 'Owner',
            'email' => 'owner@test.pk',
            'password' => Hash::make('password'),
            'role' => 'owner',
            'status' => 'active',
        ]);

        return [$business, $user];
    }

    public function test_business_owner_can_update_credit_limit_for_own_retailer(): void
    {
        [$business, $user] = $this->businessWithOwner();
        $retailer = Retailer::query()->create([
            'business_id' => $business->id,
            'name' => 'My Shop',
            'reference_code' => 'MS-001',
            'credit_limit' => 50000,
        ]);

        $this->actingAs($user)
            ->patchJson('/app/credit-limits/'.$retailer->id, ['credit_limit' => 75000])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertEquals('75000.00', $retailer->fresh()->credit_limit);
    }

    public function test_ask_ledger_returns_scoped_json_answer(): void
    {
        [, $user] = $this->businessWithOwner();

        $this->actingAs($user)
            ->postJson('/app/ask/query', ['question_key' => 'unpaid-invoices'])
            ->assertOk()
            ->assertJsonStructure(['type', 'title', 'summary']);
    }
}