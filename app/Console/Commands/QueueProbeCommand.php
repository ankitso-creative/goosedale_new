<?php

namespace App\Console\Commands;

use App\Jobs\QueueProbe;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class QueueProbeCommand extends Command
{
    protected $signature = 'ops:queue-probe {--check= : Check a previously returned probe UUID}';

    protected $description = 'Dispatch a harmless database queue probe, or check its completion';

    public function handle(): int
    {
        if ($id = $this->option('check')) {
            if (! Str::isUuid($id) || ! Cache::get('ops:queue-probe:'.$id)) {
                $this->error('Probe has not completed or its one-hour result expired.');

                return self::FAILURE;
            }
            $this->info('Queue probe completed.');

            return self::SUCCESS;
        }
        $id = (string) Str::uuid();
        QueueProbe::dispatch($id)->onConnection('database');
        $this->info('Probe dispatched: '.$id);

        return self::SUCCESS;
    }
}
