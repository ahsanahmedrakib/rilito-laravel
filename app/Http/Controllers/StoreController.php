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

        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }

        if ($request->filled('q')) {
            $tokens = preg_split('/\s+/', strtolower(trim((string) $request->input('q'))));
            $query->where(function ($q) use ($tokens) {
                foreach ($tokens as $token) {
                    if ($token === '') {
                        continue;
                    }
                    $like = '%'.$token.'%';
                    $q->where(function ($inner) use ($like) {
                        $inner->where('name', 'like', $like)
                            ->orWhere('description', 'like', $like)
                            ->orWhere('category', 'like', $like)
                            ->orWhere('tags', 'like', $like);
                    });
                }
            });
        }

        $perPage = min(max((int) $request->input('per_page', 100), 1), 100);
        $products = $query->orderBy('id')->paginate($perPage)->withQueryString();

        return response()->json([
            'products' => collect($products->items())->map(fn ($p) => $p->toProductArray())->values(),
            'meta' => [
                'currentPage' => $products->currentPage(),
                'lastPage' => $products->lastPage(),
                'perPage' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function product(string $slug)
    {
        $product = Product::where('slug', $slug)->where('deleted', false)->first();
        if (! $product) {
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
        $coupons = Coupon::all()
            ->filter(fn ($c) => $c->isUsable())
            ->map(fn ($c) => $c->toCouponArray())
            ->values();

        return response()->json(['coupons' => $coupons]);
    }

    public function validateCoupon(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        $coupon = Coupon::findValid($data['code']);
        if (! $coupon) {
            return response()->json(['error' => 'Invalid or expired coupon.'], 422);
        }

        $subtotal = (float) $data['subtotal'];
        if ($subtotal < $coupon->min_subtotal) {
            return response()->json([
                'error' => "Coupon requires a minimum order of {$coupon->min_subtotal}.",
            ], 422);
        }

        return response()->json([
            'coupon' => $coupon->toCouponArray(),
            'discount' => $coupon->discountFor($subtotal),
        ]);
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
