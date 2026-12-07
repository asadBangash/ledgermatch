<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class BankStatementTransaction extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'bank_statement_id', 'business_id', 'transaction_reference', 'amount',
        'transaction_date', 'sender_name', 'narration', 'is_duplicate',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'transaction_date' => 'date',
            'is_duplicate' => 'boolean',
        ];
    }
}