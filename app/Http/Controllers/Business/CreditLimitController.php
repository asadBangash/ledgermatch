<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\CreditLimitAudit;
use App\Models\Retailer;
use App\Services\AuditLogService;
use App\Services\CreditLimitService;
use Illuminate\Http\Request;

class CreditLimitController extends Controller
{
    public function index(CreditLimitService $credit)
    {
        $retailers = Retailer::query()->where('business_id', auth()->user()->business_id)->orderBy('name')->get()
            ->map(fn (Retailer $r) => $r->setAttribute('applied_outstanding', $credit->appliedOutstanding($r)));

        return view('business.review.credit', compact('retailers') + [
            'activeView' => 'credit',
            'pageTitle' => 'Credit limits',
        ]);
    }

    public function update(Request $request, Retailer $retailer, AuditLogService $audit)
    {
        abort_unless($retailer->business_id === auth()->user()->business_id, 403);

        $data = $request->validate([
            'credit_limit' => ['required', 'numeric', 'min:0'],
        ]);

        $previous = (string) $retailer->credit_limit;
        $new = number_format((float) $data['credit_limit'], 2, '.', '');

        $retailer->update(['credit_limit' => $new]);

        CreditLimitAudit::query()->create([
            'business_id' => $retailer->business_id,
            'retailer_id' => $retailer->id,
            'user_id' => auth()->id(),
            'previous_limit' => $previous,
            'new_limit' => $new,
        ]);

        $audit->log(
            'Credit limits',
            "Updated credit limit for {$retailer->name}: Rs. {$previous} → Rs. {$new}",
            auth()->user(),
            $retailer->business_id,
        );

        return response()->json([
            'ok' => true,
            'credit_limit' => $new,
            'credit_limit_display' => \App\Support\Money::pkr($new),
        ]);
    }
}