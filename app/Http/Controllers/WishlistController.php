<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistController
{
    public function index()
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer instanceof Customer) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $items = $customer->wishlistItems()->with('product')->get()
            ->map(fn ($w) => $w->toWishlistArray())->values();

        return response()->json(['wishlist' => $items]);
    }

    public function store(Request $request)
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer instanceof Customer) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'productId' => ['required', 'string'],
        ]);

        $product = Product::where('pid', $data['productId'])
            ->orWhere('slug', $data['productId'])
            ->where('deleted', false)
            ->first();

        if (! $product) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        $item = Wishlist::firstOrCreate([
            'customer_id' => $customer->id,
            'product_pid' => $product->pid,
        ]);

        return response()->json(['item' => $item->toWishlistArray()], 201);
    }

    public function destroy(string $productId)
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer instanceof Customer) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $customer->wishlistItems()->where('product_pid', $productId)->delete();

        return response()->json(['ok' => true]);
    }
}
