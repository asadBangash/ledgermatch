<?php

namespace Tests\Feature;

use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_log_in(): void
    {
        SubscriptionPlan::query()->create([
            'code' => 'FREE',
            'name' => 'Free',
            'price_pkr' => 0,
            'period_days' => 30,
            'billing_cycle' => 'Monthly',
            'max_retailers' => 10,
            'max_bank_uploads' => 3,
            'max_staff_users' => 1,
            'is_active' => true,
            'is_free' => true,
        ]);

        $this->post('/register', [
            'owner_name' => 'Tariq Mahmood',
            'business_name' => 'Khyber Wholesale',
            'phone' => '+92 300 1234567',
            'email' => 'tariq@khyber.pk',
            'city' => 'Peshawar',
            'password' => 'secure-pass-1',
            'password_confirmation' => 'secure-pass-1',
        ])->assertRedirect(route('business.dashboard'));

        $this->assertDatabaseHas('users', ['email' => 'tariq@khyber.pk', 'status' => 'active']);

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'tariq@khyber.pk',
            'password' => 'secure-pass-1',
        ])->assertRedirect(route('business.dashboard'));

        $this->assertAuthenticatedAs(User::query()->where('email', 'tariq@khyber.pk')->first());
    }

    public function test_login_page_does_not_offer_demo_business_shortcut(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Demo Business User', false);
    }
}