<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionReminder extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id', 'retailer_id', 'invoice_id', 'language', 'tone',
        'message', 'has_pending_payment_hint', 'drafted_at', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'has_pending_payment_hint' => 'boolean',
            'drafted_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function retailer(): BelongsTo
    {
        return $this->belongsTo(Retailer::class);
    }
}