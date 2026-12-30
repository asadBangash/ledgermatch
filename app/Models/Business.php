<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Business extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'name', 'owner_name', 'email', 'phone', 'city', 'status',
        'subscription_plan_id', 'subscription_status', 'subscription_expires_at',
        'subscription_period_start', 'bank_imports_used',
        'subscription_amount', 'subscription_cycle', 'stripe_customer_id',
        'stripe_subscription_id', 'registered_at',
    ];

    protected function casts(): array
    {
        return [
            'subscription_expires_at' => 'date',
            'subscription_period_start' => 'datetime',
            'registered_at' => 'datetime',
            'subscription_amount' => 'decimal:2',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function retailers(): HasMany
    {
        return $this->hasMany(Retailer::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    public function isOperational(): bool
    {
        return $this->status === 'active';
    }
}