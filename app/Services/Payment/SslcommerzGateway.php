<?php

namespace App\Services\Payment;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SslcommerzGateway implements PaymentGateway
{
    public function __construct(private array $config = []) {}

    public function isConfigured(): bool
    {
        return (bool) $this->cfg('store_id') && (bool) $this->cfg('store_password');
    }

    public function initiate(Order $order): array
    {
        $tranId = 'SSL-'.$order->oid;

        $response = Http::asForm()->post($this->apiBase(), [
            'store_id' => $this->cfg('store_id'),
            'store_passwd' => $this->cfg('store_password'),
            'total_amount' => $order->total,
            'currency' => 'BDT',
            'tran_id' => $tranId,
            'success_url' => route('payment.callback', ['gateway' => 'sslcommerz', 'oid' => $order->oid]),
            'fail_url' => route('payment.callback', ['gateway' => 'sslcommerz', 'oid' => $order->oid]),
            'cancel_url' => route('payment.callback', ['gateway' => 'sslcommerz', 'oid' => $order->oid]),
            'cus_name' => $order->name,
            'cus_email' => $order->email !== '' ? $order->email : 'customer@example.com',
            'cus_add1' => $order->address,
            'cus_city' => $order->city,
            'cus_phone' => $order->phone,
            'cus_country' => 'Bangladesh',
            'shipping_method' => 'NO',
            'product_name' => 'Order '.$order->oid,
            'product_category' => 'ecommerce',
            'product_profile' => 'general',
            'num_of_item' => count($order->items ?? []),
        ]);

        $data = $response->json() ?? [];

        if (($data['status'] ?? '') !== 'SUCCESS' || empty($data['GatewayPageURL'])) {
            throw new RuntimeException($data['failedreason'] ?? 'SSLCommerz session could not be created.');
        }

        return ['redirectUrl' => $data['GatewayPageURL'], 'transactionId' => $tranId];
    }

    public function complete(Request $request, Order $order): array
    {
        $valId = (string) $request->input('val_id', '');
        $status = strtoupper((string) $request->input('status', ''));

        if ($valId === '' || $status !== 'VALID') {
            return ['success' => false, 'transactionId' => (string) $request->input('tran_id', ''), 'amount' => 0.0, 'message' => 'Payment was not completed.'];
        }

        $response = Http::get($this->validationUrl(), [
            'val_id' => $valId,
            'store_id' => $this->cfg('store_id'),
            'store_passwd' => $this->cfg('store_password'),
            'format' => 'json',
        ]);

        $data = $response->json() ?? [];
        $valid = in_array(strtoupper((string) ($data['status'] ?? '')), ['VALID', 'VALIDATED'], true);

        return [
            'success' => $valid && (string) ($data['tran_id'] ?? '') === 'SSL-'.$order->oid,
            'transactionId' => (string) ($data['bank_tran_id'] ?? $data['tran_id'] ?? ''),
            'amount' => (float) ($data['amount'] ?? 0),
            'message' => $valid ? 'Payment successful.' : 'Payment could not be verified.',
        ];
    }

    private function sandbox(): bool
    {
        return filter_var($this->cfg('sandbox', true), FILTER_VALIDATE_BOOLEAN);
    }

    private function apiBase(): string
    {
        return $this->sandbox()
            ? 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php'
            : 'https://securepay.sslcommerz.com/gwprocess/v4/api.php';
    }

    private function validationUrl(): string
    {
        return $this->sandbox()
            ? 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php'
            : 'https://securepay.sslcommerz.com/validator/api/validationserverAPI.php';
    }

    private function cfg(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? config("payments.sslcommerz.{$key}") ?? $default;
    }
}
