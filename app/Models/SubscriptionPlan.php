<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'code', 'name', 'price_pkr', 'stripe_price_id', 'billing_cycle', 'max_retailers',
        'max_bank_uploads', 'features', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_pkr' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class, 'subscription_plan_id');
    }
}