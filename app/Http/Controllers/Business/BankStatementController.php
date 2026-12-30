<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\BankStatement;
use App\Services\BankStatementImportService;
use App\Services\SubscriptionLimitService;
use Illuminate\Http\Request;

class BankStatementController extends Controller
{
    public function index()
    {
        $businessId = auth()->user()->business_id;
        $statements = BankStatement::query()->where('business_id', $businessId)->latest()->paginate(10);

        return view('business.bank.index', [
            'activeView' => 'bank',
            'pageTitle' => 'Bank statement upload',
            'statements' => $statements,
        ]);
    }

    public function store(Request $request, BankStatementImportService $import, SubscriptionLimitService $limits)
    {
        $business = auth()->user()->business;
        $limits->assertCanUploadBankStatement($business);

        $data = $request->validate([
            'statement' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:15360'],
        ]);

        $statement = $import->import(
            auth()->user()->business_id,
            $data['statement'],
            auth()->id(),
        );

        if ($statement->status === 'processed') {
            $limits->recordBankImport($business->fresh());
        }

        $status = $statement->status === 'processed'
            ? "Imported {$statement->rows_imported} transactions ({$statement->rows_skipped} skipped/duplicate)."
            : 'Import failed: '.($statement->error_summary ?? 'Unknown error');

        return back()->with('status', $status);
    }
}