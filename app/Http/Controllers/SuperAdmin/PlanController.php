<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\SubscriptionPlan;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlanController extends Controller
{
    public function index(Request $request)
    {
        $subFilter = $request->string('sub_status')->toString();

        return view('superadmin.plans.index', [
            'activeView' => 'adminPlans',
            'pageTitle' => 'Plans & Subscriptions',
            'plans' => SubscriptionPlan::query()->orderBy('price_pkr')->get(),
            'businesses' => Business::query()
                ->with('plan')
                ->when($subFilter && $subFilter !== 'all', fn ($q) => $q->where('subscription_status', strtolower($subFilter)))
                ->orderBy('name')
                ->get(),
            'subFilter' => $subFilter ?: 'all',
        ]);
    }

    public function store(Request $request, AuditLogService $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price_pkr' => ['required', 'numeric', 'min:0'],
            'max_retailers' => ['required', 'integer', 'min:1'],
            'max_bank_uploads' => ['required', 'integer', 'min:1'],
            'features' => ['nullable', 'string'],
        ]);

        $plan = SubscriptionPlan::query()->create([
            'code' => 'PLN-'.Str::upper(Str::random(4)),
            'name' => $data['name'],
            'price_pkr' => $data['price_pkr'],
            'billing_cycle' => 'Monthly',
            'max_retailers' => $data['max_retailers'],
            'max_bank_uploads' => $data['max_bank_uploads'],
            'features' => $data['features'] ?? 'Standard reconciliation suite',
            'is_active' => true,
        ]);

        $audit->log(
            'Plans & Subscriptions',
            "Created new plan: {$plan->name}",
            auth('superadmin')->user(),
            actorLabel: 'Super Admin',
        );

        return back()->with('status', "Created plan \"{$plan->name}\".");
    }

    public function update(SubscriptionPlan $plan, Request $request, AuditLogService $audit)
    {
        $data = $request->validate([
            'price_pkr' => ['required', 'numeric', 'min:0'],
            'max_retailers' => ['required', 'integer', 'min:1'],
            'features' => ['nullable', 'string'],
            'stripe_price_id' => ['nullable', 'string', 'max:120'],
        ]);

        $plan->update($data);

        $audit->log(
            'Plans & Subscriptions',
            'Updated '.$plan->name.' pricing to Rs. '.number_format((float) $plan->price_pkr, 0),
            auth('superadmin')->user(),
            actorLabel: 'Super Admin',
        );

        return back()->with('status', "Updated {$plan->name}.");
    }

    public function toggleSubscription(Business $business, AuditLogService $audit)
    {
        $business->subscription_status = $business->subscription_status === 'active' ? 'expired' : 'active';
        if ($business->subscription_status === 'active') {
            $business->subscription_expires_at = now()->addYear();
        }
        $business->save();

        $label = ucfirst($business->subscription_status);
        $audit->log(
            'Plans & Subscriptions',
            "Updated {$business->name} subscription to {$label}",
            auth('superadmin')->user(),
            $business->id,
            'Super Admin',
        );

        return back()->with('status', "{$business->name} subscription marked {$label}.");
    }
}