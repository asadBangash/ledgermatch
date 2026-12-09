<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\PaymentAllocation;
use App\Services\PaymentAllocationService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AllocationController extends Controller
{
    public function index(Request $request)
    {
        $businessId = auth()->user()->business_id;

        $query = PaymentAllocation::query()
            ->with(['payment', 'invoice.retailer'])
            ->whereHas('payment', fn ($q) => $q->where('business_id', $businessId));

        if ($request->filled('match_type')) {
            $query->where('match_type', $request->string('match_type'));
        }
        if ($request->boolean('reversed_only')) {
            $query->whereNotNull('reversed_at');
        } elseif ($request->boolean('active_only')) {
            $query->whereNull('reversed_at');
        }
        if ($request->filled('q')) {
            $q = '%'.strtolower($request->string('q')).'%';
            $query->where(function ($inner) use ($q) {
                $inner->whereHas('payment', fn ($p) => $p->whereRaw('LOWER(transaction_reference) like ?', [$q])
                    ->orWhereRaw('LOWER(sender_name_raw) like ?', [$q]))
                    ->orWhereHas('invoice', fn ($i) => $i->whereRaw('LOWER(invoice_number) like ?', [$q])
                        ->orWhereHas('retailer', fn ($r) => $r->whereRaw('LOWER(name) like ?', [$q])));
            });
        }

        $allocations = $query->latest()->paginate(25)->withQueryString();

        $matchTypes = PaymentAllocation::query()
            ->whereHas('payment', fn ($q) => $q->where('business_id', $businessId))
            ->distinct()
            ->orderBy('match_type')
            ->pluck('match_type');

        return view('business.allocations.index', [
            'activeView' => 'allocations',
            'pageTitle' => 'Allocation audit',
            'allocations' => $allocations,
            'matchTypes' => $matchTypes,
        ]);
    }

    public function reverse(Request $request, PaymentAllocation $allocation, PaymentAllocationService $service)
    {
        abort_unless($allocation->payment->business_id === auth()->user()->business_id, 403);
        abort_if($allocation->reversed_at, 400, 'Already reversed.');

        $service->reverse($allocation);

        return back()->with('status', 'Allocation reversed. Payment returned for re-matching where applicable.');
    }

    public function export(Request $request): StreamedResponse
    {
        $businessId = auth()->user()->business_id;
        $query = PaymentAllocation::query()
            ->with(['payment', 'invoice.retailer'])
            ->whereHas('payment', fn ($q) => $q->where('business_id', $businessId))
            ->latest();

        $filename = 'allocations-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Payment ref', 'Sender', 'Invoice', 'Retailer', 'Amount', 'Match type', 'Confidence', 'Reasoning', 'Reversed at', 'Created at']);
            $query->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->payment->transaction_reference,
                        $row->payment->sender_name_raw,
                        $row->invoice->invoice_number,
                        $row->invoice->retailer->name,
                        $row->allocated_amount,
                        $row->match_type,
                        $row->confidence,
                        $row->reasoning,
                        $row->reversed_at,
                        $row->created_at,
                    ]);
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}