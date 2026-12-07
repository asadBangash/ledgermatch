<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class ReconciliationRun extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'business_id', 'auto_allocated', 'pending_confirmation', 'unallocated', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }
}