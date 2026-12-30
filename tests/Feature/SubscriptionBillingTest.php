<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\SuperAdmin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubscriptionBillingTest extends TestCase
{
    use RefreshDatabase;

    private function seedPlans(): void
    {
        SubscriptionPlan::query()->create([
            'code' => 'FREE', 'name' => 'Free', 'price_pkr' => 0, 'period_days' => 30,
            'max_retailers' => 10, 'max_bank_uploads' => 3, 'max_staff_users' => 1,
            'is_active' => true, 'is_free' => true,
        ]);
        SubscriptionPlan::query()->create([
            'code' => 'GROWTH', 'name' => 'Growth Distributor', 'price_pkr' => 999, 'period_days' => 30,
            'max_retailers' => 300, 'max_bank_uploads' => 100, 'max_staff_users' => 3,
            'is_active' => true, 'feature_reminders' => true,
        ]);
    }

    private function makeBusinessWithOwner(string $email = 'o@test.pk'): array
    {
        $freeId = SubscriptionPlan::query()->where('code', 'FREE')->value('id');
        $business = Business::query()->create([
            'code' => 'BIZ-'.random_int(1000, 9999),
            'name' => 'Test Biz',
            'owner_name' => 'Owner',
            'email' => $email,
            'status' => 'active',
            'subscription_plan_id' => $freeId,
            'subscription_status' => 'active',
            'subscription_expires_at' => null,
            'subscription_amount' => 0,
            'subscription_cycle' => 'Monthly',
            'registered_at' => now(),
        ]);
        $user = User::query()->create([
            'business_id' => $business->id,
            'name' => 'Owner',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'owner',
            'status' => 'active',
        ]);

        return [$business, $user];
    }

    public function test_registration_assigns_free_plan_without_expiry(): void
    {
        $this->seedPlans();

        $this->post('/register', [
            'owner_name' => 'Owner',
            'business_name' => 'Test Co',
            'phone' => '03001234567',
            'email' => 'owner@test.pk',
            'city' => 'Peshawar',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('business.dashboard'));

        $business = Business::query()->where('email', 'owner@test.pk')->firstOrFail();
        $this->assertNull($business->subscription_expires_at);
        $this->assertSame('Free', $business->plan->name);
    }

    public function test_retailer_limit_blocks_eleventh_retailer(): void
    {
        $this->seedPlans();
        [, $user] = $this->makeBusinessWithOwner();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)->post(route('business.retailers.store'), [
                'name' => "Retailer {$i}",
            ])->assertSessionHasNoErrors();
        }

        $this->actingAs($user)->post(route('business.retailers.store'), [
            'name' => 'Retailer 11',
        ])->assertSessionHasErrors();
    }

    public function test_payment_proof_and_approval_flow(): void
    {
        Storage::fake('local');
        $this->seedPlans();
        $growth = SubscriptionPlan::query()->where('code', 'GROWTH')->first();

        SuperAdmin::query()->create([
            'name' => 'Admin', 'email' => 'admin@test.pk', 'password' => Hash::make('secret'), 'mfa_enabled' => false,
        ]);

        [$business, $owner] = $this->makeBusinessWithOwner('pay@test.pk');

        $this->actingAs($owner)->post(route('business.subscription.payment'), [
            'plan_id' => $growth->id,
            'amount' => 999,
            'txn_id' => 'TXN-UNIQUE-1',
            'paid_at' => now()->toDateString(),
            'proof' => UploadedFile::fake()->image('proof.jpg'),
        ])->assertSessionHas('status');

        $payment = SubscriptionPayment::query()->where('txn_id', 'TXN-UNIQUE-1')->firstOrFail();
        $this->assertSame('pending', $payment->status);

        $admin = SuperAdmin::query()->first();
        $this->actingAs($admin, 'superadmin')
            ->post(route('superadmin.payments.approve', $payment))
            ->assertSessionHas('status');

        $business->refresh();
        $this->assertSame($growth->id, $business->subscription_plan_id);
        $this->assertNotNull($business->subscription_expires_at);
    }

    public function test_duplicate_txn_id_rejected(): void
    {
        Storage::fake('local');
        $this->seedPlans();
        $growth = SubscriptionPlan::query()->where('code', 'GROWTH')->first();
        [$business, $owner] = $this->makeBusinessWithOwner();

        SubscriptionPayment::query()->create([
            'business_id' => $business->id,
            'plan_id' => $growth->id,
            'amount' => 999,
            'txn_id' => 'DUP-1',
            'paid_at' => now(),
            'proof_file' => 'x.jpg',
            'status' => 'approved',
        ]);

        $this->actingAs($owner)->post(route('business.subscription.payment'), [
            'plan_id' => $growth->id,
            'amount' => 999,
            'txn_id' => 'DUP-1',
            'paid_at' => now()->toDateString(),
            'proof' => UploadedFile::fake()->image('p.jpg'),
        ])->assertSessionHasErrors('txn_id');
    }

    public function test_suspended_business_cannot_login(): void
    {
        $this->seedPlans();
        [$business, $user] = $this->makeBusinessWithOwner('s@test.pk');
        $business->update(['status' => 'suspended']);

        $this->post('/login', ['email' => 's@test.pk', 'password' => 'password123'])
            ->assertSessionHasErrors('email');
    }
}