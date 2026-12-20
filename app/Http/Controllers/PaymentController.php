<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\PaymentService;
use App\Support\Rilito;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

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

    /**
     * bKash-style checkout for the simulated (test mode) gateway.
     */
    public function testCheckout(Request $request, string $paymentId)
    {
        $record = Cache::get('bkash:test:'.$paymentId);
        if (! is_array($record)) {
            abort(404, 'This payment session has expired. Please go back and try again.');
        }

        $otp = (string) random_int(100000, 999999);
        $request->session()->put('bkash_test_otp_'.$paymentId, $otp);

        return view('payment.bkash-test', [
            'paymentId' => $paymentId,
            'amount' => (float) ($record['amount'] ?? 0),
            'otp' => $otp,
        ]);
    }

    /**
     * Confirms the simulated bKash checkout (account number → OTP → PIN)
     * and hands over to the regular gateway callback.
     */
    public function testConfirm(Request $request, string $paymentId)
    {
        $record = Cache::get('bkash:test:'.$paymentId);
        if (! is_array($record)) {
            abort(404, 'This payment session has expired. Please go back and try again.');
        }

        $request->merge(['number' => Rilito::normalizePhone($request->input('number'))]);

        $data = $request->validate([
            'number' => ['required', 'regex:/^01\d{9}$/'],
            'otp' => ['required', 'digits:6'],
            'pin' => ['required', 'digits:5'],
        ], [
            'number.regex' => 'Enter a valid 11-digit bKash account number.',
            'otp.digits' => 'Enter the 6-digit OTP.',
            'pin.digits' => 'Enter your 5-digit bKash PIN.',
        ]);

        $expectedOtp = $request->session()->get('bkash_test_otp_'.$paymentId);
        if (! $expectedOtp || $data['otp'] !== $expectedOtp) {
            return back()
                ->withErrors(['otp' => 'The OTP you entered is incorrect. Please check the demo SMS and try again.'])
                ->withInput();
        }
        $request->session()->forget('bkash_test_otp_'.$paymentId);

        return redirect()->route('payment.callback', [
            'gateway' => 'bkash',
            'oid' => $record['oid'],
            'paymentID' => $paymentId,
            'status' => $record['success'] ? 'success' : 'failure',
        ]);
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
