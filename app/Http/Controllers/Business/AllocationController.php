<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\PaymentAllocation;
use App\Services\PaymentAllocationService;
use Illuminate\Http\Request;

class AllocationController extends Controller
{
    public function index()
    {
        $businessId = auth()->user()->business_id;

        $allocations = PaymentAllocation::query()
            ->with(['payment', 'invoice.retailer'])
            ->whereHas('payment', fn ($q) => $q->where('business_id', $businessId))
            ->latest()
            ->paginate(25);

        return view('business.allocations.index', [
            'activeView' => 'allocations',
            'pageTitle' => 'Allocation audit',
            'allocations' => $allocations,
        ]);
    }

    public function reverse(Request $request, PaymentAllocation $allocation, PaymentAllocationService $service)
    {
        abort_unless($allocation->payment->business_id === auth()->user()->business_id, 403);
        abort_if($allocation->reversed_at, 400, 'Already reversed.');

        $service->reverse($allocation);

        return back()->with('status', 'Allocation reversed. Invoice balances and aliases updated.');
    }
}