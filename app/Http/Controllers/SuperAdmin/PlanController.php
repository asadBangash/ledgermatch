<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\SubscriptionPlan;
use App\Services\AuditLogService;
use App\Services\SubscriptionStateService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlanController extends Controller
{
    public function index(Request $request, SubscriptionStateService $state)
    {
        return view('superadmin.plans.index', [
            'activeView' => 'adminPlans',
            'pageTitle' => 'Plans & Subscriptions',
            'plans' => SubscriptionPlan::query()->orderBy('price_pkr')->get(),
            'businesses' => Business::query()->with('plan')->orderBy('name')->get(),
            'stateService' => $state,
            'subFilter' => 'all',
        ]);
    }

    public function store(Request $request, AuditLogService $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price_pkr' => ['required', 'numeric', 'min:0'],
            'period_days' => ['required', 'integer', 'min:1'],
            'max_retailers' => ['required', 'integer', 'min:1'],
            'max_bank_uploads' => ['required', 'integer', 'min:1'],
            'max_staff_users' => ['required', 'integer', 'min:1'],
            'features' => ['nullable', 'string'],
        ]);

        $plan = SubscriptionPlan::query()->create([
            'code' => 'PLN-'.Str::upper(Str::random(4)),
            'name' => $data['name'],
            'price_pkr' => $data['price_pkr'],
            'period_days' => $data['period_days'],
            'billing_cycle' => 'Monthly',
            'max_retailers' => $data['max_retailers'],
            'max_bank_uploads' => $data['max_bank_uploads'],
            'max_staff_users' => $data['max_staff_users'],
            'features' => $data['features'] ?? 'Standard reconciliation suite',
            'is_active' => true,
            'is_free' => (float) $data['price_pkr'] <= 0,
            ...$this->featureFlagsFromRequest($request),
        ]);

        $audit->log('Plans & Subscriptions', "Created new plan: {$plan->name}", auth('superadmin')->user(), actorLabel: 'Super Admin');

        return back()->with('status', "Created plan \"{$plan->name}\".");
    }

    public function update(SubscriptionPlan $plan, Request $request, AuditLogService $audit)
    {
        $data = $request->validate([
            'price_pkr' => ['required', 'numeric', 'min:0'],
            'period_days' => ['required', 'integer', 'min:1'],
            'max_retailers' => ['required', 'integer', 'min:1'],
            'max_bank_uploads' => ['required', 'integer', 'min:1'],
            'max_staff_users' => ['required', 'integer', 'min:1'],
            'features' => ['nullable', 'string'],
            'stripe_price_id' => ['nullable', 'string', 'max:120'],
        ]);

        $plan->update([
            ...$data,
            'is_free' => (float) $data['price_pkr'] <= 0,
            ...$this->featureFlagsFromRequest($request),
        ]);

        $audit->log(
            'Plans & Subscriptions',
            'Updated '.$plan->name.' pricing to Rs. '.number_format((float) $plan->price_pkr, 0),
            auth('superadmin')->user(),
            actorLabel: 'Super Admin',
        );

        return back()->with('status', "Updated {$plan->name}.");
    }

    /** @return array<string, bool> */
    private function featureFlagsFromRequest(Request $request): array
    {
        return [
            'feature_alias_learning' => $request->boolean('feature_alias_learning'),
            'feature_retailer_self_confirmation' => $request->boolean('feature_retailer_self_confirmation'),
            'feature_reminders' => $request->boolean('feature_reminders'),
            'feature_ask_your_ledger' => $request->boolean('feature_ask_your_ledger'),
            'feature_priority_exports' => $request->boolean('feature_priority_exports'),
            'feature_multi_staff' => $request->boolean('feature_multi_staff'),
        ];
    }
}