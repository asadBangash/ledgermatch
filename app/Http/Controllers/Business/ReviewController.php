<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\CollectionReminder;
use App\Models\ConfirmationRequest;
use App\Models\Dispute;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Retailer;
use App\Models\SenderAlias;
use App\Services\CollectionReminderService;
use App\Services\CreditLimitService;
use App\Services\RetailerRiskService;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function pending()
    {
        $businessId = auth()->user()->business_id;
        $payments = Payment::query()
            ->with(['hintRetailer', 'allocations'])
            ->where('business_id', $businessId)
            ->where('status', 'pending_confirmation')
            ->latest()
            ->get();

        $requests = ConfirmationRequest::query()
            ->whereIn('payment_id', $payments->pluck('id'))
            ->get()
            ->keyBy('payment_id');

        return view('business.review.pending', compact('payments', 'requests') + [
            'activeView' => 'pending',
            'pageTitle' => 'Pending confirmation',
        ]);
    }

    public function unallocated()
    {
        $businessId = auth()->user()->business_id;
        $payments = Payment::query()
            ->with(['hintRetailer', 'assignedRetailer'])
            ->where('business_id', $businessId)
            ->where('entry_type', 'customer_payment')
            ->whereIn('status', ['unallocated', 'partially_allocated'])
            ->latest()
            ->paginate(20);

        $retailers = Retailer::query()->where('business_id', $businessId)->orderBy('name')->get(['id', 'name']);

        return view('business.review.unallocated', compact('payments', 'retailers') + [
            'activeView' => 'unallocated',
            'pageTitle' => 'Unallocated cash',
        ]);
    }

    public function disputes()
    {
        $disputes = Dispute::query()
            ->with('payment')
            ->where('business_id', auth()->user()->business_id)
            ->latest()
            ->paginate(20);

        return view('business.review.disputes', compact('disputes') + [
            'activeView' => 'disputes',
            'pageTitle' => 'Disputes',
        ]);
    }

    public function aliases()
    {
        $aliases = SenderAlias::query()
            ->with('retailer')
            ->where('business_id', auth()->user()->business_id)
            ->latest()
            ->paginate(25);

        return view('business.review.aliases', compact('aliases') + [
            'activeView' => 'aliases',
            'pageTitle' => 'Learned aliases',
        ]);
    }

    public function credit(CreditLimitService $credit)
    {
        $retailers = Retailer::query()->where('business_id', auth()->user()->business_id)->orderBy('name')->get()
            ->map(fn (Retailer $r) => $r->setAttribute('applied_outstanding', $credit->appliedOutstanding($r)));

        return view('business.review.credit', compact('retailers') + [
            'activeView' => 'credit',
            'pageTitle' => 'Credit limits',
        ]);
    }

    public function risk(RetailerRiskService $risk)
    {
        $retailers = Retailer::query()->where('business_id', auth()->user()->business_id)->orderByDesc('risk_score')->get();
        foreach ($retailers as $retailer) {
            $risk->refresh($retailer);
        }
        $retailers = Retailer::query()->where('business_id', auth()->user()->business_id)->orderByDesc('risk_score')->get();

        return view('business.review.risk', compact('retailers') + [
            'activeView' => 'risk',
            'pageTitle' => 'Retailer risk',
        ]);
    }

    public function aging()
    {
        $invoices = Invoice::query()
            ->with('retailer')
            ->where('business_id', auth()->user()->business_id)
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->orderBy('date_issued')
            ->get();

        return view('business.review.aging', compact('invoices') + [
            'activeView' => 'aging',
            'pageTitle' => 'Outstanding & aging',
        ]);
    }

    public function reminders(CollectionReminderService $service)
    {
        $businessId = auth()->user()->business_id;
        $overdue = $service->overdueInvoices($businessId);
        $drafts = CollectionReminder::query()->where('business_id', $businessId)->latest()->limit(20)->get();

        return view('business.review.reminders', compact('overdue', 'drafts') + [
            'activeView' => 'reminders',
            'pageTitle' => 'Reminders',
        ]);
    }

    public function draftReminder(Request $request, CollectionReminderService $service)
    {
        $data = $request->validate([
            'invoice_id' => ['required', 'exists:invoices,id'],
            'language' => ['required', 'in:English,Urdu,Roman Urdu'],
        ]);

        $invoice = Invoice::query()->where('business_id', auth()->user()->business_id)->findOrFail($data['invoice_id']);
        $service->draftForInvoice($invoice, $data['language']);

        return back()->with('status', 'Reminder draft created.');
    }

    public function ask()
    {
        return view('business.review.ask', [
            'activeView' => 'ask',
            'pageTitle' => 'Ask Your Ledger',
        ]);
    }

    public function reports()
    {
        $businessId = auth()->user()->business_id;
        $unallocated = Payment::query()->where('business_id', $businessId)->where('status', 'unallocated')->get()->sum(fn ($p) => (float) $p->unallocatedRemainder());
        $highRisk = Retailer::query()->where('business_id', $businessId)->where('risk_label', 'high')->count();

        return view('business.review.reports', compact('unallocated', 'highRisk') + [
            'activeView' => 'reports',
            'pageTitle' => 'Reports',
        ]);
    }

    public function settings()
    {
        $business = auth()->user()->business;

        return view('business.review.settings', compact('business') + [
            'activeView' => 'settings',
            'pageTitle' => 'Business settings',
        ]);
    }

    public function updateSettings(Request $request)
    {
        $business = auth()->user()->business;
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'city' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);
        $business->update($data);

        return back()->with('status', 'Business settings saved.');
    }

    public function profile()
    {
        return view('business.review.profile', [
            'activeView' => 'profile',
            'pageTitle' => 'Owner profile',
            'user' => auth()->user(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = auth()->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);
        $user->update($data);

        return back()->with('status', 'Profile updated.');
    }

    public function confirmationPreview()
    {
        $token = ConfirmationRequest::query()
            ->where('status', 'open')
            ->whereHas('payment', fn ($q) => $q->where('business_id', auth()->user()->business_id))
            ->latest()
            ->value('token');

        return view('business.review.retailerportal', compact('token') + [
            'activeView' => 'retailerportal',
            'pageTitle' => 'Retailer confirmation',
        ]);
    }
}