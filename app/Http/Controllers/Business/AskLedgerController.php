<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\AskLedgerQuery;
use App\Services\AskLedgerService;
use App\Services\SubscriptionLimitService;
use Illuminate\Http\Request;

class AskLedgerController extends Controller
{
    public function index(SubscriptionLimitService $limits)
    {
        $limits->assertFeature(auth()->user()->business, 'ask_your_ledger', 'Ask Your Ledger');

        return view('business.review.ask', [
            'activeView' => 'ask',
            'pageTitle' => 'Ask Your Ledger',
            'questions' => $this->questionCatalog(),
        ]);
    }

    public function query(Request $request, AskLedgerService $service, SubscriptionLimitService $limits)
    {
        $limits->assertFeature(auth()->user()->business, 'ask_your_ledger', 'Ask Your Ledger');

        $data = $request->validate([
            'question_key' => ['required', 'string', 'max:80'],
        ]);

        $businessId = auth()->user()->business_id;
        $answer = $service->answer($businessId, $data['question_key']);

        AskLedgerQuery::query()->create([
            'business_id' => $businessId,
            'user_id' => auth()->id(),
            'question' => $data['question_key'],
            'answer' => json_encode($answer),
        ]);

        return response()->json($answer);
    }

    private function questionCatalog(): array
    {
        return [
            ['key' => 'overdue-customers', 'label' => 'How many overdue customers do I have?', 'icon' => '◷', 'category' => 'Customers'],
            ['key' => 'risky-customers', 'label' => 'How many risky customers do I have?', 'icon' => '⚑', 'category' => 'Credit & Risk'],
            ['key' => 'unpaid-invoices', 'label' => 'How many unpaid invoices do I have?', 'icon' => '▤', 'category' => 'Invoices'],
            ['key' => 'total-outstanding', 'label' => 'How much money is currently outstanding?', 'icon' => '₨', 'category' => 'Outstanding Balances'],
            ['key' => 'top-outstanding-customers', 'label' => 'Which customers have the highest outstanding balances?', 'icon' => '↗', 'category' => 'Outstanding Balances'],
            ['key' => 'overdue-invoices', 'label' => 'Which invoices are overdue?', 'icon' => '▥', 'category' => 'Invoices'],
            ['key' => 'credit-limit-exceeded', 'label' => 'Which customers have exceeded their credit limits?', 'icon' => '▣', 'category' => 'Credit & Risk'],
            ['key' => 'pending-confirmations', 'label' => 'How many payments are awaiting confirmation?', 'icon' => '⟲', 'category' => 'Payments'],
            ['key' => 'unallocated-cash', 'label' => 'How much unallocated cash do I have?', 'icon' => '◌', 'category' => 'Payments'],
            ['key' => 'late-payers', 'label' => 'Which customers are paying late?', 'icon' => '◈', 'category' => 'Customers'],
        ];
    }
}