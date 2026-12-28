<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SchedulerTick extends Command
{
    protected $signature = 'ops:scheduler-tick';

    protected $description = 'Record a safe, idempotent scheduler heartbeat';

    public function handle(): int
    {
        DB::select('SELECT 1');
        Cache::put('ops:scheduler:last-run', now()->timestamp, now()->addDay());
        Log::info('Scheduler heartbeat completed.');
        $this->info('Scheduler heartbeat recorded.');

        return self::SUCCESS;
    }
}
