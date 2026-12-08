<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Services\ReminderEmailService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessOverdueRemindersCommand extends Command
{
    protected $signature = 'ledgermatch:process-reminders';

    protected $description = 'Queue overdue invoice reminder emails for all businesses with automatic reminders enabled';

    public function handle(ReminderEmailService $service): int
    {
        $total = 0;
        Business::query()->where('status', 'active')->orderBy('id')->chunkById(50, function ($businesses) use ($service, &$total) {
            foreach ($businesses as $business) {
                $queued = $service->processAutomaticForBusiness($business);
                $total += $queued;
            }
        });

        Log::info('ledgermatch:process-reminders completed', ['queued' => $total]);
        $this->info("Queued {$total} reminder email(s).");

        return self::SUCCESS;
    }
}