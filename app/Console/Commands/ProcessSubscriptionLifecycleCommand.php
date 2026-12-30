<?php

namespace App\Console\Commands;

use App\Services\SubscriptionLifecycleService;
use Illuminate\Console\Command;

class ProcessSubscriptionLifecycleCommand extends Command
{
    protected $signature = 'ledgermatch:process-subscriptions';

    protected $description = 'Expire paid subscriptions, send warnings, and downgrade after grace';

    public function handle(SubscriptionLifecycleService $lifecycle): int
    {
        $count = $lifecycle->runForAllBusinesses();
        $this->info("Processed {$count} businesses.");

        return self::SUCCESS;
    }
}