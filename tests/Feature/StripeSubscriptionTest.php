<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\PlatformStripeConfig;
use App\Models\SubscriptionPlan;
use App\Models\SuperAdmin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StripeSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_owner_can_open_subscription_page(): void
    {
        $user = $this->businessUser();

        $this->actingAs($user)
            ->get('/app/subscription')
            ->assertOk()
            ->assertSee('Subscription & billing');
    }

    public function test_super_admin_can_save_stripe_settings(): void
    {
        $admin = SuperAdmin::query()->create([
            'name' => 'Admin',
            'email' => 'admin@test.pk',
            'password' => bcrypt('secret'),
        ]);

        $this->actingAs($admin, 'superadmin')
            ->post('/superadmin/settings/stripe', [
                'payments_enabled' => '1',
                'test_mode' => '1',
                'publishable_key' => 'pk_test_example',
                'secret_key' => 'sk_test_example',
                'webhook_secret' => 'whsec_example',
            ])
            ->assertRedirect();

        $config = PlatformStripeConfig::current()->fresh();
        $this->assertTrue($config->payments_enabled);
        $this->assertSame('pk_test_example', $config->publishable_key);
        $this->assertSame('sk_test_example', $config->getDecryptedSecretKey());
    }

    public function test_checkout_requires_stripe_configuration(): void
    {
        $user = $this->businessUser();
        $plan = SubscriptionPlan::query()->first();

        $this->actingAs($user)
            ->post('/app/subscription/checkout', ['plan_id' => $plan->id])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    private function businessUser(): User
    {
        $plan = SubscriptionPlan::query()->create([
            'code' => 'P-STRIPE', 'name' => 'Growth', 'price_pkr' => 10000, 'billing_cycle' => 'Monthly',
            'max_retailers' => 50, 'max_bank_uploads' => 20, 'is_active' => true,
        ]);
        $business = Business::query()->create([
            'code' => 'B-STRIPE', 'name' => 'Stripe Biz', 'owner_name' => 'O', 'email' => 'biz@test.pk',
            'status' => 'active', 'subscription_plan_id' => $plan->id, 'subscription_status' => 'active',
        ]);

        return User::query()->create([
            'business_id' => $business->id,
            'name' => 'Owner',
            'email' => 'owner-stripe@test.pk',
            'password' => Hash::make('password'),
            'role' => 'owner',
            'status' => 'active',
        ]);
    }
}