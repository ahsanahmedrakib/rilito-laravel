<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Category;
use App\Models\ContactQuery;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Services\SiteService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminController
{
    public function products(Request $request)
    {
        $includeDeleted = $request->boolean('deleted');
        $query = Product::query();
        if ($includeDeleted) {
            $query->where('deleted', true);
        } else {
            $query->where('deleted', false);
        }
        $products = $query->orderBy('id')->get()->map(fn ($p) => $p->toProductArray());
        return response()->json(['products' => $products]);
    }

    public function storeProduct(Request $request)
    {
        $data = $this->validateProduct($request);

        $slug = $data['slug'] ?? $this->uniqueSlug($data['name']);
        $category = $data['category'] ?? 'general';
        $product = Product::create(array_merge($data, [
            'slug' => $slug,
            'sku' => $data['sku'] ?? $this->uniqueSku($category),
            'pid' => $data['pid'] ?? ('p-' . str_pad((string) (Product::max('id') + 1), 3, '0', STR_PAD_LEFT)),
            'category' => $category,
            'size_stock' => $request->input('sizeStock', []),
            'size_guide_image' => (string) ($request->input('sizeGuideImage') ?? ''),
            'rating' => 0,
            'review_count' => 0,
        ]));

        return response()->json(['product' => $product->toProductArray()], 201);
    }

    public function updateProduct(Request $request, string $id)
    {
        $product = Product::where('pid', $id)->orWhere('id', $id)->first();
        if (!$product) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $this->validateProduct($request, $product);

        $changes = [
            'size_stock' => $request->input('sizeStock', $product->size_stock ?? []),
            'size_guide_image' => (string) ($request->input('sizeGuideImage') ?? $product->size_guide_image ?? ''),
            'deleted' => $request->boolean('deleted', $product->deleted),
        ];

        if (empty($data['slug']) || $data['slug'] === $product->slug) {
            unset($data['slug']);
        }
        if (empty($data['sku']) || $data['sku'] === $product->sku) {
            unset($data['sku']);
        }

        $product->update(array_merge($data, $changes));

        return response()->json(['product' => $product->fresh()->toProductArray()]);
    }

    public function uploadProductImage(Request $request)
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:5120'],
        ]);

        $path = $request->file('image')->store('products', 'public');
        $url = url('storage/' . $path);

        return response()->json(['url' => $url, 'path' => $path]);
    }

    public function deleteProduct(Request $request, string $id)
    {
        $product = Product::where('pid', $id)->orWhere('id', $id)->first();
        if (!$product) {
            return response()->json(['error' => 'Not found'], 404);
        }
        if ($request->boolean('permanent')) {
            $product->delete();
        } else {
            $product->update(['deleted' => true]);
        }
        return response()->json(['ok' => true]);
    }

    public function restoreProduct(Request $request, string $id)
    {
        $product = Product::where('pid', $id)->orWhere('id', $id)->first();
        if (!$product) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $product->update(['deleted' => false]);
        return response()->json(['ok' => true]);
    }

    private function validateProduct(Request $request, ?Product $existing = null): array
    {
        return $request->validate([
            'pid' => ['nullable', 'string', Rule::unique('products', 'pid')->ignore($existing?->id)],
            'slug' => ['nullable', 'string', Rule::unique('products', 'slug')->ignore($existing?->id)],
            'sku' => ['nullable', 'string', 'regex:/^[A-Z0-9-]+$/i', Rule::unique('products', 'sku')->ignore($existing?->id)],
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'category' => ['required', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'salePrice' => ['nullable', 'numeric', 'min:0'],
            'images' => ['nullable', 'array'],
            'images.*' => ['string'],
            'description' => ['nullable', 'string'],
            'details' => ['nullable', 'array'],
            'details.*' => ['string'],
            'sizes' => ['nullable', 'array'],
            'sizes.*' => ['string'],
            'colors' => ['nullable', 'array'],
            'colors.*.name' => ['string'],
            'colors.*.hex' => ['string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'isBestSeller' => ['nullable', 'boolean'],
            'isNew' => ['nullable', 'boolean'],
            'featured' => ['nullable', 'boolean'],
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        if ($base === '') $base = 'product';
        $slug = $base;
        $i = 2;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i;
            $i++;
        }
        return $slug;
    }

    private function uniqueSku(string $category): string
    {
        $prefix = 'RIL-' . strtoupper(substr(str_replace(['-', ' '], '', $category), 0, 4) ?: 'GEN');
        $i = 1;
        $sku = '';
        do {
            $sku = $prefix . '-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);
            $i++;
        } while (Product::where('sku', $sku)->exists());
        return $sku;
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
                'count' => $c->productCount(),
            ];
        });
        return response()->json(['categories' => $categories]);
    }

    public function storeCategory(Request $request)
    {
        $data = $this->validateCategory($request);
        $category = Category::create([
            'slug' => $data['slug'],
            'name' => $data['name'],
            'tagline' => $data['tagline'] ?? '',
            'image' => $data['image'] ?? '',
            'accent' => $data['accent'] ?? '#111318',
        ]);
        return response()->json(['category' => $category], 201);
    }

    public function updateCategory(Request $request, string $slug)
    {
        $category = Category::where('slug', $slug)->first();
        if (!$category) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $this->validateCategory($request, $category);
        $category->update($data);
        return response()->json(['category' => $category->fresh()]);
    }

    public function deleteCategory(Request $request, string $slug)
    {
        $category = Category::where('slug', $slug)->first();
        if (!$category) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $inUse = Product::where('category', $slug)->where('deleted', false)->exists();
        if ($inUse) {
            return response()->json(['error' => 'Category has active products'], 422);
        }
        $category->delete();
        return response()->json(['ok' => true]);
    }

    private function validateCategory(Request $request, ?Category $existing = null): array
    {
        return $request->validate([
            'slug' => ['required', 'string', Rule::unique('categories', 'slug')->ignore($existing?->id)],
            'name' => ['required', 'string', 'min:2'],
            'tagline' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
            'accent' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
    }

    public function orders()
    {
        $orders = Order::orderBy('id', 'desc')->get()->map(fn ($o) => $o->toOrderArray());
        return response()->json(['orders' => $orders]);
    }

    public function updateOrder(Request $request, string $id)
    {
        $order = Order::where('oid', $id)->first();
        if (!$order) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'status' => ['nullable', 'string'],
            'tracking' => ['nullable', 'array'],
            'tracking.courier' => ['nullable', 'string'],
            'tracking.trackingId' => ['nullable', 'string'],
            'tracking.note' => ['nullable', 'string'],
        ]);
        $order->status = $data['status'] ?? $order->status;
        if (isset($data['tracking'])) {
            $order->tracking = $data['tracking'];
        }
        $order->save();
        return response()->json(['order' => $order->fresh()->toOrderArray()]);
    }

    public function coupons()
    {
        $coupons = Coupon::orderBy('id')->get()->map(fn ($c) => $c->toCouponArray());
        return response()->json(['coupons' => $coupons]);
    }

    public function storeCoupon(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^[A-Z0-9]+$/i', 'unique:coupons,code'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:1'],
            'active' => ['nullable', 'boolean'],
        ]);
        $coupon = Coupon::create([
            'code' => strtoupper($data['code']),
            'type' => $data['type'],
            'value' => $data['value'],
            'active' => $request->boolean('active', true),
        ]);
        return response()->json(['coupon' => $coupon->toCouponArray()], 201);
    }

    public function updateCoupon(Request $request, string $code)
    {
        $coupon = Coupon::where('code', $code)->first();
        if (!$coupon) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'code' => ['nullable', 'string', 'regex:/^[A-Z0-9]+$/i', Rule::unique('coupons', 'code')->ignore($coupon->id)],
            'type' => ['nullable', 'in:percent,fixed'],
            'value' => ['nullable', 'numeric', 'min:1'],
            'active' => ['nullable', 'boolean'],
        ]);
        if (isset($data['code'])) $coupon->code = strtoupper($data['code']);
        if (isset($data['type'])) $coupon->type = $data['type'];
        if (isset($data['value'])) $coupon->value = $data['value'];
        if ($request->has('active')) $coupon->active = $request->boolean('active');
        $coupon->save();
        return response()->json(['coupon' => $coupon->fresh()->toCouponArray()]);
    }

    public function deleteCoupon(Request $request, string $code)
    {
        $coupon = Coupon::where('code', $code)->first();
        if (!$coupon) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $coupon->delete();
        return response()->json(['ok' => true]);
    }

    public function users()
    {
        $users = Customer::orderBy('id')->get()->map(function ($u) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
                'address' => $u->address,
                'city' => $u->city,
                'createdAt' => $u->created_at ? $u->created_at->toISOString() : '',
            ];
        });
        return response()->json(['users' => $users]);
    }

    public function updateUser(Request $request, string $id)
    {
        $user = Customer::find($id);
        if (!$user) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2'],
            'email' => ['nullable', 'email', Rule::unique('customers', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'regex:/^01\d{9}$/'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);
        if (isset($data['name'])) $user->name = $data['name'];
        if (isset($data['email'])) $user->email = $data['email'];
        if (isset($data['phone'])) $user->phone = $data['phone'];
        if (isset($data['address'])) $user->address = $data['address'];
        if (isset($data['city'])) $user->city = $data['city'];
        if (!empty($data['password'])) $user->password_hash = Customer::hashPassword($data['password']);
        $user->save();
        return response()->json(['ok' => true]);
    }

    public function deleteUser(Request $request, string $id)
    {
        $user = Customer::find($id);
        if (!$user) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $user->delete();
        return response()->json(['ok' => true]);
    }

    public function reviews(Request $request)
    {
        $status = $request->input('status', '');
        $query = Review::query();
        if ($status !== '') {
            $query->where('status', $status);
        }
        $reviews = $query->orderBy('id', 'desc')->get()->map(fn ($r) => $r->toReviewArray());
        return response()->json(['reviews' => $reviews]);
    }

    public function updateReview(Request $request, string $id)
    {
        $review = Review::where('rid', $id)->first();
        if (!$review) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'verified' => ['nullable', 'boolean'],
        ]);
        if (isset($data['status'])) $review->status = $data['status'];
        if (isset($data['rating'])) $review->rating = $data['rating'];
        if (isset($data['title'])) $review->title = $data['title'];
        if (isset($data['body'])) $review->body = $data['body'];
        if ($request->has('verified')) $review->verified = $request->boolean('verified');
        $review->save();

        if (isset($data['status']) && in_array($data['status'], ['approved', 'rejected'])) {
            $this->recalcProductRating($review->product_id);
        }

        return response()->json(['ok' => true]);
    }

    public function deleteReview(Request $request, string $id)
    {
        $review = Review::where('rid', $id)->first();
        if (!$review) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $productId = $review->product_id;
        $review->delete();
        $this->recalcProductRating($productId);
        return response()->json(['ok' => true]);
    }

    private function recalcProductRating(string $productId): void
    {
        $product = Product::where('pid', $productId)->first();
        if (!$product) return;
        $approved = Review::where('product_id', $productId)->where('status', 'approved')->get();
        if ($approved->isEmpty()) {
            $product->rating = 0;
            $product->review_count = 0;
        } else {
            $product->rating = round($approved->avg('rating'), 1);
            $product->review_count = $approved->count();
        }
        $product->save();
    }

    public function contact(Request $request)
    {
        $query = ContactQuery::orderBy('id', 'desc');
        if ($request->input('read') === 'unread') $query->where('read', false);
        if ($request->input('read') === 'read') $query->where('read', true);
        $queries = $query->get()->map(fn ($c) => $c->toContactArray());
        return response()->json(['queries' => $queries]);
    }

    public function updateContact(Request $request, string $id)
    {
        $query = ContactQuery::find($id);
        if (!$query) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'read' => ['nullable', 'boolean'],
            'name' => ['nullable', 'string'],
            'phone' => ['nullable', 'string'],
            'email' => ['nullable', 'email'],
            'subject' => ['nullable', 'string'],
            'message' => ['nullable', 'string'],
        ]);
        foreach (['name', 'phone', 'email', 'subject', 'message'] as $f) {
            if (isset($data[$f])) $query->{$f} = $data[$f];
        }
        if ($request->has('read')) $query->read = $request->boolean('read');
        $query->save();
        return response()->json(['ok' => true]);
    }

    public function settings()
    {
        return response()->json(['settings' => SiteService::settings()]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->all();
        if (array_key_exists('settings', $data)) {
            $data = $data['settings'];
        }
        foreach ($data as $key => $value) {
            if (in_array($key, ['qrImage', 'paymentNumber', 'paymentNote', 'shippingFee', 'freeShippingThreshold', 'marqueeTexts', 'heroSlides', 'homeValues', 'testimonials', 'editorialBanner', 'blogPosts', 'pageContents', 'faqs', 'newsletter'])) {
                if ($request->has($key)) {
                    Setting::set($key, $value);
                }
            }
        }
        return response()->json(['ok' => true, 'settings' => SiteService::settings()]);
    }

    public function dashboard()
    {
        $orders = Order::count();
        $revenue = (int) Order::sum('total');
        $products = Product::where('deleted', false)->count();
        $coupons = Coupon::where('active', true)->count();

        $recentOrders = Order::orderBy('id', 'desc')->limit(6)->get()->map(fn ($o) => $o->toOrderArray());
        $stockAlerts = Product::where('deleted', false)->where('stock', '<=', 10)->orderBy('stock')
            ->get()->map(fn ($p) => $p->toProductArray());

        return response()->json([
            'stats' => compact('orders', 'revenue', 'products', 'coupons'),
            'recentOrders' => $recentOrders,
            'stockAlerts' => $stockAlerts,
        ]);
    }

    public function admins()
    {
        $admins = Admin::orderBy('id')->get()->map(fn ($a) => [
            'id' => $a->id,
            'name' => $a->name,
            'email' => $a->email,
            'role' => $a->role,
        ]);
        return response()->json(['admins' => $admins]);
    }
}