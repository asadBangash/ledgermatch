<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    protected $fillable = [
        'actor_type', 'actor_id', 'actor_label', 'business_id', 'module', 'action',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}