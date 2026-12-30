<?php

namespace App\Support;

use App\Models\Business;

class AdminDisplay
{
    public static function businessStatusLabel(Business $business): string
    {
        return match ($business->status) {
            'active' => 'Active',
            'suspended' => 'Suspended',
            default => 'Inactive',
        };
    }

    public static function businessStatusPill(string $label): string
    {
        return match ($label) {
            'Active' => 'success',
            'Suspended' => 'dangerpill',
            default => 'neutral',
        };
    }

    public static function subscriptionLabel(Business $business): string
    {
        return app(\App\Services\SubscriptionStateService::class)->displayLabel($business);
    }

    public static function userRoleLabel(string $role): string
    {
        return $role === 'owner' ? 'Business Owner' : 'Accounting Staff';
    }
}