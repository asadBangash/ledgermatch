<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BusinessAuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password']], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Invalid business credentials.']);
        }

        $request->session()->regenerate();
        $user = Auth::user();

        if (! $user->business_id || ! $user->isActive()) {
            Auth::logout();

            return back()->withErrors(['email' => 'This workspace is inactive or suspended.']);
        }

        return redirect()->intended(route('business.dashboard'));
    }

    public function demoLogin(Request $request, AuditLogService $audit)
    {
        $user = User::query()->where('email', 'assad@rehmandist.pk')->firstOrFail();

        Auth::login($user);
        $request->session()->regenerate();

        $audit->log('User Management', 'Signed in via Demo Business User shortcut', $user, $user->business_id);

        return redirect()->route('business.dashboard')->with('status', 'Signed in as Demo Business User (Rehman Distributors).');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request, AuditLogService $audit)
    {
        $data = $request->validate([
            'owner_name' => ['required', 'string', 'max:120'],
            'business_name' => ['required', 'string', 'max:180'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['required', 'email', 'max:180', 'unique:users,email', 'unique:businesses,email'],
            'city' => ['required', 'string', 'max:80'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $plan = SubscriptionPlan::query()->where('name', 'Starter Wholesale')->first();

        $user = DB::transaction(function () use ($data, $plan) {
            $business = Business::query()->create([
                'code' => 'BIZ-'.Str::upper(Str::random(6)),
                'name' => $data['business_name'],
                'owner_name' => $data['owner_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'city' => $data['city'],
                'status' => 'active',
                'subscription_plan_id' => $plan?->id,
                'subscription_status' => 'active',
                'subscription_expires_at' => now()->addYear(),
                'subscription_amount' => $plan?->price_pkr ?? 8500,
                'subscription_cycle' => 'Monthly',
                'registered_at' => now(),
            ]);

            return User::query()->create([
                'business_id' => $business->id,
                'name' => $data['owner_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'role' => 'owner',
                'status' => 'active',
                'permissions_summary' => 'Full Ledger, Reconciliation, Settings',
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        $audit->log(
            'Business Management',
            'Registered new business workspace: '.$data['business_name'].' ('.$data['city'].')',
            $user,
            $user->business_id,
            'Self-Registration',
        );

        return redirect()->route('business.dashboard')->with('status', 'Workspace created for '.$data['business_name'].'.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Logged out to login options.');
    }
}