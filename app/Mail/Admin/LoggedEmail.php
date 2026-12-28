<?php

namespace App\Mail\Admin;

use Illuminate\Mail\Mailable;

class LoggedEmail extends Mailable
{
    public function __construct(public string $messageSubject, public string $messageHtml) {}

    public function build(): self
    {
        return $this->subject($this->messageSubject)->html($this->messageHtml);
    }
}
