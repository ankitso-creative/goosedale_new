<?php

namespace App\Services\Payments;

final readonly class RefundResult
{
    /**
     * Create a new class instance.
     */
    public function __construct(public string $providerReference, public int $amountPence, public bool $succeeded) {}
}
