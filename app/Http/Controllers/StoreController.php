<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Services\SiteService;
use Illuminate\Http\Request;

class StoreController
{
    public function products(Request $request)
    {
        $query = Product::where('deleted', false);

        if ($request->has('category') && $request->input('category') !== '') {
            $query->where('category', $request->input('category'));
        }

        if ($request->has('q') && $request->input('q') !== '') {
            $q = strtolower(trim($request->input('q')));
            $products = $query->get();
            $tokens = preg_split('/\s+/', $q);
            $products = $products->filter(function ($p) use ($tokens) {
                $haystack = strtolower(implode(' ', array_merge(
                    [$p->name, $p->description],
                    (array) $p->tags,
                    [$p->category]
                )));
                foreach ($tokens as $token) {
                    if (!str_contains($haystack, $token)) return false;
                }
                return true;
            })->values();
        } else {
            $products = $query->get();
        }

        return response()->json([
            'products' => $products->map(fn ($p) => $p->toProductArray())->values(),
        ]);
    }

    public function product(string $slug)
    {
        $product = Product::where('slug', $slug)->where('deleted', false)->first();
        if (!$product) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $product->toProductArray();
        $data['reviews'] = $product->reviews()->where('status', 'approved')->orderBy('id', 'desc')->get()
            ->map(fn ($r) => $r->toReviewArray())->values()->all();
        return response()->json(['product' => $data]);
    }

    public function categories()
    {
        $categories = Category::orderBy('id')->get()->map(function ($c) {
            return [
                'slug' => $c->slug,
                'name' => $c->name,
                'tagline' => $c->tagline,
                'image' => $c->image,
                'accent' => $c->accent,
            ];
        });
        return response()->json(['categories' => $categories]);
    }

    public function settings()
    {
        return response()->json(['settings' => SiteService::settings()]);
    }

    public function coupons()
    {
        $coupons = Coupon::all()->map(fn ($c) => $c->toCouponArray());
        return response()->json(['coupons' => $coupons]);
    }

    public function share(): array
    {
        return [
            'settings' => SiteService::settings(),
            'categories' => $this->categoriesData(),
            'coupons' => $this->couponsData(),
        ];
    }

    public function categoriesData(): array
    {
        try {
            return Category::orderBy('id')->get()->map(function ($c) {
                return [
                    'slug' => $c->slug,
                    'name' => $c->name,
                    'tagline' => $c->tagline,
                    'image' => $c->image,
                    'accent' => $c->accent,
                ];
            })->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function couponsData(): array
    {
        try {
            return Coupon::all()->map(fn ($c) => $c->toCouponArray())->all();
        } catch (\Throwable $e) {
            return [];
        }
    }
}