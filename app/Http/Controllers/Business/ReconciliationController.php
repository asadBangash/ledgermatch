<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\ReconciliationRun;
use App\Services\ReconciliationService;
use Illuminate\Http\Request;

class ReconciliationController extends Controller
{
    public function index()
    {
        $businessId = auth()->user()->business_id;
        $runs = ReconciliationRun::query()->where('business_id', $businessId)->latest()->limit(8)->get();
        $pool = Payment::query()->where('business_id', $businessId)->whereIn('status', ['unallocated', 'pending_confirmation'])->count();

        return view('business.reconciliation.index', [
            'activeView' => 'reconciliation',
            'pageTitle' => 'Reconciliation',
            'runs' => $runs,
            'pool' => $pool,
        ]);
    }

    public function run(Request $request, ReconciliationService $service)
    {
        $run = $service->run(auth()->user()->business_id);

        return back()->with(
            'status',
            "Reconciliation completed: {$run->auto_allocated} auto-allocated, {$run->pending_confirmation} pending confirmation, {$run->unallocated} unallocated.",
        );
    }
}