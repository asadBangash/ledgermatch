<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Retailer extends Authenticatable
{
    use BelongsToBusiness, Notifiable, SoftDeletes;

    protected $fillable = [
        'business_id', 'name', 'phone', 'email', 'password', 'portal_enabled', 'portal_last_login_at',
        'reference_code', 'credit_limit', 'known_alternate_accounts', 'advance_balance', 'risk_score', 'risk_label',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'credit_limit' => 'decimal:2',
            'advance_balance' => 'decimal:2',
            'portal_enabled' => 'boolean',
            'portal_last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(SenderAlias::class);
    }

    public function canUsePortal(): bool
    {
        return $this->portal_enabled && $this->password !== null;
    }
}