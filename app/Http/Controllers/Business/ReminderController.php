<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\BusinessReminderSetting;
use App\Models\CollectionReminder;
use App\Models\Invoice;
use App\Services\ReminderEmailService;
use App\Services\SubscriptionLimitService;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
    public function index(ReminderEmailService $emailService, SubscriptionLimitService $limits)
    {
        $limits->assertFeature(auth()->user()->business, 'reminders', 'Collection reminders');

        $businessId = auth()->user()->business_id;
        $settings = BusinessReminderSetting::forBusiness($businessId);
        $eligible = $emailService->eligibleInvoices($businessId);

        $logBase = CollectionReminder::query()
            ->where('business_id', $businessId)
            ->whereIn('email_status', ['pending', 'sent', 'failed', 'skipped']);

        $historyQuery = (clone $logBase)->with(['retailer', 'invoice']);
        if (request()->filled('status')) {
            $historyQuery->where('email_status', request('status'));
        }
        if (request()->filled('date_from')) {
            $historyQuery->whereDate('created_at', '>=', request('date_from'));
        }
        if (request()->filled('date_to')) {
            $historyQuery->whereDate('created_at', '<=', request('date_to'));
        }

        $history = $historyQuery->latest('id')->paginate(20)->withQueryString();

        $stats = [
            'auto_enabled' => $settings->auto_reminders_enabled,
            'threshold' => $settings->overdue_threshold_days,
            'eligible' => $eligible->count(),
            'sent' => (clone $logBase)->where('email_status', 'sent')->count(),
            'pending' => (clone $logBase)->where('email_status', 'pending')->count(),
            'failed' => (clone $logBase)->where('email_status', 'failed')->count(),
            'last_run' => $settings->last_scheduler_run_at,
        ];

        return view('business.review.reminders', compact('settings', 'eligible', 'history', 'stats') + [
            'activeView' => 'reminders',
            'pageTitle' => 'Reminders',
        ]);
    }

    public function updateSettings(Request $request)
    {
        $businessId = auth()->user()->business_id;
        $settings = BusinessReminderSetting::forBusiness($businessId);

        $data = $request->validate([
            'auto_reminders_enabled' => ['nullable', 'boolean'],
            'overdue_threshold_days' => ['required', 'integer', 'min:1', 'max:365'],
            'cooldown_days' => ['required', 'integer', 'min:1', 'max:90'],
            'email_subject' => ['required', 'string', 'max:180'],
            'email_body_template' => ['required', 'string', 'max:5000'],
            'payment_instructions' => ['nullable', 'string', 'max:2000'],
            'smtp_mode' => ['required', 'in:platform,custom'],
        ]);

        $settings->update([
            ...$data,
            'auto_reminders_enabled' => $request->boolean('auto_reminders_enabled'),
        ]);

        return back()->with('status', 'Reminder settings saved.');
    }

    public function send(Request $request, ReminderEmailService $service, SubscriptionLimitService $limits)
    {
        $limits->assertFeature(auth()->user()->business, 'reminders', 'Collection reminders');

        $data = $request->validate(['invoice_id' => ['required', 'exists:invoices,id']]);
        $invoice = Invoice::query()
            ->where('business_id', auth()->user()->business_id)
            ->findOrFail($data['invoice_id']);

        if (bccomp($invoice->outstandingBalance(), '0', 2) <= 0) {
            return back()->withErrors(['invoice_id' => 'This invoice is fully paid.']);
        }

        $service->queueManualReminder($invoice, auth()->user()->business);

        return back()->with('status', 'Reminder queued for delivery.');
    }

    public function history(Request $request)
    {
        $businessId = auth()->user()->business_id;
        $query = CollectionReminder::query()
            ->with(['retailer', 'invoice'])
            ->where('business_id', $businessId);

        if ($request->filled('retailer_id')) {
            $query->where('retailer_id', $request->integer('retailer_id'));
        }
        if ($request->filled('invoice_id')) {
            $query->where('invoice_id', $request->integer('invoice_id'));
        }
        if ($request->filled('status')) {
            $query->where('email_status', $request->string('status'));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date('date_to'));
        }

        return response()->json($query->latest('id')->limit(100)->get());
    }
}