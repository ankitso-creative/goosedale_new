<?php

namespace App\Services;

use App\Services\Payments\PaymentGateway;
use App\Services\Payments\RefundResult;

class DisabledPaymentGateway implements PaymentGateway
{
    /**
     * Create a new class instance.
     */
    public function refund(string $transactionId, int $amountPence, string $idempotencyKey): RefundResult
    {
        throw new \DomainException('Refund execution is disabled pending provider confirmation, a reviewed adapter, and sandbox verification.');
    }
}
