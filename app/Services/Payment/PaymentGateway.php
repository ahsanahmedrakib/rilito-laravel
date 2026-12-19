<?php

namespace App\Services\Payment;

use App\Models\Order;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function isConfigured(): bool;

    /**
     * Start a payment session for the order.
     *
     * @return array{redirectUrl: string, transactionId: string}
     */
    public function initiate(Order $order): array;

    /**
     * Verify the gateway callback for the order.
     *
     * @return array{success: bool, transactionId: string, amount: float, message: string}
     */
    public function complete(Request $request, Order $order): array;
}
