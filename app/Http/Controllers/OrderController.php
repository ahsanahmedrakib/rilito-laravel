<?php

namespace App\Http\Controllers;

use App\Mail\OrderConfirmationMail;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Services\InventoryService;
use App\Services\PaymentService;
use App\Services\SiteService;
use App\Support\Rilito;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class OrderController
{
    public function place(Request $request, InventoryService $inventory, PaymentService $payments)
    {
        $request->merge([
            'phone' => Rilito::normalizePhone($request->input('phone')),
            'email' => trim((string) $request->input('email')),
        ]);

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.key' => ['required', 'string'],
            'items.*.productId' => ['required', 'string'],
            'items.*.slug' => ['required', 'string'],
            'items.*.name' => ['required', 'string'],
            'items.*.image' => ['nullable', 'string'],
            'items.*.price' => ['required', 'numeric'],
            'items.*.size' => ['nullable', 'string'],
            'items.*.color' => ['nullable', 'string'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'min:2'],
            'phone' => ['required', 'regex:/^01\d{9}$/'],
            'email' => ['nullable', 'email'],
            'address' => ['required', 'string'],
            'city' => ['required', 'string'],
            'area' => ['nullable', 'string'],
            'payment' => ['required', Rule::in(PaymentService::types())],
            'transactionId' => ['nullable', 'string'],
            'couponCode' => ['nullable', 'string'],
        ]);

        // Prices always come from the database, never from the client payload.
        $data['items'] = array_map(function (array $item): array {
            $product = Product::where('pid', $item['productId'])->orWhere('id', $item['productId'])->first();
            if (! $product || $product->deleted) {
                abort(response()->json(['error' => 'One of the products in your cart is no longer available.'], 422));
            }

            return array_merge($item, [
                'productId' => $product->pid,
                'slug' => $product->slug,
                'name' => $product->name,
                'image' => (string) (($product->images ?? [])[0] ?? ''),
                'price' => $product->effectivePrice(),
            ]);
        }, $data['items']);

        $subtotal = 0;
        foreach ($data['items'] as $item) {
            $subtotal += ((float) $item['price']) * ((int) $item['qty']);
        }

        $couponCode = strtoupper(trim((string) ($data['couponCode'] ?? '')));
        $coupon = null;
        $discount = 0;
        if ($couponCode !== '') {
            $coupon = Coupon::findValid($couponCode);
            if (! $coupon) {
                return response()->json(['error' => 'Invalid or expired coupon.'], 422);
            }
            if ($subtotal < $coupon->min_subtotal) {
                return response()->json([
                    'error' => "Coupon requires a minimum order of {$coupon->min_subtotal}.",
                ], 422);
            }
            $discount = $coupon->discountFor($subtotal);
        }

        $inventory->assertStockForItems($data['items']);

        $settings = SiteService::settings();
        $shippingFee = (float) ($settings['shippingFee'] ?? 100);
        $freeThreshold = (float) ($settings['freeShippingThreshold'] ?? 2000);
        $shipping = $subtotal >= $freeThreshold ? 0 : $shippingFee;
        $taxRate = (float) ($settings['taxRate'] ?? 0);
        $tax = round(max(0, $subtotal - $discount) * $taxRate / 100);

        $total = max(0, $subtotal + $shipping + $tax - $discount);

        $customer = Auth::guard('customer')->user();

        $order = DB::transaction(function () use ($data, $coupon, $couponCode, $customer, $inventory, $subtotal, $shipping, $tax, $discount, $total) {
            $order = Order::create([
                'customer_id' => $customer?->id,
                'oid' => Order::generateOrderId(),
                'items' => $data['items'],
                'subtotal' => (int) round($subtotal),
                'shipping' => (int) round($shipping),
                'tax' => (int) round($tax),
                'discount' => (int) round($discount),
                'coupon_code' => $couponCode,
                'total' => (int) round($total),
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? '',
                'address' => $data['address'],
                'city' => $data['city'],
                'area' => $data['area'] ?? '',
                'payment' => $data['payment'],
                'payment_status' => in_array($data['payment'], ['qr', 'manual'], true) ? 'awaiting_verification' : 'pending',
                'transaction_id' => $data['transactionId'] ?? '',
                'status' => 'Order Placed',
                'date' => now()->toISOString(),
                'tracking' => null,
            ]);

            $inventory->decrementForOrder($data['items'], $order->oid);
            $order->update(['stock_deducted' => true]);

            PaymentTransaction::create([
                'order_id' => $order->id,
                'transaction_id' => 'TXN-'.$order->oid,
                'payment_method' => $data['payment'],
                'amount' => (int) round($total),
                'currency' => 'BDT',
                'status' => in_array($data['payment'], ['qr', 'manual'], true) ? 'awaiting_verification' : 'pending',
                'metadata' => [
                    'orderId' => $order->oid,
                    'customerTransactionId' => $data['transactionId'] ?? '',
                ],
            ]);

            if ($coupon) {
                $coupon->increment('used_count');
            }

            if ($customer) {
                Cart::where('customer_id', $customer->id)->delete();
            }

            return $order;
        });

        if ($order->email !== '') {
            Mail::to($order->email)->queue(new OrderConfirmationMail($order));
        }

        $paymentUrl = null;
        $paymentError = null;
        $gateway = $payments->gatewayFor($data['payment']);
        if ($gateway) {
            if (! $gateway->isConfigured()) {
                $paymentError = 'Online payment is not configured yet. Your order was placed - please pay on delivery or contact support.';
            } else {
                try {
                    $paymentUrl = $payments->initiate($order, $data['payment'])['redirectUrl'];
                } catch (\Throwable $e) {
                    $paymentError = $e->getMessage();
                }
            }
        }

        return response()->json([
            'order' => $order->toOrderArray(),
            'paymentUrl' => $paymentUrl,
            'paymentError' => $paymentError,
        ], 201);
    }

    public function lookup(Request $request)
    {
        $id = trim($request->input('id', ''));
        if ($id === '') {
            return response()->json(['error' => 'Order id required'], 422);
        }
        $order = Order::where('oid', $id)->first();
        if (! $order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        return response()->json(['order' => $order->toOrderArray()]);
    }

    public function all()
    {
        $orders = Order::orderBy('id', 'desc')->get()->map(fn ($o) => $o->toOrderArray());

        return response()->json(['orders' => $orders]);
    }
}
