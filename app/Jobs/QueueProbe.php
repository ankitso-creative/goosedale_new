<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class QueueProbe implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public bool $failOnTimeout = true;

    public function __construct(public string $probeId) {}

    public function handle(): void
    {
        // Reprocessing this diagnostic job has the same harmless result.
        Cache::put('ops:queue-probe:'.$this->probeId, true, now()->addHour());
        Log::info('Queue probe completed.', ['probe_id' => $this->probeId]);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Queue probe failed.', ['probe_id' => $this->probeId]);
    }
}
