<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessReminderSetting extends Model
{
    public const DEFAULT_TEMPLATE = <<<'TXT'
Dear {{retailer_name}},

This is a polite reminder from {{business_name}} regarding invoice {{invoice_number}} dated {{invoice_date}}, which was due on {{due_date}}.

Outstanding balance: {{outstanding_amount}}

{{payment_instructions}}

If you have already made this payment, please disregard this message or contact us at {{business_phone}} / {{business_email}}.

Thank you for your continued partnership.
TXT;

    protected $fillable = [
        'business_id', 'auto_reminders_enabled', 'overdue_threshold_days', 'cooldown_days',
        'email_subject', 'email_body_template', 'payment_instructions', 'smtp_mode',
        'last_scheduler_run_at',
    ];

    protected function casts(): array
    {
        return [
            'auto_reminders_enabled' => 'boolean',
            'overdue_threshold_days' => 'integer',
            'cooldown_days' => 'integer',
            'last_scheduler_run_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public static function forBusiness(int $businessId): self
    {
        return static::query()->firstOrCreate(
            ['business_id' => $businessId],
            [
                'email_body_template' => self::DEFAULT_TEMPLATE,
                'email_subject' => 'Payment reminder — {{invoice_number}}',
            ],
        );
    }
}