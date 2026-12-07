<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PaymentAllocation extends Model
{
    protected $fillable = [
        'payment_id', 'invoice_id', 'allocated_amount', 'match_type',
        'confidence', 'reasoning', 'reversed_at',
    ];

    protected function casts(): array
    {
        return [
            'allocated_amount' => 'decimal:2',
            'confidence' => 'decimal:4',
            'reversed_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function learnedAlias(): HasOne
    {
        return $this->hasOne(SenderAlias::class, 'allocation_id');
    }

    public function isActive(): bool
    {
        return $this->reversed_at === null;
    }
}