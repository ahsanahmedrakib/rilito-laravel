<?php

namespace App\Services\Payment;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class BkashGateway implements PaymentGateway
{
    public function __construct(private array $config = []) {}

    public function isConfigured(): bool
    {
        foreach (['app_key', 'app_secret', 'username', 'password'] as $key) {
            if (! $this->cfg($key)) {
                return false;
            }
        }

        return true;
    }

    public function initiate(Order $order): array
    {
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
