<?php

namespace App\Services\Payments;

interface PaymentGateway
{
    public function refund(string $transactionId, int $amountPence, string $idempotencyKey): RefundResult;
}
