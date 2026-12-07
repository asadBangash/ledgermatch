<?php

namespace App\Support;

class Money
{
    public static function pkr(float|string $amount, int $decimals = 0): string
    {
        return 'Rs. '.number_format((float) $amount, $decimals);
    }
}