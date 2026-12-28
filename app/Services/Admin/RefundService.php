<?php

namespace App\Services\Admin;

use App\Repositories\Admin\OrderRepository;
use App\Services\Payments\PaymentGateway;
use Illuminate\Validation\ValidationException;

class RefundService
{
    /**
     * Create a new class instance.
     */
    public function __construct(private PaymentGateway $gateway, private OrderRepository $orders) {}

    public function request(int $id, string $amount): never
    {
        $order = $this->orders->find($id);
        if ((int) round((float) $amount * 100) > (int) round((float) $order->deposit_amount * 100)) {
            throw ValidationException::withMessages(['refund_amount' => 'Refund amount cannot exceed the recorded amount paid.']);
        }
        throw ValidationException::withMessages(['refund_amount' => 'Refund execution is disabled until the provider is confirmed, sandbox credentials are configured and the gateway adapter is verified.']);
    }
}
