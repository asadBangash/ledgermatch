<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Retailer;
use App\Services\RetailerRiskService;
use App\Services\SubscriptionLimitService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RetailerController extends Controller
{
    public function index(Request $request)
    {
        $businessId = auth()->user()->business_id;
        $q = strtolower($request->string('q')->toString());

        $retailers = Retailer::query()
            ->where('business_id', $businessId)
            ->when($q, fn ($query) => $query->where(function ($inner) use ($q) {
                $inner->whereRaw('LOWER(name) like ?', ["%{$q}%"])
                    ->orWhereRaw('LOWER(reference_code) like ?', ["%{$q}%"]);
            }))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('business.retailers.index', [
            'activeView' => 'retailers',
            'pageTitle' => 'Retailers',
            'retailers' => $retailers,
        ]);
    }

    public function store(Request $request, RetailerRiskService $risk, SubscriptionLimitService $limits)
    {
        $limits->assertCanAddRetailer(auth()->user()->business);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:180'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'known_alternate_accounts' => ['nullable', 'string'],
        ]);

        $businessId = auth()->user()->business_id;
        $code = strtoupper(Str::slug(substr($data['name'], 0, 2), '')).'-'.str_pad((string) (Retailer::query()->where('business_id', $businessId)->count() + 1), 3, '0', STR_PAD_LEFT);

        $retailer = Retailer::query()->create([
            'business_id' => $businessId,
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'reference_code' => $code,
            'credit_limit' => $data['credit_limit'] ?? 0,
            'known_alternate_accounts' => $data['known_alternate_accounts'] ?? null,
        ]);

        $risk->refresh($retailer);

        return back()->with('status', 'Retailer saved.');
    }

    public function update(Request $request, Retailer $retailer, RetailerRiskService $risk)
    {
        $this->authorizeRetailer($retailer);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:180'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'known_alternate_accounts' => ['nullable', 'string'],
            'portal_enabled' => ['nullable', 'boolean'],
            'portal_password' => ['nullable', 'string', 'min:6', 'max:120'],
        ]);

        $payload = collect($data)->except(['portal_password'])->all();
        $payload['portal_enabled'] = $request->boolean('portal_enabled');
        if ($request->filled('portal_password')) {
            $payload['password'] = $request->input('portal_password');
        }
        $retailer->update($payload);
        $risk->refresh($retailer);

        return back()->with('status', 'Retailer updated.');
    }

    private function authorizeRetailer(Retailer $retailer): void
    {
        abort_unless($retailer->business_id === auth()->user()->business_id, 403);
    }
}