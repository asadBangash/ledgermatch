<?php

namespace App\Support;

class Money
{
    public static function pkr(float|string $amount, ?int $decimals = null): string
    {
        $decimals ??= 2;

        return 'Rs. '.number_format((float) $amount, $decimals);
    }
}