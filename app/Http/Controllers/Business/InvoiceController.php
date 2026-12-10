<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Retailer;
use App\Services\CreditLimitService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $businessId = auth()->user()->business_id;

        $invoices = Invoice::query()
            ->with('retailer')
            ->where('business_id', $businessId)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('date_issued')
            ->paginate(20)
            ->withQueryString();

        return view('business.invoices.index', [
            'activeView' => 'invoices',
            'pageTitle' => 'Invoices',
            'invoices' => $invoices,
        ]);
    }

    public function create()
    {
        $retailers = Retailer::query()->where('business_id', auth()->user()->business_id)->orderBy('name')->get();

        return view('business.invoices.create', [
            'activeView' => 'invoiceform',
            'pageTitle' => 'Create invoice',
            'retailers' => $retailers,
            'nextNumber' => 'INV-'.(Invoice::query()->where('business_id', auth()->user()->business_id)->count() + 1100),
        ]);
    }

    public function store(Request $request, CreditLimitService $credit)
    {
        $data = $request->validate([
            'retailer_id' => ['required', 'exists:retailers,id'],
            'invoice_number' => ['required', 'string', 'max:60'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'date_issued' => ['required', 'date'],
        ]);

        $businessId = auth()->user()->business_id;
        $retailer = Retailer::query()->where('business_id', $businessId)->findOrFail($data['retailer_id']);

        if (Invoice::query()->where('business_id', $businessId)->where('invoice_number', $data['invoice_number'])->exists()) {
            return back()->withErrors(['invoice_number' => 'Duplicate invoice number — skipped per ledger rules.']);
        }

        $warning = $credit->checkNewInvoice($retailer, number_format((float) $data['amount'], 2, '.', ''));

        Invoice::query()->create([
            'business_id' => $businessId,
            'retailer_id' => $retailer->id,
            'invoice_number' => $data['invoice_number'],
            'amount' => $data['amount'],
            'date_issued' => $data['date_issued'],
            'due_date' => \Carbon\Carbon::parse($data['date_issued'])->addDays(30),
            'status' => 'unpaid',
        ]);

        $status = 'Invoice saved.';
        if ($warning['exceeded']) {
            $status .= ' Warning: projected balance '.$warning['projected'].' exceeds limit '.$warning['limit'].'.';
            if ($warning['has_pending_hints']) {
                $status .= ' Pending/unallocated hints may mean applied outstanding is overstated.';
            }
        }

        return redirect()->route('business.invoices.index')->with('status', $status);
    }

    public function edit(Invoice $invoice)
    {
        abort_unless($invoice->business_id === auth()->user()->business_id, 403);

        $retailers = Retailer::query()->where('business_id', $invoice->business_id)->orderBy('name')->get();
        $hasAllocations = $invoice->activeAllocations()->exists();

        return view('business.invoices.edit', [
            'activeView' => 'invoices',
            'pageTitle' => 'Edit invoice',
            'invoice' => $invoice,
            'retailers' => $retailers,
            'hasAllocations' => $hasAllocations,
        ]);
    }

    public function update(Request $request, Invoice $invoice, CreditLimitService $credit)
    {
        abort_unless($invoice->business_id === auth()->user()->business_id, 403);

        $hasAllocations = $invoice->activeAllocations()->exists();
        $allocated = $invoice->allocatedTotal();

        $data = $request->validate([
            'retailer_id' => [$hasAllocations ? 'nullable' : 'required', 'exists:retailers,id'],
            'invoice_number' => ['required', 'string', 'max:60'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'date_issued' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
        ]);

        if (Invoice::query()
            ->where('business_id', $invoice->business_id)
            ->where('invoice_number', $data['invoice_number'])
            ->where('id', '!=', $invoice->id)
            ->exists()) {
            return back()->withErrors(['invoice_number' => 'Duplicate invoice number.']);
        }

        if (bccomp((string) $data['amount'], $allocated, 2) < 0) {
            return back()->withErrors(['amount' => 'Amount cannot be less than already allocated ('.\App\Support\Money::pkr($allocated).').']);
        }

        $retailerId = $hasAllocations ? $invoice->retailer_id : (int) $data['retailer_id'];
        $retailer = Retailer::query()->where('business_id', $invoice->business_id)->findOrFail($retailerId);

        if (! $hasAllocations && (int) $data['retailer_id'] !== (int) $invoice->retailer_id) {
            $warning = $credit->checkNewInvoice($retailer, number_format((float) $data['amount'], 2, '.', ''));
        }

        $invoice->update([
            'retailer_id' => $retailerId,
            'invoice_number' => $data['invoice_number'],
            'amount' => $data['amount'],
            'date_issued' => $data['date_issued'],
            'due_date' => $data['due_date'] ?? \Carbon\Carbon::parse($data['date_issued'])->addDays(30),
        ]);

        $invoice->refreshStatus();

        $status = 'Invoice updated.';
        if (isset($warning) && $warning['exceeded']) {
            $status .= ' Warning: balance may exceed credit limit.';
        }

        return redirect()->route('business.invoices.index')->with('status', $status);
    }
}