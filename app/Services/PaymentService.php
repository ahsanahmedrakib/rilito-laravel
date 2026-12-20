<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Setting;
use App\Services\Payment\BkashGateway;
use App\Services\Payment\PaymentGateway;
use App\Services\Payment\SslcommerzGateway;
use Illuminate\Http\Request;

class PaymentService
{
    public const GATEWAY_TYPES = ['bkash', 'sslcommerz'];

    public const OFFLINE_TYPES = ['cod', 'qr', 'manual'];

    /**
     * Payment methods available on the storefront.
     *
     * @return array<int, array{type: string, name: string, online: bool}>
     */
    public static function methods(): array
    {
        $methods = [
            ['type' => 'cod', 'name' => 'Cash on Delivery', 'online' => false],
            ['type' => 'qr', 'name' => 'bKash / Nagad / QR (manual)', 'online' => false],
        ];

        try {
            foreach (Setting::where('key', 'like', 'payment_method_%')->orderBy('id')->get() as $setting) {
                $value = $setting->value ?? [];
                if (! ($value['active'] ?? false)) {
                    continue;
                }

                $type = $value['type'] ?? 'manual';
                $methods[] = [
                    'type' => $type,
                    'name' => $value['name'] ?? ucfirst($type),
                    'online' => in_array($type, self::GATEWAY_TYPES, true),
                ];
            }
        } catch (\Throwable $e) {
            // Settings table may not exist yet (fresh install).
        }

        $unique = [];
        foreach ($methods as $method) {
            $unique[$method['type']] ??= $method;
        }

        return array_values($unique);
    }

    /**
     * @return array<int, string>
     */
    public static function types(): array
    {
        return array_column(self::methods(), 'type');
    }

    public static function configFor(string $type): array
    {
        try {
            $setting = Setting::where('key', 'like', 'payment_method_%')->orderBy('id')->get()
                ->first(fn ($s) => (($s->value['type'] ?? null) === $type));

            return (array) ($setting?->value['config'] ?? []);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function gatewayFor(string $type): ?PaymentGateway
    {
        $config = self::configFor($type);

        return match ($type) {
            'bkash' => new BkashGateway($config),
            'sslcommerz' => new SslcommerzGateway($config),
            default => null,
        };
    }

    /**
     * @return array{redirectUrl: string, transactionId: string}
     */
    public function initiate(Order $order, string $type): array
    {
        $gateway = $this->gatewayFor($type);
        if (! $gateway) {
            throw new \RuntimeException('This payment method is not supported.');
        }

        $result = $gateway->initiate($order);

        $transaction = $this->transactionFor($order);
        $transaction->update([
            'payment_method' => $type,
            'status' => 'initiated',
            'metadata' => array_merge($transaction->metadata ?? [], [
                'gateway' => $type,
                'gatewayReference' => $result['transactionId'],
            ]),
        ]);

        return $result;
    }

    /**
     * @return array{success: bool, transactionId: string, amount: float, message: string}
     */
    public function complete(Order $order, string $type, Request $request): array
    {
        // A paid order must never be downgraded by a replayed or stale callback.
        if ($order->payment_status === 'paid') {
            return ['success' => true, 'transactionId' => (string) $order->transaction_id, 'amount' => (float) $order->total, 'message' => 'This order is already paid.'];
        }

        $gateway = $this->gatewayFor($type);
        if (! $gateway) {
            return ['success' => false, 'transactionId' => '', 'amount' => 0.0, 'message' => 'Unsupported payment method.'];
        }

        $result = $gateway->complete($request, $order);

        if ($result['success'] && (float) $order->total > $result['amount'] + 0.01) {
            $result['success'] = false;
            $result['message'] = 'Paid amount does not match the order total.';
        }

        $order->update(['payment_status' => $result['success'] ? 'paid' : 'failed']);

        $transaction = $this->transactionFor($order);
        $transaction->update([
            'payment_method' => $type,
            'status' => $result['success'] ? 'completed' : 'failed',
            'metadata' => array_merge($transaction->metadata ?? [], [
                'gateway' => $type,
                'gatewayTransactionId' => $result['transactionId'],
                'gatewayAmount' => $result['amount'],
                'gatewayMessage' => $result['message'],
            ]),
        ]);

        return $result;
    }

    private function transactionFor(Order $order): PaymentTransaction
    {
        return PaymentTransaction::firstOrCreate(
            ['order_id' => $order->id],
            [
                'transaction_id' => 'TXN-'.$order->oid,
                'payment_method' => $order->payment,
                'amount' => $order->total,
                'currency' => 'BDT',
                'status' => 'pending',
                'metadata' => ['orderId' => $order->oid],
            ]
        );
    }
}
