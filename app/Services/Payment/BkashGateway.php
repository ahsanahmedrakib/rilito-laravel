<?php

namespace App\Services\Payment;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class BkashGateway implements PaymentGateway
{
    private const TEST_COUNTER_KEY = 'bkash:test:attempts';

    private const TEST_PAYMENT_PREFIX = 'TESTBK';

    public function __construct(private array $config = []) {}

    public function isConfigured(): bool
    {
        if ($this->testMode()) {
            return true;
        }

        foreach (['app_key', 'app_secret', 'username', 'password'] as $key) {
            if (! $this->cfg($key)) {
                return false;
            }
        }

        return true;
    }

    public function initiate(Order $order): array
    {
        if ($this->testMode()) {
            return $this->initiateTest($order);
        }

        $response = Http::withHeaders($this->headers($this->token()))
            ->post($this->base().'/tokenized-checkout/create', [
                'mode' => '0011',
                'payerReference' => $order->phone,
                'callbackURL' => route('payment.callback', ['gateway' => 'bkash', 'oid' => $order->oid]),
                'amount' => number_format((float) $order->total, 2, '.', ''),
                'currency' => 'BDT',
                'intent' => 'sale',
                'merchantInvoiceNumber' => $order->oid,
            ]);

        $data = $response->json() ?? [];

        if (empty($data['bkashURL']) || empty($data['paymentID'])) {
            throw new RuntimeException($data['statusMessage'] ?? 'bKash payment could not be created.');
        }

        return ['redirectUrl' => $data['bkashURL'], 'transactionId' => $data['paymentID']];
    }

    public function complete(Request $request, Order $order): array
    {
        $paymentId = (string) $request->query('paymentID', '');

        if ($this->testMode() && str_starts_with($paymentId, self::TEST_PAYMENT_PREFIX)) {
            return $this->completeTest($paymentId, $order);
        }

        $status = (string) $request->query('status', '');

        if ($paymentId === '' || $status !== 'success') {
            return ['success' => false, 'transactionId' => $paymentId, 'amount' => 0.0, 'message' => 'Payment was not completed.'];
        }

        $response = Http::withHeaders($this->headers($this->token()))
            ->post($this->base().'/tokenized-checkout/execute/'.$paymentId, []);

        $data = $response->json() ?? [];
        $success = ($data['transactionStatus'] ?? '') === 'Completed';

        return [
            'success' => $success,
            'transactionId' => (string) ($data['trxID'] ?? $paymentId),
            'amount' => (float) ($data['amount'] ?? 0),
            'message' => (string) ($data['statusMessage'] ?? ($success ? 'Payment successful.' : 'Payment failed.')),
        ];
    }

    private function testMode(): bool
    {
        return (bool) $this->cfg('test_mode', false);
    }

    /**
     * Simulated bKash checkout: 4 out of every 5 attempts succeed, the 5th fails.
     * The next attempt (the repay) succeeds again.
     */
    private function initiateTest(Order $order): array
    {
        $attempt = (int) Cache::get(self::TEST_COUNTER_KEY, 0) + 1;
        Cache::put(self::TEST_COUNTER_KEY, $attempt, now()->addDays(30));

        $success = $attempt % 5 !== 0;
        $paymentId = self::TEST_PAYMENT_PREFIX.Str::upper(Str::random(10));

        Cache::put($this->testCacheKey($paymentId), [
            'oid' => $order->oid,
            'attempt' => $attempt,
            'success' => $success,
            'amount' => (float) $order->total,
        ], now()->addHours(3));

        return [
            'redirectUrl' => route('payment.bkash.test', ['paymentId' => $paymentId]),
            'transactionId' => $paymentId,
        ];
    }

    /**
     * @return array{success: bool, transactionId: string, amount: float, message: string}
     */
    private function completeTest(string $paymentId, Order $order): array
    {
        $record = Cache::get($this->testCacheKey($paymentId));

        if (! is_array($record) || ($record['oid'] ?? null) !== $order->oid) {
            return ['success' => false, 'transactionId' => $paymentId, 'amount' => 0.0, 'message' => 'Test payment session expired. Please try again.'];
        }

        if (! $record['success']) {
            return [
                'success' => false,
                'transactionId' => $paymentId,
                'amount' => 0.0,
                'message' => "Test payment #{$record['attempt']} failed on purpose (every 5th attempt fails). Retry the payment to test the repay flow.",
            ];
        }

        return [
            'success' => true,
            'transactionId' => 'TRX'.Str::upper(Str::random(10)),
            'amount' => (float) $record['amount'],
            'message' => "Test payment #{$record['attempt']} completed successfully.",
        ];
    }

    private function testCacheKey(string $paymentId): string
    {
        return 'bkash:test:'.$paymentId;
    }

    private function token(): string
    {
        return Cache::remember('bkash:token', 3000, function () {
            $response = Http::withHeaders([
                'username' => (string) $this->cfg('username'),
                'password' => (string) $this->cfg('password'),
                'Accept' => 'application/json',
            ])->post($this->base().'/tokenized-checkout/token/grant', [
                'app_key' => (string) $this->cfg('app_key'),
                'app_secret' => (string) $this->cfg('app_secret'),
            ]);

            $token = $response->json('id_token');
            if (! $token) {
                throw new RuntimeException('bKash authentication failed.');
            }

            return $token;
        });
    }

    private function headers(string $token): array
    {
        return [
            'Authorization' => $token,
            'X-APP-Key' => (string) $this->cfg('app_key'),
            'Accept' => 'application/json',
        ];
    }

    private function base(): string
    {
        return rtrim((string) $this->cfg('base_url', 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'), '/');
    }

    private function cfg(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? config("payments.bkash.{$key}") ?? $default;
    }
}
