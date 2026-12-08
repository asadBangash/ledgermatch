<?php

namespace App\Jobs;

use App\Models\CollectionReminder;
use App\Services\ReminderEmailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class SendReminderEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $reminderId) {}

    public function handle(ReminderEmailService $service): void
    {
        $lock = Cache::lock('reminder_email_'.$this->reminderId, 120);
        if (! $lock->get()) {
            return;
        }

        try {
            $reminder = CollectionReminder::query()->find($this->reminderId);
            if (! $reminder || $reminder->email_status === 'sent') {
                return;
            }

            $service->sendReminder($reminder);
        } finally {
            $lock->release();
        }
    }
}