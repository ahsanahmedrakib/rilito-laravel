<?php

namespace App\Http\Controllers;

use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Services\InventoryService;
use App\Services\SiteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class OrderController
{
    public function place(Request $request, InventoryService $inventory)
    {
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
            'payment' => ['required', 'in:cod,qr'],
            'transactionId' => ['nullable', 'string'],
        ]);

        $subtotal = 0;
        foreach ($data['items'] as $item) {
            $subtotal += ((float) $item['price']) * ((int) $item['qty']);
        }

        $inventory->assertStockForItems($data['items']);

        $settings = SiteService::settings();
        $shippingFee = (float) ($settings['shippingFee'] ?? 100);
        $freeThreshold = (float) ($settings['freeShippingThreshold'] ?? 2000);
        $shipping = $subtotal >= $freeThreshold ? 0 : $shippingFee;

        $discount = 0;
        if ($request->has('discount')) {
            $discount = max(0, (int) $request->input('discount', 0));
        }

        $total = max(0, $subtotal + $shipping - $discount);

        $order = Order::create([
            'oid' => Order::generateOrderId(),
            'items' => $data['items'],
            'subtotal' => (int) round($subtotal),
            'shipping' => (int) round($shipping),
            'discount' => (int) round($discount),
            'total' => (int) round($total),
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? '',
            'address' => $data['address'],
            'city' => $data['city'],
            'area' => $data['area'] ?? '',
            'payment' => $data['payment'],
            'transaction_id' => $data['transactionId'] ?? '',
            'status' => 'Order Placed',
            'date' => now()->toISOString(),
            'tracking' => null,
        ]);

        $inventory->decrementForOrder($data['items'], $order->oid);
        $order->update(['stock_deducted' => true]);

        Mail::to($order->email)
            ->queue(new OrderConfirmationMail($order));

        return response()->json(['order' => $order->toOrderArray()], 201);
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
