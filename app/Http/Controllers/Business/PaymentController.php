<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Retailer;
use App\Services\PaymentAllocationService;
use App\Services\ReconciliationService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $businessId = auth()->user()->business_id;

        $payments = Payment::query()
            ->with(['hintRetailer', 'assignedRetailer'])
            ->where('business_id', $businessId)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->orderByDesc('date_received')
            ->paginate(20)
            ->withQueryString();

        return view('business.payments.index', [
            'activeView' => 'payments',
            'pageTitle' => 'Payments',
            'payments' => $payments,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'transaction_reference' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'date_received' => ['required', 'date'],
            'sender_name_raw' => ['nullable', 'string', 'max:180'],
            'narration_text' => ['nullable', 'string'],
            'method' => ['required', 'in:bank_transfer,cash,cheque'],
            'retailer_id' => ['nullable', 'exists:retailers,id'],
            'allocate_now' => ['nullable', 'boolean'],
        ]);

        $businessId = auth()->user()->business_id;

        if (! empty($data['transaction_reference'])) {
            $exists = Payment::query()
                ->where('business_id', $businessId)
                ->where('transaction_reference', $data['transaction_reference'])
                ->exists();
            if ($exists) {
                return back()->withErrors(['transaction_reference' => 'Duplicate transaction reference.']);
            }
        }

        $payment = Payment::query()->create([
            'business_id' => $businessId,
            'transaction_reference' => $data['transaction_reference'] ?? null,
            'amount' => $data['amount'],
            'date_received' => $data['date_received'],
            'sender_name_raw' => $data['sender_name_raw'] ?? null,
            'narration_text' => $data['narration_text'] ?? null,
            'method' => $data['method'],
            'status' => 'unallocated',
            'entry_type' => 'customer_payment',
        ]);

        if ($request->filled('retailer_id')) {
            abort_unless(
                Retailer::query()->where('business_id', $businessId)->where('id', $request->integer('retailer_id'))->exists(),
                403,
            );
            app(PaymentAllocationService::class)->assignToRetailer(
                $payment,
                $request->integer('retailer_id'),
                $request->boolean('allocate_now', true),
            );
        }

        return back()->with('status', 'Payment recorded.');
    }

    public function assign(Request $request, Payment $payment, PaymentAllocationService $allocations, ReconciliationService $reconciliation)
    {
        abort_unless($payment->business_id === auth()->user()->business_id, 403);

        $data = $request->validate([
            'retailer_id' => ['required', 'exists:retailers,id'],
            'allocate_now' => ['nullable', 'boolean'],
        ]);

        abort_unless(
            Retailer::query()->where('business_id', $payment->business_id)->where('id', $data['retailer_id'])->exists(),
            403,
        );

        $allocations->assignToRetailer($payment, (int) $data['retailer_id'], $request->boolean('allocate_now', true));

        if (! $request->boolean('allocate_now', true)) {
            $reconciliation->matchPayment($payment->fresh());
        }

        return back()->with('status', 'Payment assigned to retailer.');
    }
}