<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Retailer;
use App\Models\SubscriptionPlan;
use App\Models\SuperAdmin;
use App\Models\User;
use App\Services\RetailerRiskService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class LedgerMatchSeeder extends Seeder
{
    public function run(): void
    {
        SuperAdmin::query()->updateOrCreate(
            ['email' => 'superadmin@ledgermatch.pk'],
            ['name' => 'LedgerMatch Super Admin', 'password' => Hash::make('admin2026!'), 'mfa_enabled' => true],
        );

        $plans = [
            [
                'code' => 'FREE', 'name' => 'Free', 'price_pkr' => 0, 'period_days' => 30, 'max_retailers' => 10,
                'max_bank_uploads' => 3, 'max_staff_users' => 1, 'is_free' => true,
                'features' => 'Tier-1 & Tier-2 matching, Aging, Credit limits',
            ],
            [
                'code' => 'GROWTH', 'name' => 'Growth Distributor', 'price_pkr' => 999, 'period_days' => 30,
                'max_retailers' => 300, 'max_bank_uploads' => 100, 'max_staff_users' => 3, 'is_free' => false,
                'feature_alias_learning' => true, 'feature_retailer_self_confirmation' => true, 'feature_reminders' => true,
                'features' => 'Free + alias learning, retailer self-confirmation, reminders',
            ],
            [
                'code' => 'ENTERPRISE', 'name' => 'Enterprise Wholesale', 'price_pkr' => 1499, 'period_days' => 30,
                'max_retailers' => 1500, 'max_bank_uploads' => 500, 'max_staff_users' => 10, 'is_free' => false,
                'feature_alias_learning' => true, 'feature_retailer_self_confirmation' => true, 'feature_reminders' => true,
                'feature_ask_your_ledger' => true, 'feature_priority_exports' => true, 'feature_multi_staff' => true,
                'features' => 'Growth + multi-staff, Ask Your Ledger, priority exports',
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::query()->updateOrCreate(['code' => $plan['code']], $plan + ['billing_cycle' => 'Monthly', 'is_active' => true]);
        }

        $growth = SubscriptionPlan::query()->where('code', 'GROWTH')->first();

        $business = Business::query()->updateOrCreate(
            ['email' => 'assad@rehmandist.pk'],
            [
                'code' => 'BIZ-101',
                'name' => 'Rehman Distributors',
                'owner_name' => 'Assad Rehman',
                'phone' => '+92 300 1234567',
                'city' => 'Peshawar',
                'status' => 'active',
                'subscription_plan_id' => $growth?->id,
                'subscription_status' => 'active',
                'subscription_expires_at' => now()->addMonth(),
                'subscription_amount' => 999,
                'subscription_period_start' => now(),
                'bank_imports_used' => 0,
                'subscription_cycle' => 'Monthly',
                'registered_at' => now()->subMonths(11),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'assad@rehmandist.pk'],
            [
                'business_id' => $business->id,
                'name' => 'Assad Rehman',
                'phone' => '+92 300 1234567',
                'password' => Hash::make('demo1234'),
                'role' => 'owner',
                'status' => 'active',
                'permissions_summary' => 'Full Ledger, Reconciliation, Settings',
            ],
        );

        $retailerSeed = [
            ['name' => 'Ali Traders', 'reference_code' => 'AT-045', 'phone' => '03001234567', 'email' => 'ali.traders@example.pk', 'credit_limit' => 200000],
            ['name' => 'Malik Karyana Store', 'reference_code' => 'MK-021', 'phone' => '03007654321', 'email' => 'malik.store@example.pk', 'credit_limit' => 150000],
            ['name' => 'New Star Store', 'reference_code' => 'NS-018', 'phone' => '03004567890', 'email' => 'newstar@example.pk', 'credit_limit' => 180000],
        ];

        $risk = app(RetailerRiskService::class);

        foreach ($retailerSeed as $row) {
            $retailer = Retailer::query()->updateOrCreate(
                ['business_id' => $business->id, 'reference_code' => $row['reference_code']],
                $row + ['business_id' => $business->id],
            );

            if (! Invoice::query()->where('business_id', $business->id)->where('retailer_id', $retailer->id)->exists()) {
                Invoice::query()->create([
                    'business_id' => $business->id,
                    'retailer_id' => $retailer->id,
                    'invoice_number' => 'INV-'.str_replace('-', '', $row['reference_code']),
                    'amount' => 182000,
                    'date_issued' => now()->subDays(40),
                    'due_date' => now()->subDays(10),
                    'status' => 'unpaid',
                ]);
            }

            $risk->refresh($retailer);

            if ($row['reference_code'] === 'AT-045') {
                $retailer->update([
                    'portal_enabled' => true,
                    'password' => 'retailer1234',
                ]);
            }
        }

        if (! Payment::query()->where('business_id', $business->id)->where('transaction_reference', 'TXN-DEMO-2041')->exists()) {
            Payment::query()->create([
                'business_id' => $business->id,
                'transaction_reference' => 'TXN-DEMO-2041',
                'amount' => 50000,
                'date_received' => now()->subDays(3),
                'sender_name_raw' => 'ALI TRADERS PESH',
                'narration_text' => 'Payment ref AT-045 partial',
                'method' => 'bank_transfer',
                'status' => 'unallocated',
            ]);
        }

        Business::query()->updateOrCreate(
            ['email' => 'kamran@sulemantrade.pk'],
            [
                'code' => 'BIZ-105',
                'name' => 'Suleman Trading Co.',
                'owner_name' => 'Kamran Suleman',
                'phone' => '+92 301 6645201',
                'city' => 'Peshawar',
                'status' => 'suspended',
                'subscription_plan_id' => $growth?->id,
                'subscription_status' => 'expired',
                'subscription_expires_at' => now()->subMonth(),
                'subscription_amount' => 18500,
            ],
        );
    }
}