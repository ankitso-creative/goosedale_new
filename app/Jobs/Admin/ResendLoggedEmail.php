<?php

namespace App\Jobs\Admin;

use App\Services\Admin\EmailLogService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ResendLoggedEmail implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    public int $uniqueFor = 300;

    public function __construct(public int $logId) {}

    public function uniqueId(): string
    {
        return 'logged-email:'.$this->logId;
    }

    public function handle(EmailLogService $logs): void
    {
        $logs->deliver($this->logId);
    }
}
