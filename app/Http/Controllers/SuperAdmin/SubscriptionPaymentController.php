<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPayment;
use App\Services\NotificationService;
use App\Services\SubscriptionLifecycleService;
use Illuminate\Http\Request;

class SubscriptionPaymentController extends Controller
{
    public function index()
    {
        $pending = SubscriptionPayment::query()
            ->with(['business', 'plan'])
            ->where('status', 'pending')
            ->latest()
            ->get();

        $history = SubscriptionPayment::query()
            ->with(['business', 'plan', 'reviewer'])
            ->where('status', '!=', 'pending')
            ->latest()
            ->limit(50)
            ->get();

        return view('superadmin.payments.index', [
            'activeView' => 'adminPayments',
            'pageTitle' => 'Subscription payments',
            'pending' => $pending,
            'history' => $history,
        ]);
    }

    public function approve(SubscriptionPayment $payment, SubscriptionLifecycleService $lifecycle)
    {
        if ($payment->status !== 'pending') {
            return back()->with('error', 'This payment was already reviewed.');
        }

        $payment->update([
            'status' => 'approved',
            'reviewed_by' => auth('superadmin')->id(),
            'reviewed_at' => now(),
        ]);

        $lifecycle->approvePayment($payment->business, $payment->plan, auth('superadmin')->user());

        return back()->with('status', 'Payment approved and plan activated.');
    }

    public function reject(SubscriptionPayment $payment, Request $request, NotificationService $notifications)
    {
        if ($payment->status !== 'pending') {
            return back()->with('error', 'This payment was already reviewed.');
        }

        $data = $request->validate([
            'reject_reason' => ['required', 'string', 'max:500'],
        ]);

        $payment->update([
            'status' => 'rejected',
            'reject_reason' => $data['reject_reason'],
            'reviewed_by' => auth('superadmin')->id(),
            'reviewed_at' => now(),
        ]);

        $owner = $payment->business->users()->where('role', 'owner')->first();
        if ($owner) {
            $notifications->notifyUser(
                $owner,
                'payment_rejected',
                'Payment not accepted',
                $data['reject_reason'],
                route('business.subscription.index'),
                'payment_rejected:'.$payment->id,
            );
        }

        return back()->with('status', 'Payment rejected.');
    }
}