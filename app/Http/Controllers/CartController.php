<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController
{
    public function index()
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer instanceof Customer) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $cart = $customer->cart;

        return response()->json(['items' => $cart?->items ?? []]);
    }

    public function sync(Request $request)
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer instanceof Customer) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'items' => ['present', 'array'],
            'items.*.key' => ['required', 'string'],
            'items.*.productId' => ['required', 'string'],
            'items.*.slug' => ['required', 'string'],
            'items.*.name' => ['required', 'string'],
            'items.*.image' => ['nullable', 'string'],
            'items.*.price' => ['required', 'numeric'],
            'items.*.size' => ['nullable', 'string'],
            'items.*.color' => ['nullable', 'string'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $cart = $customer->cart()->updateOrCreate([], ['items' => $data['items']]);

        return response()->json(['items' => $cart->items]);
    }

    public function clear()
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer instanceof Customer) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $customer->cart()->delete();

        return response()->json(['ok' => true]);
    }
}
