<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $businessId = auth()->user()->business_id;

        $payments = Payment::query()
            ->with('hintRetailer')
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

        Payment::query()->create([
            'business_id' => $businessId,
            'transaction_reference' => $data['transaction_reference'] ?? null,
            'amount' => $data['amount'],
            'date_received' => $data['date_received'],
            'sender_name_raw' => $data['sender_name_raw'] ?? null,
            'narration_text' => $data['narration_text'] ?? null,
            'method' => $data['method'],
            'status' => 'unallocated',
        ]);

        return back()->with('status', 'Payment recorded.');
    }
}