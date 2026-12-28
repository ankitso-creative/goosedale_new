<?php

namespace App\Jobs\Admin;

use App\Services\Admin\BookingEmailService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendBookingEmail implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 300;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(public string $type, public int $recordId, public string $kind = 'confirmation') {}

    public function uniqueId(): string
    {
        return $this->type.':'.$this->recordId.':'.$this->kind;
    }

    public function handle(BookingEmailService $emails): void
    {
        $emails->deliver($this->type, $this->recordId, $this->kind);
    }
}
