<?php

namespace App\Http\Controllers\Retailer;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PaymentAllocation;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $retailer = auth('retailer')->user();
        $retailer->load('business');

        $invoices = Invoice::query()
            ->where('retailer_id', $retailer->id)
            ->orderByDesc('date_issued')
            ->paginate(15, ['*'], 'invoice_page');

        $outstanding = Invoice::query()
            ->where('retailer_id', $retailer->id)
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->get()
            ->sum(fn (Invoice $i) => (float) $i->outstandingBalance());

        $payments = PaymentAllocation::query()
            ->with(['payment', 'invoice'])
            ->whereNull('reversed_at')
            ->whereHas('invoice', fn ($q) => $q->where('retailer_id', $retailer->id))
            ->latest()
            ->paginate(15, ['*'], 'payment_page');

        return view('retailer.dashboard', [
            'retailer' => $retailer,
            'business' => $retailer->business,
            'invoices' => $invoices,
            'payments' => $payments,
            'outstanding' => $outstanding,
        ]);
    }
}