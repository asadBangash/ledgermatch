<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AskLedgerQuery extends Model
{
    use BelongsToBusiness;

    protected $fillable = ['business_id', 'user_id', 'question', 'answer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}