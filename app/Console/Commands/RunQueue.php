<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Throwable;

class RunQueue extends Command
{
    protected $signature = 'ops:queue-run';

    protected $description = 'Run one locked, bounded database queue worker for shared hosting';

    public function handle(): int
    {
        $lock = Cache::lock('ops:queue-worker', 180);
        if (! $lock->get()) {
            $this->info('A queue worker already holds the lock.');

            return self::SUCCESS;
        }
        try {
            $process = new Process([
                PHP_BINARY, base_path('artisan'), 'queue:work', 'database',
                '--stop-when-empty', '--max-time=40', '--max-jobs=20',
                '--tries=3', '--backoff=15', '--timeout=30', '--sleep=1', '--memory=128',
            ], base_path(), timeout: 50);
            $exit = $process->run(function (string $type, string $output): void {
                $this->output->write($output);
            });
            if ($exit !== 0) {
                Log::error('Bounded queue worker failed.', ['exit_code' => $exit]);
            }

            return $exit === 0 ? self::SUCCESS : self::FAILURE;
        } catch (Throwable $exception) {
            // The parent process enforces a 50s cap even where PCNTL is unavailable.
            report($exception);
            $this->error('Queue worker failed or reached its hard time limit. Inspect private logs.');

            return self::FAILURE;
        } finally {
            $lock->release();
        }
    }
}
