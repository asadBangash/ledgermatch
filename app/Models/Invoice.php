<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use BelongsToBusiness, SoftDeletes;

    protected $fillable = [
        'business_id', 'retailer_id', 'invoice_number', 'amount',
        'date_issued', 'due_date', 'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'date_issued' => 'date',
            'due_date' => 'date',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function retailer(): BelongsTo
    {
        return $this->belongsTo(Retailer::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function activeAllocations(): HasMany
    {
        return $this->allocations()->whereNull('reversed_at');
    }

    public function allocatedTotal(): string
    {
        return (string) $this->activeAllocations()->sum('allocated_amount');
    }

    public function outstandingBalance(): string
    {
        return bcsub((string) $this->amount, $this->allocatedTotal(), 2);
    }

    public function refreshStatus(): void
    {
        $outstanding = $this->outstandingBalance();
        if (bccomp($outstanding, '0', 2) <= 0) {
            $this->status = 'paid';
        } elseif (bccomp($this->allocatedTotal(), '0', 2) > 0) {
            $this->status = 'partially_paid';
        } else {
            $this->status = 'unpaid';
        }
        $this->saveQuietly();
    }
}