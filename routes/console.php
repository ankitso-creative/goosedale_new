<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Central schedule: no destructive cleanup tasks or traffic-triggered execution.
Schedule::command('ops:scheduler-tick')->everyMinute()->withoutOverlapping(5)
    ->onFailure(fn () => Log::error('Scheduled heartbeat failed.'));

if (config('hosting.queue_schedule_enabled')) {
    Schedule::command('ops:queue-run')->everyMinute()->withoutOverlapping(5)
        ->onFailure(fn () => Log::error('Scheduled queue worker failed.'));
}
