<?php

namespace App\Console\Commands;

use App\Services\Admin\LegacyPreflightService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('legacy:preflight {--source-sql= : Path to the read-only authoritative SQL export}')]
#[Description('Read SQL table/column definitions and report target readiness without importing records')]
class LegacyPreflightCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(LegacyPreflightService $preflight): int
    {
        try {
            $report = $preflight->inspect((string) $this->option('source-sql'));
        } catch (\RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
        $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return $report['schema_column_check_passed'] ? self::SUCCESS : self::FAILURE;
    }
}
