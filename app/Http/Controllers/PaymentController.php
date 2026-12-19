<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController
{
    public function initiate(Request $request, string $oid, PaymentService $payments)
    {
        $order = Order::where('oid', $oid)->first();
        if (! $order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        $data = $request->validate(['method' => ['required', 'string']]);

        if ($order->payment_status === 'paid') {
            return response()->json(['error' => 'This order is already paid.'], 422);
        }

        $gateway = $payments->gatewayFor($data['method']);
        if (! $gateway || ! $gateway->isConfigured()) {
            return response()->json(['error' => 'This payment method is not available yet.'], 422);
        }

        try {
            $result = $payments->initiate($order, $data['method']);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }

        return response()->json($result);
    }

    public function callback(Request $request, string $gateway, string $oid, PaymentService $payments)
    {
        $order = Order::where('oid', $oid)->first();
        if (! $order) {
            abort(404);
        }

        try {
            $result = $payments->complete($order, $gateway, $request);
        } catch (\Throwable $e) {
            $result = ['success' => false, 'message' => $e->getMessage()];
        }

        return redirect('/order/'.$oid.'?payment='.($result['success'] ? 'success' : 'failed'));
    }
}
