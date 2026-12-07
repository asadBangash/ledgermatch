<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dispute extends Model
{
    use BelongsToBusiness;

    protected $fillable = ['business_id', 'payment_id', 'status', 'reason'];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}