<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PlatformStripeConfig;
use App\Services\AuditLogService;
use App\Services\StripeBillingService;
use Illuminate\Http\Request;

class StripeController extends Controller
{
    public function update(Request $request, AuditLogService $audit)
    {
        $data = $request->validate([
            'publishable_key' => ['nullable', 'string', 'max:255'],
            'secret_key' => ['nullable', 'string', 'max:255'],
            'webhook_secret' => ['nullable', 'string', 'max:255'],
        ]);

        if ($request->filled('publishable_key') && ! str_starts_with($request->input('publishable_key'), 'pk_')) {
            return back()->withErrors(['publishable_key' => 'Publishable key must start with pk_.']);
        }
        if ($request->filled('secret_key') && ! str_starts_with($request->input('secret_key'), 'sk_')) {
            return back()->withErrors(['secret_key' => 'Secret key must start with sk_.']);
        }

        $stripe = PlatformStripeConfig::current();
        $stripe->fill([
            'payments_enabled' => $request->has('payments_enabled'),
            'test_mode' => $request->has('test_mode'),
            'publishable_key' => $data['publishable_key'] ?? $stripe->publishable_key,
        ]);

        if ($request->filled('secret_key')) {
            $stripe->secret_key = $request->input('secret_key');
        }
        if ($request->filled('webhook_secret')) {
            $stripe->webhook_secret = $request->input('webhook_secret');
        }

        $stripe->save();

        $audit->log(
            'Platform Settings',
            'Updated Stripe subscription billing configuration',
            auth('superadmin')->user(),
            actorLabel: 'Super Admin',
        );

        return back()->with('status', 'Stripe billing settings saved.');
    }

    public function testConnection(StripeBillingService $billing)
    {
        if (! $billing->config()->getDecryptedSecretKey()) {
            return back()->with('error', 'Add a Stripe secret key before testing the connection.');
        }

        $result = $billing->testConnection();
        $stripe = PlatformStripeConfig::current();
        $stripe->update([
            'last_connection_test_at' => now(),
            'last_connection_test_ok' => $result['ok'],
        ]);

        return back()->with($result['ok'] ? 'status' : 'error', $result['message']);
    }
}