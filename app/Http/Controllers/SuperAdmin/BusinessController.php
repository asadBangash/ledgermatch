<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Retailer;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\AdminDisplay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BusinessController extends Controller
{
    public function index(Request $request)
    {
        $q = strtolower($request->string('q')->toString());
        $status = $request->string('status')->toString();

        $businesses = Business::query()
            ->with('plan')
            ->withCount(['retailers', 'invoices'])
            ->when($q, fn ($query) => $query->where(function ($inner) use ($q) {
                $inner->whereRaw('LOWER(name) like ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(owner_name) like ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(email) like ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(city) like ?', ["%{$q}%"]);
            }))
            ->when($status && $status !== 'all', function ($query) use ($status) {
                $map = ['Active' => 'active', 'Suspended' => 'suspended', 'Inactive' => 'deactivated'];
                $query->where('status', $map[$status] ?? strtolower($status));
            })
            ->orderBy('name')
            ->get();

        $total = Business::count();

        return view('superadmin.businesses.index', [
            'activeView' => 'adminBusinesses',
            'pageTitle' => 'Business Management',
            'businesses' => $businesses,
            'total' => $total,
            'plans' => SubscriptionPlan::query()->where('is_active', true)->orderBy('name')->get(),
            'filters' => ['q' => $request->get('q'), 'status' => $status ?: 'all'],
        ]);
    }

    public function store(Request $request, AuditLogService $audit)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'owner_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:businesses,email', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:32'],
            'city' => ['required', 'string', 'max:80'],
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
        ]);

        $plan = SubscriptionPlan::query()->findOrFail($data['subscription_plan_id']);
        $admin = auth('superadmin')->user();

        DB::transaction(function () use ($data, $plan, $admin, $audit) {
            $business = Business::query()->create([
                'code' => 'BIZ-'.Str::upper(Str::random(6)),
                'name' => $data['name'],
                'owner_name' => $data['owner_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'city' => $data['city'],
                'status' => 'active',
                'subscription_plan_id' => $plan->id,
                'subscription_status' => 'active',
                'subscription_expires_at' => now()->addMonth(),
                'subscription_amount' => $plan->price_pkr,
                'subscription_cycle' => 'Monthly',
                'registered_at' => now(),
            ]);

            User::query()->create([
                'business_id' => $business->id,
                'name' => $data['owner_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make(Str::password(12)),
                'role' => 'owner',
                'status' => 'active',
                'permissions_summary' => 'Full Ledger, Reconciliation, Settings',
            ]);

            $audit->log(
                'Business Management',
                "Created business account {$business->name} on {$plan->name}",
                $admin,
                $business->id,
                'Super Admin',
            );
        });

        return back()->with('status', "Registered {$data['name']}.");
    }

    public function toggleStatus(Business $business, AuditLogService $audit)
    {
        $business->status = $business->status === 'active' ? 'suspended' : 'active';
        $business->save();

        $label = AdminDisplay::businessStatusLabel($business);
        $audit->log(
            'Business Management',
            "Changed {$business->name} status to {$label}",
            auth('superadmin')->user(),
            $business->id,
            'Super Admin',
        );

        return back()->with('status', "{$business->name} is now {$label}.");
    }

    public function show(Business $business)
    {
        return view('superadmin.businesses.show', [
            'activeView' => 'adminBusinesses',
            'pageTitle' => 'Business Management',
            'business' => $business->load('plan'),
            'retailers' => Retailer::query()->where('business_id', $business->id)->count(),
            'invoices' => Invoice::query()->where('business_id', $business->id)->count(),
            'payments' => self::paymentSummary($business),
        ]);
    }

    public static function paymentSummary(Business $business): string
    {
        $sum = Payment::query()->where('business_id', $business->id)->sum('amount');

        return 'Rs. '.number_format((float) $sum, 0);
    }
}