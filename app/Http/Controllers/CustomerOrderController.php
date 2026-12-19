<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerOrderController
{
    public function index()
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer instanceof Customer) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $orders = $customer->orders()->get()->map(fn ($o) => $o->toOrderArray());

        return response()->json(['orders' => $orders]);
    }

    public function show(string $oid)
    {
        $order = $this->ownOrder($oid);
        if (! $order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        $data = $order->toOrderArray();
        $data['returns'] = $order->returns->map(fn ($r) => [
            'id' => $r->id,
            'reason' => $r->reason,
            'status' => $r->status,
            'resolution' => $r->resolution,
            'refundAmount' => $r->refund_amount,
        ])->values()->all();

        return response()->json(['order' => $data]);
    }

    public function cancel(Request $request, string $oid, InventoryService $inventory)
    {
        $order = $this->ownOrder($oid);
        if (! $order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        if (! $order->isCancellable()) {
            return response()->json(['error' => 'This order can no longer be cancelled.'], 422);
        }

        if ($order->stock_deducted) {
            $inventory->restoreForCancellation($order->items ?? [], $order->oid);
        }

        $order->update([
            'status' => 'Cancelled',
            'stock_deducted' => false,
            'cancelled_at' => now(),
        ]);

        return response()->json(['order' => $order->fresh()->toOrderArray()]);
    }

    public function requestReturn(Request $request, string $oid)
    {
        $order = $this->ownOrder($oid);
        if (! $order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        if ($order->status !== 'Delivered') {
            return response()->json(['error' => 'Only delivered orders can be returned.'], 422);
        }

        if ($order->returns()->exists()) {
            return response()->json(['error' => 'A return request already exists for this order.'], 422);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $return = $order->returns()->create([
            'reason' => $data['reason'],
            'status' => 'pending',
            'resolution' => null,
            'refund_amount' => 0,
        ]);

        return response()->json([
            'return' => [
                'id' => $return->id,
                'reason' => $return->reason,
                'status' => $return->status,
            ],
        ], 201);
    }

    private function ownOrder(string $oid): ?Order
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer instanceof Customer) {
            return null;
        }

        return Order::where('oid', $oid)->where('customer_id', $customer->id)->first();
    }
}
