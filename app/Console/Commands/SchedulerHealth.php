<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SchedulerHealth extends Command
{
    protected $signature = 'ops:scheduler-health';

    protected $description = 'Read scheduler heartbeat freshness without updating it';

    public function handle(): int
    {
        $last = Cache::get('ops:scheduler:last-run');
        if (! is_numeric($last) || (now()->timestamp - (int) $last) > config('hosting.scheduler_stale_minutes') * 60) {
            $this->error('Scheduler heartbeat is missing or stale. Check cron and schedule:run.');

            return self::FAILURE;
        }
        $this->info('Scheduler heartbeat is healthy.');

        return self::SUCCESS;
    }
}
