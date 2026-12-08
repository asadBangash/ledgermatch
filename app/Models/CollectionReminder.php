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
        'email_status', 'recipient_email', 'subject', 'failure_reason',
        'trigger_type', 'attempts', 'last_attempt_at',
    ];

    protected function casts(): array
    {
        return [
            'has_pending_payment_hint' => 'boolean',
            'drafted_at' => 'datetime',
            'sent_at' => 'datetime',
            'last_attempt_at' => 'datetime',
        ];
    }

    public function retailer(): BelongsTo
    {
        return $this->belongsTo(Retailer::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}