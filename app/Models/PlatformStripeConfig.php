<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class PlatformStripeConfig extends Model
{
    protected $fillable = [
        'payments_enabled',
        'test_mode',
        'publishable_key',
        'secret_key',
        'webhook_secret',
        'last_connection_test_at',
        'last_connection_test_ok',
    ];

    protected function casts(): array
    {
        return [
            'payments_enabled' => 'boolean',
            'test_mode' => 'boolean',
            'last_connection_test_at' => 'datetime',
            'last_connection_test_ok' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([]);
    }

    public function setSecretKeyAttribute(?string $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $this->attributes['secret_key'] = Crypt::encryptString($value);
    }

    public function setWebhookSecretAttribute(?string $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $this->attributes['webhook_secret'] = Crypt::encryptString($value);
    }

    public function getDecryptedSecretKey(): ?string
    {
        return $this->decryptValue($this->attributes['secret_key'] ?? null);
    }

    public function getDecryptedWebhookSecret(): ?string
    {
        return $this->decryptValue($this->attributes['webhook_secret'] ?? null);
    }

    public function isConfigured(): bool
    {
        return $this->payments_enabled
            && filled($this->publishable_key)
            && filled($this->getDecryptedSecretKey());
    }

    private function decryptValue(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return null;
        }
    }
}