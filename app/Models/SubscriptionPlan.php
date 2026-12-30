<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'code', 'name', 'price_pkr', 'period_days', 'stripe_price_id', 'billing_cycle', 'max_retailers',
        'max_bank_uploads', 'max_staff_users', 'features', 'is_active', 'is_free',
        'feature_alias_learning', 'feature_retailer_self_confirmation', 'feature_reminders',
        'feature_ask_your_ledger', 'feature_priority_exports', 'feature_multi_staff',
    ];

    protected function casts(): array
    {
        return [
            'price_pkr' => 'decimal:2',
            'is_active' => 'boolean',
            'is_free' => 'boolean',
            'feature_alias_learning' => 'boolean',
            'feature_retailer_self_confirmation' => 'boolean',
            'feature_reminders' => 'boolean',
            'feature_ask_your_ledger' => 'boolean',
            'feature_priority_exports' => 'boolean',
            'feature_multi_staff' => 'boolean',
        ];
    }

    public function businesses(): HasMany
    {
        return $this->hasMany(Business::class, 'subscription_plan_id');
    }
}