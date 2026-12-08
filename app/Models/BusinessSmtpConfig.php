<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class BusinessSmtpConfig extends Model
{
    protected $fillable = [
        'business_id', 'host', 'port', 'encryption', 'username', 'password',
        'from_email', 'from_name',
        'last_connection_test_at', 'last_connection_test_ok',
        'last_test_email_at', 'last_test_email_ok',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'port' => 'integer',
            'last_connection_test_at' => 'datetime',
            'last_connection_test_ok' => 'boolean',
            'last_test_email_at' => 'datetime',
            'last_test_email_ok' => 'boolean',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function setPasswordAttribute(?string $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $this->attributes['password'] = Crypt::encryptString($value);
    }

    public function getDecryptedPassword(): ?string
    {
        if (empty($this->attributes['password'])) {
            return null;
        }

        try {
            return Crypt::decryptString($this->attributes['password']);
        } catch (\Throwable) {
            return null;
        }
    }

    public function isConfigured(): bool
    {
        return filled($this->host) && filled($this->port) && filled($this->from_email);
    }
}