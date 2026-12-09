<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Retailer extends Model
{
    use BelongsToBusiness, SoftDeletes;

    protected $fillable = [
        'business_id', 'name', 'phone', 'email', 'reference_code', 'credit_limit',
        'known_alternate_accounts', 'advance_balance', 'risk_score', 'risk_label',
    ];

    protected function casts(): array
    {
        return [
            'credit_limit' => 'decimal:2',
            'advance_balance' => 'decimal:2',
        ];
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(SenderAlias::class);
    }
}