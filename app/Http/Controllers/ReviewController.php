<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController
{
    public function submit(Request $request)
    {
        $data = $request->validate([
            'productId' => ['required', 'string'],
            'productName' => ['nullable', 'string'],
            'author' => ['required', 'string', 'min:2'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:2000'],
        ]);

        $product = Product::where('pid', $data['productId'])->first();
        $productName = $data['productName'] ?? ($product->name ?? '');

        // Generate a unique rid
        $rid = 'r-' . substr(md5(uniqid((string) microtime(true), true)), 0, 8);

        $review = Review::create([
            'rid' => $rid,
            'product_id' => $data['productId'],
            'product_name' => $productName,
            'author' => $data['author'],
            'rating' => $data['rating'],
            'title' => $data['title'] ?? '',
            'body' => $data['body'] ?? '',
            'date' => now()->toISOString(),
            'verified' => false,
            'status' => 'pending',
        ]);

        return response()->json(['ok' => true, 'review' => $review->toReviewArray()], 201);
    }
}