<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditLimitAudit extends Model
{
    protected $fillable = [
        'business_id', 'retailer_id', 'user_id', 'previous_limit', 'new_limit',
    ];

    protected function casts(): array
    {
        return [
            'previous_limit' => 'decimal:2',
            'new_limit' => 'decimal:2',
        ];
    }

    public function retailer(): BelongsTo
    {
        return $this->belongsTo(Retailer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}