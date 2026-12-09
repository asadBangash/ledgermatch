<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id', 'transaction_reference', 'amount', 'date_received',
        'sender_name_raw', 'narration_text', 'method', 'status',
        'hint_retailer_id', 'hint_score', 'hint_reasoning',
        'assigned_retailer_id', 'entry_type', 'unapplied_advance',
        'bank_statement_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'date_received' => 'date',
            'hint_score' => 'decimal:4',
            'unapplied_advance' => 'decimal:2',
        ];
    }

    public function assignedRetailer(): BelongsTo
    {
        return $this->belongsTo(Retailer::class, 'assigned_retailer_id');
    }

    public function isReconcilable(): bool
    {
        return $this->entry_type === 'customer_payment';
    }

    public function hintRetailer(): BelongsTo
    {
        return $this->belongsTo(Retailer::class, 'hint_retailer_id');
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

    public function unallocatedRemainder(): string
    {
        return bcsub((string) $this->amount, $this->allocatedTotal(), 2);
    }

    public function refreshStatus(): void
    {
        if (in_array($this->status, ['pending_confirmation', 'disputed'], true)) {
            return;
        }

        $remainder = $this->unallocatedRemainder();
        $allocated = $this->allocatedTotal();

        if (bccomp($allocated, '0', 2) <= 0) {
            $this->status = 'unallocated';
        } elseif (bccomp($remainder, '0', 2) > 0) {
            $this->status = 'partially_allocated';
        } else {
            $this->status = 'allocated';
        }
        $this->saveQuietly();
    }

    public function isResolvable(): bool
    {
        return in_array($this->status, ['unallocated', 'pending_confirmation', 'partially_allocated'], true);
    }
}