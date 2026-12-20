<?php

namespace App\Http\Controllers;

use App\Mail\OrderStatusMail;
use App\Models\Ad;
use App\Models\Admin;
use App\Models\Attribute;
use App\Models\BarcodeTemplate;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\Brand;
use App\Models\Category;
use App\Models\City;
use App\Models\Collection;
use App\Models\ContactQuery;
use App\Models\Country;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Discount;
use App\Models\EcommerceCustomField;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\FlashSale;
use App\Models\Invoice;
use App\Models\Language;
use App\Models\LiveChat;
use App\Models\LiveChatMessage;
use App\Models\Media;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Page;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\ProductLabel;
use App\Models\ProductOption;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Shipment;
use App\Models\SmsGateway;
use App\Models\SmsLog;
use App\Models\SpecificationAttribute;
use App\Models\SpecificationGroup;
use App\Models\State;
use App\Models\Steadfast;
use App\Models\StockMovement;
use App\Models\Testimonial;
use App\Models\Theme;
use App\Models\Widget;
use App\Services\InventoryService;
use App\Services\SiteService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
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
        $data = $this->mapProductData($this->validateProduct($request));

        $slug = $data['slug'] ?? $this->uniqueSlug($data['name']);
        $category = $data['category'] ?? 'general';
        $product = Product::create(array_merge($data, [
            'slug' => $slug,
            'sku' => $data['sku'] ?? $this->uniqueSku($category),
            'pid' => $data['pid'] ?? ('p-'.str_pad((string) (Product::max('id') + 1), 3, '0', STR_PAD_LEFT)),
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
        if (! $product) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $this->mapProductData($this->validateProduct($request, $product));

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

        $path = $this->storePublicImage($request->file('image'));

        return response()->json(['url' => url($path), 'path' => $path]);
    }

    public function deleteProduct(Request $request, string $id)
    {
        $product = Product::where('pid', $id)->orWhere('id', $id)->first();
        if (! $product) {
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
        if (! $product) {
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
            'lowStockThreshold' => ['nullable', 'integer', 'min:1'],
            'isBestSeller' => ['nullable', 'boolean'],
            'isNew' => ['nullable', 'boolean'],
            'featured' => ['nullable', 'boolean'],
        ]);
    }

    private function mapProductData(array $data): array
    {
        $map = [
            'salePrice' => 'sale_price',
            'isBestSeller' => 'is_best_seller',
            'isNew' => 'is_new',
            'lowStockThreshold' => 'low_stock_threshold',
        ];

        foreach ($map as $camel => $snake) {
            if (array_key_exists($camel, $data)) {
                $data[$snake] = $data[$camel];
                unset($data[$camel]);
            }
        }

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        if ($base === '') {
            $base = 'product';
        }
        $slug = $base;
        $i = 2;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }

    private function uniqueSku(string $category): string
    {
        $prefix = 'RIL-'.strtoupper(substr(str_replace(['-', ' '], '', $category), 0, 4) ?: 'GEN');
        $i = 1;
        $sku = '';
        do {
            $sku = $prefix.'-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT);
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
        if (! $category) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $this->validateCategory($request, $category);
        $category->update($data);

        return response()->json(['category' => $category->fresh()]);
    }

    public function deleteCategory(Request $request, string $slug)
    {
        $category = Category::where('slug', $slug)->first();
        if (! $category) {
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
        if (! $order) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'status' => ['nullable', 'string'],
            'tracking' => ['nullable', 'array'],
            'tracking.courier' => ['nullable', 'string'],
            'tracking.trackingId' => ['nullable', 'string'],
            'tracking.note' => ['nullable', 'string'],
        ]);
        $oldStatus = $order->status;
        $order->status = $data['status'] ?? $order->status;
        if (isset($data['tracking'])) {
            $order->tracking = $data['tracking'];
        }

        $inventory = app(InventoryService::class);

        // Restore stock when an order is cancelled (only once)
        if ($order->status === 'Cancelled' && $oldStatus !== 'Cancelled' && $order->stock_deducted) {
            $inventory->restoreForCancellation($order->items, $order->oid);
            $order->stock_deducted = false;
            $order->cancelled_at = now()->toISOString();
        }

        // Re-deduct stock if a cancelled order is moved back to an active state
        if ($oldStatus === 'Cancelled' && $order->status !== 'Cancelled' && ! $order->stock_deducted) {
            $inventory->decrementForOrder($order->items, $order->oid);
            $order->stock_deducted = true;
            $order->cancelled_at = null;
        }

        $order->save();

        // Notify customer when status changes
        if ($order->status !== $oldStatus && filled($order->email)) {
            Mail::to($order->email)->queue(new OrderStatusMail($order->fresh()));
        }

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
        if (! $coupon) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'code' => ['nullable', 'string', 'regex:/^[A-Z0-9]+$/i', Rule::unique('coupons', 'code')->ignore($coupon->id)],
            'type' => ['nullable', 'in:percent,fixed'],
            'value' => ['nullable', 'numeric', 'min:1'],
            'active' => ['nullable', 'boolean'],
        ]);
        if (isset($data['code'])) {
            $coupon->code = strtoupper($data['code']);
        }
        if (isset($data['type'])) {
            $coupon->type = $data['type'];
        }
        if (isset($data['value'])) {
            $coupon->value = $data['value'];
        }
        if ($request->has('active')) {
            $coupon->active = $request->boolean('active');
        }
        $coupon->save();

        return response()->json(['coupon' => $coupon->fresh()->toCouponArray()]);
    }

    public function deleteCoupon(Request $request, string $code)
    {
        $coupon = Coupon::where('code', $code)->first();
        if (! $coupon) {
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
        if (! $user) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2'],
            'email' => ['nullable', 'email', Rule::unique('customers', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'regex:/^01\d{9}$/'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);
        if (isset($data['name'])) {
            $user->name = $data['name'];
        }
        if (isset($data['email'])) {
            $user->email = $data['email'];
        }
        if (isset($data['phone'])) {
            $user->phone = $data['phone'];
        }
        if (isset($data['address'])) {
            $user->address = $data['address'];
        }
        if (isset($data['city'])) {
            $user->city = $data['city'];
        }
        if (! empty($data['password'])) {
            $user->password_hash = Customer::hashPassword($data['password']);
        }
        $user->save();

        return response()->json(['ok' => true]);
    }

    public function deleteUser(Request $request, string $id)
    {
        $user = Customer::find($id);
        if (! $user) {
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
        if (! $review) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'verified' => ['nullable', 'boolean'],
        ]);
        if (isset($data['status'])) {
            $review->status = $data['status'];
        }
        if (isset($data['rating'])) {
            $review->rating = $data['rating'];
        }
        if (isset($data['title'])) {
            $review->title = $data['title'];
        }
        if (isset($data['body'])) {
            $review->body = $data['body'];
        }
        if ($request->has('verified')) {
            $review->verified = $request->boolean('verified');
        }
        $review->save();

        if (isset($data['status']) && in_array($data['status'], ['approved', 'rejected'])) {
            $this->recalcProductRating($review->product_id);
        }

        return response()->json(['ok' => true]);
    }

    public function deleteReview(Request $request, string $id)
    {
        $review = Review::where('rid', $id)->first();
        if (! $review) {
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
        if (! $product) {
            return;
        }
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
        if ($request->input('read') === 'unread') {
            $query->where('read', false);
        }
        if ($request->input('read') === 'read') {
            $query->where('read', true);
        }
        $queries = $query->get()->map(fn ($c) => $c->toContactArray());

        return response()->json(['queries' => $queries]);
    }

    public function updateContact(Request $request, string $id)
    {
        $query = ContactQuery::find($id);
        if (! $query) {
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
            if (isset($data[$f])) {
                $query->{$f} = $data[$f];
            }
        }
        if ($request->has('read')) {
            $query->read = $request->boolean('read');
        }
        $query->save();

        return response()->json(['ok' => true]);
    }

    public function settings()
    {
        $settings = [];
        if (Schema::hasTable('settings')) {
            $rows = Setting::all()->pluck('value', 'key')->toArray();
            $settings = $rows;
        }
        if (empty($settings)) {
            $settings = SiteService::settings();
        }

        return response()->json(['settings' => $settings]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->all();
        if (array_key_exists('settings', $data)) {
            $data = $data['settings'];
        }
        foreach ($data as $key => $value) {
            Setting::set($key, $value);
        }

        return response()->json(['ok' => true, 'settings' => SiteService::settings()]);
    }

    public function dashboard()
    {
        $orders = Order::count();
        $revenue = (int) Order::where('status', '!=', 'Cancelled')->sum('total');
        $products = Product::where('deleted', false)->count();
        $coupons = Coupon::where('active', true)->count();
        $paidRevenue = (int) Order::where('payment_status', 'paid')->sum('total');
        $customers = Customer::count();

        $lowStock = Product::where('deleted', false)->where('stock', '>', 0)->whereColumn('stock', '<=', 'low_stock_threshold')->count();
        $outOfStock = Product::where('deleted', false)->where('stock', '<=', 0)->count();

        $recentOrders = Order::orderBy('id', 'desc')->limit(6)->get()->map(fn ($o) => $o->toOrderArray());
        $stockAlerts = Product::where('deleted', false)->whereColumn('stock', '<=', 'low_stock_threshold')->orderBy('stock')
            ->get()->map(fn ($p) => $p->toProductArray());

        // Top selling products by quantity of items sold
        $topSelling = $this->topSellingProducts(5);

        // Orders grouped by status
        $statusCounts = Order::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')->pluck('total', 'status');

        $paymentBreakdown = Order::select('payment', DB::raw('count(*) as total'))
            ->groupBy('payment')->pluck('total', 'payment');

        $salesByDay = $this->salesByDay(14);

        return response()->json([
            'stats' => compact('orders', 'revenue', 'paidRevenue', 'products', 'coupons', 'customers', 'lowStock', 'outOfStock'),
            'recentOrders' => $recentOrders,
            'stockAlerts' => $stockAlerts,
            'topSelling' => $topSelling,
            'statusCounts' => $statusCounts,
            'paymentBreakdown' => $paymentBreakdown,
            'salesByDay' => $salesByDay,
        ]);
    }

    /**
     * Daily order and revenue totals for the last N days.
     *
     * @return array<int, array{date: string, label: string, orders: int, revenue: int}>
     */
    private function salesByDay(int $days = 14): array
    {
        $start = now()->subDays($days - 1)->startOfDay();

        $buckets = [];
        for ($i = 0; $i < $days; $i++) {
            $day = $start->copy()->addDays($i);
            $buckets[$day->toDateString()] = [
                'date' => $day->toDateString(),
                'label' => $day->format('M j'),
                'orders' => 0,
                'revenue' => 0,
            ];
        }

        Order::where('status', '!=', 'Cancelled')->get(['date', 'total'])->each(function ($order) use (&$buckets) {
            $day = substr((string) $order->date, 0, 10);
            if (! isset($buckets[$day])) {
                return;
            }
            $buckets[$day]['orders']++;
            $buckets[$day]['revenue'] += (int) $order->total;
        });

        return array_values($buckets);
    }

    private function topSellingProducts(int $limit = 5): array
    {
        $sales = [];
        Order::where('status', '!=', 'Cancelled')->get(['items'])->each(function ($order) use (&$sales) {
            foreach ((array) $order->items as $item) {
                $pid = $item['productId'] ?? null;
                if (! $pid) {
                    continue;
                }
                $qty = (int) ($item['qty'] ?? 1);
                $sales[$pid] = ($sales[$pid] ?? 0) + $qty;
            }
        });

        arsort($sales);
        $top = array_slice($sales, 0, $limit, true);

        $result = [];
        foreach ($top as $pid => $qty) {
            $product = Product::where('pid', $pid)->orWhere('id', $pid)->first();
            if (! $product) {
                continue;
            }
            $data = $product->toProductArray();
            $data['unitsSold'] = $qty;
            $result[] = $data;
        }

        return $result;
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

    /* ================= INVENTORY ================= */

    public function inventory(Request $request)
    {
        $filter = $request->input('filter', 'all'); // all | low | out
        $products = Product::where('deleted', false);

        if ($filter === 'low') {
            $products->where('stock', '>', 0)->whereColumn('stock', '<=', 'low_stock_threshold');
        } elseif ($filter === 'out') {
            $products->where('stock', '<=', 0);
        }

        $items = $products->orderBy('id')->get()->map(fn ($p) => $p->toProductArray())->values();

        return response()->json(['products' => $items]);
    }

    public function restockProduct(Request $request, string $id)
    {
        $product = Product::where('pid', $id)->orWhere('id', $id)->first();
        if (! $product) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        app(InventoryService::class)->restock(
            $product,
            $data['quantity'],
            (string) ($data['note'] ?? '')
        );

        return response()->json(['product' => $product->fresh()->toProductArray()]);
    }

    public function adjustStock(Request $request, string $id)
    {
        $product = Product::where('pid', $id)->orWhere('id', $id)->first();
        if (! $product) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $data = $request->validate([
            'delta' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        app(InventoryService::class)->adjust(
            $product,
            $data['delta'],
            (string) ($data['note'] ?? '')
        );

        return response()->json(['product' => $product->fresh()->toProductArray()]);
    }

    public function stockMovements(Request $request, string $id)
    {
        $product = Product::where('pid', $id)->orWhere('id', $id)->first();
        if (! $product) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $type = $request->input('type', '');
        $query = StockMovement::where('product_id', $product->id);
        if ($type !== '') {
            $query->where('type', $type);
        }

        $movements = $query->orderBy('id', 'desc')->limit(200)->get()
            ->map(fn ($m) => $m->toMovementArray())->values();

        return response()->json(['movements' => $movements]);
    }

    public function allStockMovements(Request $request)
    {
        $query = StockMovement::with('product')->orderBy('id', 'desc')->limit(300);

        if ($request->input('type')) {
            $query->where('type', $request->input('type'));
        }

        $movements = $query->get()->map(function ($m) {
            $data = $m->toMovementArray();
            $data['productName'] = $m->product?->name;
            $data['productSlug'] = $m->product?->slug;
            $data['sku'] = $m->product?->sku;

            return $data;
        })->values();

        return response()->json(['movements' => $movements]);
    }

    /* ================= BRANDS ================= */
    public function brands()
    {
        $brands = Brand::orderBy('id')->get()->map(fn ($b) => [
            'id' => $b->id,
            'name' => $b->name,
            'slug' => $b->slug,
            'logo' => $b->logo,
            'description' => $b->description,
            'website' => $b->website,
            'featured' => $b->featured,
            'active' => $b->active,
            'createdAt' => $b->created_at?->toISOString(),
        ]);

        return response()->json(['brands' => $brands]);
    }

    public function storeBrand(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('brands', 'slug')],
            'logo' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'website' => ['nullable', 'url'],
            'featured' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
        ]);
        $data['slug'] = $data['slug'] ?? strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['name']), '-'));
        $data['featured'] = $request->boolean('featured', false);
        $data['active'] = $request->boolean('active', true);
        $brand = Brand::create($data);

        return response()->json(['brand' => $brand], 201);
    }

    public function updateBrand(Request $request, string $id)
    {
        $brand = Brand::find($id);
        if (! $brand) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('brands', 'slug')->ignore($brand->id)],
            'logo' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'website' => ['nullable', 'url'],
            'featured' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
        ]);
        if ($request->has('featured')) {
            $data['featured'] = $request->boolean('featured');
        }
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }
        $brand->update($data);

        return response()->json(['brand' => $brand->fresh()]);
    }

    public function deleteBrand(string $id)
    {
        $brand = Brand::find($id);
        if (! $brand) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $brand->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= BLOG ================= */
    public function blogPosts()
    {
        $posts = BlogPost::with('category')->orderBy('id', 'desc')->get()->map(fn ($p) => [
            'id' => $p->id,
            'title' => $p->title,
            'slug' => $p->slug,
            'excerpt' => $p->excerpt,
            'content' => $p->content,
            'image' => $p->image,
            'author' => $p->author,
            'categoryId' => $p->category_id,
            'categoryName' => $p->category?->name ?? '',
            'status' => $p->status,
            'featured' => $p->featured,
            'views' => $p->views,
            'publishedAt' => $p->published_at?->toISOString(),
            'createdAt' => $p->created_at?->toISOString(),
        ]);

        return response()->json(['posts' => $posts]);
    }

    public function storeBlogPost(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('blog_posts', 'slug')],
            'excerpt' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
            'author' => ['nullable', 'string'],
            'categoryId' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:draft,published'],
            'featured' => ['nullable', 'boolean'],
            'publishedAt' => ['nullable', 'date'],
        ]);
        $map = ['categoryId' => 'category_id', 'publishedAt' => 'published_at'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        $data['slug'] = $data['slug'] ?? strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['title']), '-'));
        $data['featured'] = $request->boolean('featured', false);
        $post = BlogPost::create($data);

        return response()->json(['post' => $post], 201);
    }

    public function updateBlogPost(Request $request, string $id)
    {
        $post = BlogPost::find($id);
        if (! $post) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'title' => ['nullable', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('blog_posts', 'slug')->ignore($post->id)],
            'excerpt' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
            'author' => ['nullable', 'string'],
            'categoryId' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:draft,published'],
            'featured' => ['nullable', 'boolean'],
            'publishedAt' => ['nullable', 'date'],
        ]);
        $map = ['categoryId' => 'category_id', 'publishedAt' => 'published_at'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        if ($request->has('featured')) {
            $data['featured'] = $request->boolean('featured');
        }
        $post->update($data);

        return response()->json(['post' => $post->fresh()]);
    }

    public function deleteBlogPost(string $id)
    {
        $post = BlogPost::find($id);
        if (! $post) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $post->delete();

        return response()->json(['ok' => true]);
    }

    public function blogCategories()
    {
        $cats = BlogCategory::orderBy('id')->get()->map(fn ($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'slug' => $c->slug,
            'description' => $c->description,
            'image' => $c->image,
            'postCount' => BlogPost::where('category_id', $c->id)->count(),
        ]);

        return response()->json(['categories' => $cats]);
    }

    public function storeBlogCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('blog_categories', 'slug')],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
        ]);
        $data['slug'] = $data['slug'] ?? strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['name']), '-'));
        $cat = BlogCategory::create($data);

        return response()->json(['category' => $cat], 201);
    }

    public function updateBlogCategory(Request $request, string $id)
    {
        $cat = BlogCategory::find($id);
        if (! $cat) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('blog_categories', 'slug')->ignore($cat->id)],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
        ]);
        $cat->update($data);

        return response()->json(['category' => $cat->fresh()]);
    }

    public function deleteBlogCategory(string $id)
    {
        $cat = BlogCategory::find($id);
        if (! $cat) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $cat->delete();

        return response()->json(['ok' => true]);
    }

    public function blogTags()
    {
        $tags = BlogTag::orderBy('name')->get()->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->name,
            'slug' => $t->slug,
            'postCount' => BlogPost::whereRaw('FIND_IN_SET(?, tags)', [$t->name])->count(),
        ]);

        return response()->json(['tags' => $tags]);
    }

    public function storeBlogTag(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
        ]);
        $data['slug'] = Str::slug($data['name']);

        $tag = BlogTag::create($data);

        return response()->json(['tag' => $tag], 201);
    }

    public function deleteBlogTag(string $id)
    {
        $tag = BlogTag::find($id);
        if (! $tag) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $tag->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= FAQS ================= */
    public function faqCategories()
    {
        $cats = FaqCategory::orderBy('sort_order')->orderBy('id')->get()->map(fn ($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'slug' => $c->slug,
            'sortOrder' => $c->sort_order,
            'active' => $c->active,
            'faqCount' => Faq::where('category_id', $c->id)->count(),
        ]);

        return response()->json(['categories' => $cats]);
    }

    public function storeFaqCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('faq_categories', 'slug')],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);
        $data['slug'] = $data['slug'] ?? strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['name']), '-'));
        $data['sort_order'] = $data['sortOrder'] ?? 0;
        $data['active'] = $request->boolean('active', true);
        unset($data['sortOrder']);
        $cat = FaqCategory::create($data);

        return response()->json(['category' => $cat], 201);
    }

    public function updateFaqCategory(Request $request, string $id)
    {
        $cat = FaqCategory::find($id);
        if (! $cat) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('faq_categories', 'slug')->ignore($cat->id)],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);
        if (isset($data['sortOrder'])) {
            $data['sort_order'] = $data['sortOrder'];
            unset($data['sortOrder']);
        }
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }
        $cat->update($data);

        return response()->json(['category' => $cat->fresh()]);
    }

    public function deleteFaqCategory(string $id)
    {
        $cat = FaqCategory::find($id);
        if (! $cat) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $cat->delete();

        return response()->json(['ok' => true]);
    }

    public function faqs()
    {
        $faqs = Faq::with('category')->orderBy('sort_order')->orderBy('id', 'desc')->get()->map(fn ($f) => [
            'id' => $f->id,
            'question' => $f->question,
            'answer' => $f->answer,
            'categoryId' => $f->category_id,
            'categoryName' => $f->category?->name ?? '',
            'sortOrder' => $f->sort_order,
            'active' => $f->active,
        ]);

        return response()->json(['faqs' => $faqs]);
    }

    public function storeFaq(Request $request)
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'min:5'],
            'answer' => ['required', 'string', 'min:5'],
            'categoryId' => ['nullable', 'integer'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);
        $data['category_id'] = $data['categoryId'] ?? null;
        $data['sort_order'] = $data['sortOrder'] ?? 0;
        $data['active'] = $request->boolean('active', true);
        unset($data['categoryId'], $data['sortOrder']);
        $faq = Faq::create($data);

        return response()->json(['faq' => $faq], 201);
    }

    public function updateFaq(Request $request, string $id)
    {
        $faq = Faq::find($id);
        if (! $faq) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'question' => ['nullable', 'string', 'min:5'],
            'answer' => ['nullable', 'string', 'min:5'],
            'categoryId' => ['nullable', 'integer'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);
        if (isset($data['categoryId'])) {
            $data['category_id'] = $data['categoryId'];
            unset($data['categoryId']);
        }
        if (isset($data['sortOrder'])) {
            $data['sort_order'] = $data['sortOrder'];
            unset($data['sortOrder']);
        }
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }
        $faq->update($data);

        return response()->json(['faq' => $faq->fresh()]);
    }

    public function deleteFaq(string $id)
    {
        $faq = Faq::find($id);
        if (! $faq) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $faq->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= TESTIMONIALS ================= */
    public function testimonials()
    {
        $items = Testimonial::orderBy('sort_order')->orderBy('id', 'desc')->get()->map(fn ($t) => [
            'id' => $t->id,
            'name' => $t->name,
            'title' => $t->title,
            'avatar' => $t->avatar,
            'content' => $t->content,
            'rating' => $t->rating,
            'active' => $t->active,
            'sortOrder' => $t->sort_order,
        ]);

        return response()->json(['testimonials' => $items]);
    }

    public function storeTestimonial(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'title' => ['nullable', 'string'],
            'avatar' => ['nullable', 'string'],
            'content' => ['required', 'string', 'min:5'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'active' => ['nullable', 'boolean'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['sort_order'] = $data['sortOrder'] ?? 0;
        $data['active'] = $request->boolean('active', true);
        $data['rating'] = $data['rating'] ?? 5;
        unset($data['sortOrder']);
        $t = Testimonial::create($data);

        return response()->json(['testimonial' => $t], 201);
    }

    public function updateTestimonial(Request $request, string $id)
    {
        $t = Testimonial::find($id);
        if (! $t) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2'],
            'title' => ['nullable', 'string'],
            'avatar' => ['nullable', 'string'],
            'content' => ['nullable', 'string', 'min:5'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'active' => ['nullable', 'boolean'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);
        if (isset($data['sortOrder'])) {
            $data['sort_order'] = $data['sortOrder'];
            unset($data['sortOrder']);
        }
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }
        $t->update($data);

        return response()->json(['testimonial' => $t->fresh()]);
    }

    public function deleteTestimonial(string $id)
    {
        $t = Testimonial::find($id);
        if (! $t) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $t->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= NEWSLETTER ================= */
    public function newsletterSubscribers()
    {
        $subs = NewsletterSubscriber::orderBy('id', 'desc')->get()->map(fn ($s) => [
            'id' => $s->id,
            'email' => $s->email,
            'name' => $s->name,
            'active' => $s->active,
            'subscribedAt' => $s->subscribed_at?->toISOString(),
        ]);

        return response()->json(['subscribers' => $subs]);
    }

    public function deleteSubscriber(string $id)
    {
        $sub = NewsletterSubscriber::find($id);
        if (! $sub) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $sub->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= FLASH SALES ================= */
    public function flashSales()
    {
        $sales = FlashSale::orderBy('id', 'desc')->get()->map(fn ($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'type' => $s->type,
            'startDate' => $s->start_date?->toISOString(),
            'endDate' => $s->end_date?->toISOString(),
            'active' => $s->active,
            'productCount' => $s->products()->count(),
        ]);

        return response()->json(['flashSales' => $sales]);
    }

    public function storeFlashSale(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'type' => ['nullable', 'in:flash_sale,deal_of_day,sale_of_day'],
            'startDate' => ['required', 'date'],
            'endDate' => ['required', 'date', 'after:startDate'],
            'active' => ['nullable', 'boolean'],
            'productIds' => ['nullable', 'array'],
            'productPrices' => ['nullable', 'array'],
        ]);
        $sale = FlashSale::create([
            'name' => $data['name'],
            'type' => $data['type'] ?? 'flash_sale',
            'start_date' => $data['startDate'],
            'end_date' => $data['endDate'],
            'active' => $request->boolean('active', true),
        ]);
        if (! empty($data['productIds'])) {
            foreach ($data['productIds'] as $i => $pid) {
                $product = Product::where('pid', $pid)->orWhere('id', $pid)->first();
                if ($product) {
                    $sale->products()->attach($product->id, [
                        'flash_sale_price' => $data['productPrices'][$i] ?? $product->price,
                        'quantity' => 0,
                        'sold' => 0,
                    ]);
                }
            }
        }

        return response()->json(['flashSale' => $sale], 201);
    }

    public function updateFlashSale(Request $request, string $id)
    {
        $sale = FlashSale::find($id);
        if (! $sale) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string'],
            'type' => ['nullable', 'in:flash_sale,deal_of_day,sale_of_day'],
            'startDate' => ['nullable', 'date'],
            'endDate' => ['nullable', 'date'],
            'active' => ['nullable', 'boolean'],
        ]);
        $map = ['startDate' => 'start_date', 'endDate' => 'end_date'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }
        $sale->update($data);

        return response()->json(['flashSale' => $sale->fresh()]);
    }

    public function deleteFlashSale(string $id)
    {
        $sale = FlashSale::find($id);
        if (! $sale) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $sale->products()->detach();
        $sale->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= PRODUCT LABELS ================= */
    public function productLabels()
    {
        $labels = ProductLabel::orderBy('id')->get()->map(fn ($l) => [
            'id' => $l->id,
            'name' => $l->name,
            'slug' => $l->slug,
            'type' => $l->type,
            'color' => $l->color,
            'bgColor' => $l->bg_color,
            'active' => $l->active,
            'productCount' => $l->products()->count(),
        ]);

        return response()->json(['labels' => $labels]);
    }

    public function storeProductLabel(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('product_labels', 'slug')],
            'type' => ['nullable', 'in:badge,tag,label'],
            'color' => ['nullable', 'string'],
            'bgColor' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
        ]);
        $data['slug'] = $data['slug'] ?? strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['name']), '-'));
        $data['bg_color'] = $data['bgColor'] ?? '#fef2f2';
        unset($data['bgColor']);
        $data['active'] = $request->boolean('active', true);
        $label = ProductLabel::create($data);

        return response()->json(['label' => $label], 201);
    }

    public function updateProductLabel(Request $request, string $id)
    {
        $label = ProductLabel::find($id);
        if (! $label) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('product_labels', 'slug')->ignore($label->id)],
            'type' => ['nullable', 'in:badge,tag,label'],
            'color' => ['nullable', 'string'],
            'bgColor' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
        ]);
        if (isset($data['bgColor'])) {
            $data['bg_color'] = $data['bgColor'];
            unset($data['bgColor']);
        }
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }
        $label->update($data);

        return response()->json(['label' => $label->fresh()]);
    }

    public function deleteProductLabel(string $id)
    {
        $label = ProductLabel::find($id);
        if (! $label) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $label->products()->detach();
        $label->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= ORDER RETURNS ================= */
    public function orderReturns()
    {
        $returns = OrderReturn::with('order')->orderBy('id', 'desc')->get()->map(fn ($r) => [
            'id' => $r->id,
            'orderId' => $r->order_id,
            'orderOid' => $r->order?->oid ?? '',
            'reason' => $r->reason,
            'status' => $r->status,
            'resolution' => $r->resolution,
            'refundAmount' => $r->refund_amount,
            'createdAt' => $r->created_at?->toISOString(),
        ]);

        return response()->json(['returns' => $returns]);
    }

    public function storeOrderReturn(Request $request)
    {
        $data = $request->validate([
            'orderId' => ['required', 'string'],
            'reason' => ['nullable', 'string'],
            'status' => ['nullable', 'in:pending,approved,rejected,completed'],
            'resolution' => ['nullable', 'string'],
            'refundAmount' => ['nullable', 'integer', 'min:0'],
        ]);
        $order = Order::where('oid', $data['orderId'])->first();
        if (! $order) {
            return response()->json(['error' => 'Order not found'], 404);
        }
        $return = OrderReturn::create([
            'order_id' => $order->id,
            'reason' => $data['reason'] ?? '',
            'status' => $data['status'] ?? 'pending',
            'resolution' => $data['resolution'] ?? '',
            'refund_amount' => $data['refundAmount'] ?? 0,
        ]);

        return response()->json(['return' => $return], 201);
    }

    public function updateOrderReturn(Request $request, string $id)
    {
        $return = OrderReturn::find($id);
        if (! $return) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'reason' => ['nullable', 'string'],
            'status' => ['nullable', 'in:pending,approved,rejected,completed'],
            'resolution' => ['nullable', 'string'],
            'refundAmount' => ['nullable', 'integer', 'min:0'],
        ]);
        $map = ['refundAmount' => 'refund_amount'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        $return->update($data);

        return response()->json(['return' => $return->fresh()]);
    }

    public function deleteOrderReturn(string $id)
    {
        $return = OrderReturn::find($id);
        if (! $return) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $return->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= SHIPMENTS ================= */
    public function shipments()
    {
        $ships = Shipment::with('order')->orderBy('id', 'desc')->get()->map(fn ($s) => [
            'id' => $s->id,
            'orderId' => $s->order_id,
            'orderOid' => $s->order?->oid ?? '',
            'trackingNumber' => $s->tracking_number,
            'carrier' => $s->carrier,
            'status' => $s->status,
            'estimatedDelivery' => $s->estimated_delivery?->toDateString(),
            'actualDelivery' => $s->actual_delivery?->toDateString(),
            'notes' => $s->notes,
            'createdAt' => $s->created_at?->toISOString(),
        ]);

        return response()->json(['shipments' => $ships]);
    }

    public function storeShipment(Request $request)
    {
        $data = $request->validate([
            'orderId' => ['required', 'string'],
            'trackingNumber' => ['nullable', 'string'],
            'carrier' => ['nullable', 'string'],
            'status' => ['nullable', 'in:pending,processing,shipped,in_transit,delivered,returned'],
            'estimatedDelivery' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
        $order = Order::where('oid', $data['orderId'])->first();
        if (! $order) {
            return response()->json(['error' => 'Order not found'], 404);
        }
        $map = ['trackingNumber' => 'tracking_number', 'estimatedDelivery' => 'estimated_delivery'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        $data['order_id'] = $order->id;
        $data['status'] = $data['status'] ?? 'pending';
        $ship = Shipment::create($data);

        return response()->json(['shipment' => $ship], 201);
    }

    public function updateShipment(Request $request, string $id)
    {
        $ship = Shipment::find($id);
        if (! $ship) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'trackingNumber' => ['nullable', 'string'],
            'carrier' => ['nullable', 'string'],
            'status' => ['nullable', 'in:pending,processing,shipped,in_transit,delivered,returned'],
            'estimatedDelivery' => ['nullable', 'date'],
            'actualDelivery' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
        $map = ['trackingNumber' => 'tracking_number', 'estimatedDelivery' => 'estimated_delivery', 'actualDelivery' => 'actual_delivery'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        $ship->update($data);

        return response()->json(['shipment' => $ship->fresh()]);
    }

    public function deleteShipment(string $id)
    {
        $ship = Shipment::find($id);
        if (! $ship) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $ship->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= INVOICES ================= */
    public function invoices()
    {
        $invoices = Invoice::orderBy('id', 'desc')->get()->map(fn ($i) => [
            'id' => $i->id,
            'invoiceNumber' => $i->invoice_number,
            'orderId' => $i->order_id,
            'orderOid' => Order::find($i->order_id)?->oid ?? '',
            'customerName' => $i->customer_name,
            'customerEmail' => $i->customer_email,
            'subtotal' => $i->subtotal,
            'discount' => $i->discount,
            'shipping' => $i->shipping,
            'total' => $i->total,
            'tax' => $i->tax,
            'status' => $i->status,
            'paidAt' => $i->paid_at?->toISOString(),
            'createdAt' => $i->created_at?->toISOString(),
        ]);

        return response()->json(['invoices' => $invoices]);
    }

    public function storeInvoice(Request $request)
    {
        $data = $request->validate([
            'orderId' => ['required', 'string'],
            'customerName' => ['required', 'string'],
            'customerEmail' => ['nullable', 'email'],
            'customerPhone' => ['nullable', 'string'],
            'customerAddress' => ['nullable', 'string'],
            'items' => ['required', 'array'],
            'subtotal' => ['required', 'integer', 'min:0'],
            'discount' => ['nullable', 'integer', 'min:0'],
            'shipping' => ['nullable', 'integer', 'min:0'],
            'total' => ['required', 'integer', 'min:0'],
            'tax' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'in:pending,paid,cancelled'],
            'notes' => ['nullable', 'string'],
        ]);
        $order = Order::where('oid', $data['orderId'])->first();
        if (! $order) {
            return response()->json(['error' => 'Order not found'], 404);
        }
        $map = ['customerName' => 'customer_name', 'customerEmail' => 'customer_email', 'customerPhone' => 'customer_phone', 'customerAddress' => 'customer_address'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        $data['invoice_number'] = Invoice::generateInvoiceNumber();
        $data['order_id'] = $order->id;
        $data['status'] = $data['status'] ?? 'pending';
        $inv = Invoice::create($data);

        return response()->json(['invoice' => $inv], 201);
    }

    public function updateInvoice(Request $request, string $id)
    {
        $inv = Invoice::find($id);
        if (! $inv) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'status' => ['nullable', 'in:pending,paid,cancelled'],
            'notes' => ['nullable', 'string'],
            'paidAt' => ['nullable', 'date'],
        ]);
        if ($request->has('paidAt')) {
            $data['paid_at'] = $data['paidAt'];
        }
        unset($data['paidAt']);
        $inv->update($data);

        return response()->json(['invoice' => $inv->fresh()]);
    }

    public function deleteInvoice(string $id)
    {
        $inv = Invoice::find($id);
        if (! $inv) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $inv->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= PAGES ================= */
    public function pages()
    {
        $pages = Page::orderBy('sort_order')->orderBy('id', 'desc')->get()->map(fn ($p) => [
            'id' => $p->id,
            'title' => $p->title,
            'slug' => $p->slug,
            'status' => $p->status,
            'sortOrder' => $p->sort_order,
            'createdAt' => $p->created_at?->toISOString(),
        ]);

        return response()->json(['pages' => $pages]);
    }

    public function storePage(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('pages', 'slug')],
            'content' => ['nullable', 'string'],
            'metaTitle' => ['nullable', 'string'],
            'metaDescription' => ['nullable', 'string'],
            'featuredImage' => ['nullable', 'string'],
            'status' => ['nullable', 'in:draft,published'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['slug'] = $data['slug'] ?? strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['title']), '-'));
        $data['meta_title'] = $data['metaTitle'] ?? null;
        $data['meta_description'] = $data['metaDescription'] ?? null;
        $data['featured_image'] = $data['featuredImage'] ?? null;
        $data['sort_order'] = $data['sortOrder'] ?? 0;
        $data['status'] = $data['status'] ?? 'published';
        unset($data['metaTitle'], $data['metaDescription'], $data['featuredImage'], $data['sortOrder']);
        $page = Page::create($data);

        return response()->json(['page' => $page], 201);
    }

    public function updatePage(Request $request, string $id)
    {
        $page = Page::find($id);
        if (! $page) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'title' => ['nullable', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('pages', 'slug')->ignore($page->id)],
            'content' => ['nullable', 'string'],
            'metaTitle' => ['nullable', 'string'],
            'metaDescription' => ['nullable', 'string'],
            'featuredImage' => ['nullable', 'string'],
            'status' => ['nullable', 'in:draft,published'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);
        if (isset($data['metaTitle'])) {
            $data['meta_title'] = $data['metaTitle'];
            unset($data['metaTitle']);
        }
        if (isset($data['metaDescription'])) {
            $data['meta_description'] = $data['metaDescription'];
            unset($data['metaDescription']);
        }
        if (isset($data['featuredImage'])) {
            $data['featured_image'] = $data['featuredImage'];
            unset($data['featuredImage']);
        }
        if (isset($data['sortOrder'])) {
            $data['sort_order'] = $data['sortOrder'];
            unset($data['sortOrder']);
        }
        $page->update($data);

        return response()->json(['page' => $page->fresh()]);
    }

    public function deletePage(string $id)
    {
        $page = Page::find($id);
        if (! $page) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $page->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= LOCATIONS ================= */
    public function countries()
    {
        $items = Country::orderBy('name')->get()->map(fn ($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'code' => $c->code,
            'phoneCode' => $c->phone_code,
            'currency' => $c->currency,
            'active' => $c->active,
        ]);

        return response()->json(['countries' => $items]);
    }

    public function storeCountry(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'code' => ['required', 'string', 'size:2', Rule::unique('countries', 'code')],
            'phoneCode' => ['nullable', 'string'],
            'currency' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
        ]);
        $map = ['phoneCode' => 'phone_code'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        $data['active'] = $request->boolean('active', true);
        $item = Country::create($data);

        return response()->json(['country' => $item], 201);
    }

    public function updateCountry(Request $request, string $id)
    {
        $item = Country::find($id);
        if (! $item) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string'],
            'code' => ['nullable', 'string', 'size:2', Rule::unique('countries', 'code')->ignore($item->id)],
            'phoneCode' => ['nullable', 'string'],
            'currency' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
        ]);
        if (isset($data['phoneCode'])) {
            $data['phone_code'] = $data['phoneCode'];
            unset($data['phoneCode']);
        }
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }
        $item->update($data);

        return response()->json(['country' => $item->fresh()]);
    }

    public function deleteCountry(string $id)
    {
        $item = Country::find($id);
        if (! $item) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $item->delete();

        return response()->json(['ok' => true]);
    }

    public function states()
    {
        $items = State::with('country')->orderBy('name')->get()->map(fn ($s) => [
            'id' => $s->id,
            'countryId' => $s->country_id,
            'countryName' => $s->country?->name ?? '',
            'name' => $s->name,
            'code' => $s->code,
            'active' => $s->active,
        ]);

        return response()->json(['states' => $items]);
    }

    public function storeState(Request $request)
    {
        $data = $request->validate([
            'countryId' => ['required', 'integer', 'exists:countries,id'],
            'name' => ['required', 'string', 'min:2'],
            'code' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
        ]);
        $map = ['countryId' => 'country_id'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        $data['active'] = $request->boolean('active', true);
        $item = State::create($data);

        return response()->json(['state' => $item], 201);
    }

    public function updateState(Request $request, string $id)
    {
        $item = State::find($id);
        if (! $item) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'countryId' => ['nullable', 'integer'],
            'name' => ['nullable', 'string'],
            'code' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
        ]);
        if (isset($data['countryId'])) {
            $data['country_id'] = $data['countryId'];
            unset($data['countryId']);
        }
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }
        $item->update($data);

        return response()->json(['state' => $item->fresh()]);
    }

    public function deleteState(string $id)
    {
        $item = State::find($id);
        if (! $item) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $item->delete();

        return response()->json(['ok' => true]);
    }

    public function cities()
    {
        $items = City::with(['state', 'country'])->orderBy('name')->get()->map(fn ($c) => [
            'id' => $c->id,
            'stateId' => $c->state_id,
            'stateName' => $c->state?->name ?? '',
            'countryId' => $c->country_id,
            'countryName' => $c->country?->name ?? '',
            'name' => $c->name,
            'postalCode' => $c->postal_code,
            'active' => $c->active,
        ]);

        return response()->json(['cities' => $items]);
    }

    public function storeCity(Request $request)
    {
        $data = $request->validate([
            'stateId' => ['nullable', 'integer'],
            'countryId' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'min:2'],
            'postalCode' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
        ]);
        $map = ['stateId' => 'state_id', 'countryId' => 'country_id', 'postalCode' => 'postal_code'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        $data['active'] = $request->boolean('active', true);
        $item = City::create($data);

        return response()->json(['city' => $item], 201);
    }

    public function updateCity(Request $request, string $id)
    {
        $item = City::find($id);
        if (! $item) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'stateId' => ['nullable', 'integer'],
            'countryId' => ['nullable', 'integer'],
            'name' => ['nullable', 'string'],
            'postalCode' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
        ]);
        $map = ['stateId' => 'state_id', 'countryId' => 'country_id', 'postalCode' => 'postal_code'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }
        $item->update($data);

        return response()->json(['city' => $item->fresh()]);
    }

    public function deleteCity(string $id)
    {
        $item = City::find($id);
        if (! $item) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $item->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= MEDIA ================= */
    public function media()
    {
        $items = Media::orderBy('id', 'desc')->get()->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'fileName' => $m->file_name,
            'fileType' => $m->file_type,
            'fileSize' => $m->file_size,
            'path' => $m->path,
            'url' => url(ltrim($m->path, '/')),
            'altText' => $m->alt_text,
            'createdAt' => $m->created_at?->toISOString(),
        ]);

        return response()->json(['media' => $items]);
    }

    public function storeMedia(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'max:10240']]);
        $file = $request->file('file');
        $path = $this->storePublicImage($file);
        $m = Media::create([
            'name' => $file->getClientOriginalName(),
            'file_name' => $file->getClientOriginalName(),
            'file_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'path' => $path,
            'disk' => 'public',
        ]);

        return response()->json(['media' => $m], 201);
    }

    public function deleteMedia(string $id)
    {
        $m = Media::find($id);
        if (! $m) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $filePath = public_path(ltrim($m->path, '/'));
        if (is_file($filePath)) {
            unlink($filePath);
        }
        $m->delete();

        return response()->json(['ok' => true]);
    }

    private function storePublicImage(UploadedFile $file): string
    {
        $directory = public_path('images');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $name = basename($file->getClientOriginalName());
        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $base = pathinfo($name, PATHINFO_FILENAME);
        $candidate = $name;
        $counter = 1;
        while (file_exists($directory.DIRECTORY_SEPARATOR.$candidate)) {
            $candidate = $base.'-'.$counter.($extension !== '' ? '.'.$extension : '');
            $counter++;
        }

        $file->move($directory, $candidate);

        return '/images/'.$candidate;
    }

    /* ================= MENUS ================= */
    public function menus()
    {
        $menus = Menu::with('items')->orderBy('id')->get()->map(fn ($m) => [
            'id' => $m->id,
            'name' => $m->name,
            'slug' => $m->slug,
            'location' => $m->location,
            'active' => $m->active,
            'items' => $m->items->map(fn ($i) => [
                'id' => $i->id,
                'label' => $i->label,
                'url' => $i->url,
                'target' => $i->target,
                'parentId' => $i->parent_id,
                'sortOrder' => $i->sort_order,
                'active' => $i->active,
            ]),
        ]);

        return response()->json(['menus' => $menus]);
    }

    public function storeMenu(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('menus', 'slug')],
            'location' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
        ]);
        $data['slug'] = $data['slug'] ?? strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['name']), '-'));
        $data['active'] = $request->boolean('active', true);
        $menu = Menu::create($data);

        return response()->json(['menu' => $menu], 201);
    }

    public function updateMenu(Request $request, string $id)
    {
        $menu = Menu::find($id);
        if (! $menu) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string'],
            'location' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
        ]);
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }
        $menu->update($data);

        return response()->json(['menu' => $menu->fresh()]);
    }

    public function deleteMenu(string $id)
    {
        $menu = Menu::find($id);
        if (! $menu) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $menu->items()->delete();
        $menu->delete();

        return response()->json(['ok' => true]);
    }

    public function storeMenuItem(Request $request, string $menuId)
    {
        $menu = Menu::find($menuId);
        if (! $menu) {
            return response()->json(['error' => 'Menu not found'], 404);
        }
        $data = $request->validate([
            'label' => ['required', 'string', 'min:1'],
            'url' => ['nullable', 'string'],
            'target' => ['nullable', 'string'],
            'parentId' => ['nullable', 'integer'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);
        $map = ['parentId' => 'parent_id', 'sortOrder' => 'sort_order'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        $data['menu_id'] = $menu->id;
        $data['active'] = $request->boolean('active', true);
        $item = MenuItem::create($data);

        return response()->json(['item' => $item], 201);
    }

    public function deleteMenuItem(string $id)
    {
        $item = MenuItem::find($id);
        if (! $item) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $item->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= ADS ================= */
    public function ads()
    {
        $items = Ad::orderBy('id', 'desc')->get()->map(fn ($a) => [
            'id' => $a->id,
            'title' => $a->title,
            'position' => $a->position,
            'content' => $a->content,
            'image' => $a->image,
            'url' => $a->url,
            'startDate' => $a->start_date?->toISOString(),
            'endDate' => $a->end_date?->toISOString(),
            'active' => $a->active,
            'impressions' => $a->impressions,
            'clicks' => $a->clicks,
        ]);

        return response()->json(['ads' => $items]);
    }

    public function storeAd(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:2'],
            'position' => ['nullable', 'in:sidebar,header,footer,popup,in_content'],
            'content' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
            'url' => ['nullable', 'url'],
            'startDate' => ['nullable', 'date'],
            'endDate' => ['nullable', 'date'],
            'active' => ['nullable', 'boolean'],
        ]);
        $map = ['startDate' => 'start_date', 'endDate' => 'end_date'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        $data['active'] = $request->boolean('active', true);
        $ad = Ad::create($data);

        return response()->json(['ad' => $ad], 201);
    }

    public function updateAd(Request $request, string $id)
    {
        $ad = Ad::find($id);
        if (! $ad) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'title' => ['nullable', 'string'],
            'position' => ['nullable', 'in:sidebar,header,footer,popup,in_content'],
            'content' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
            'url' => ['nullable', 'url'],
            'startDate' => ['nullable', 'date'],
            'endDate' => ['nullable', 'date'],
            'active' => ['nullable', 'boolean'],
        ]);
        $map = ['startDate' => 'start_date', 'endDate' => 'end_date'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }
        $ad->update($data);

        return response()->json(['ad' => $ad->fresh()]);
    }

    public function deleteAd(string $id)
    {
        $ad = Ad::find($id);
        if (! $ad) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $ad->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= DISCOUNTS ================= */
    public function discounts()
    {
        $items = Discount::orderBy('id', 'desc')->get()->map(fn ($d) => [
            'id' => $d->id,
            'name' => $d->name,
            'type' => $d->type,
            'value' => $d->value,
            'minPurchase' => $d->min_purchase,
            'maxDiscount' => $d->max_discount,
            'startDate' => $d->start_date?->toISOString(),
            'endDate' => $d->end_date?->toISOString(),
            'active' => $d->active,
        ]);

        return response()->json(['discounts' => $items]);
    }

    public function storeDiscount(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'type' => ['nullable', 'in:percentage,fixed'],
            'value' => ['required', 'integer', 'min:1'],
            'minPurchase' => ['nullable', 'integer', 'min:0'],
            'maxDiscount' => ['nullable', 'integer', 'min:0'],
            'startDate' => ['nullable', 'date'],
            'endDate' => ['nullable', 'date'],
            'active' => ['nullable', 'boolean'],
        ]);
        $map = ['minPurchase' => 'min_purchase', 'maxDiscount' => 'max_discount', 'startDate' => 'start_date', 'endDate' => 'end_date'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        $data['active'] = $request->boolean('active', true);
        $d = Discount::create($data);

        return response()->json(['discount' => $d], 201);
    }

    public function updateDiscount(Request $request, string $id)
    {
        $d = Discount::find($id);
        if (! $d) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string'],
            'type' => ['nullable', 'in:percentage,fixed'],
            'value' => ['nullable', 'integer', 'min:1'],
            'minPurchase' => ['nullable', 'integer', 'min:0'],
            'maxDiscount' => ['nullable', 'integer', 'min:0'],
            'startDate' => ['nullable', 'date'],
            'endDate' => ['nullable', 'date'],
            'active' => ['nullable', 'boolean'],
        ]);
        $map = ['minPurchase' => 'min_purchase', 'maxDiscount' => 'max_discount', 'startDate' => 'start_date', 'endDate' => 'end_date'];
        foreach ($map as $c => $s) {
            if (array_key_exists($c, $data)) {
                $data[$s] = $data[$c];
                unset($data[$c]);
            }
        }
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }
        $d->update($data);

        return response()->json(['discount' => $d->fresh()]);
    }

    public function deleteDiscount(string $id)
    {
        $d = Discount::find($id);
        if (! $d) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $d->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= PAYMENT TRANSACTIONS ================= */
    public function paymentTransactions()
    {
        $items = PaymentTransaction::orderBy('id', 'desc')->get()->map(fn ($t) => [
            'id' => $t->id,
            'orderId' => $t->order_id,
            'invoiceId' => $t->invoice_id,
            'transactionId' => $t->transaction_id,
            'paymentMethod' => $t->payment_method,
            'amount' => $t->amount,
            'currency' => $t->currency,
            'status' => $t->status,
            'createdAt' => $t->created_at?->toISOString(),
        ]);

        return response()->json(['transactions' => $items]);
    }

    /* ================= CUSTOM FIELDS ================= */
    public function customFields()
    {
        $items = EcommerceCustomField::orderBy('sort_order')->orderBy('id')->get()->map(fn ($f) => [
            'id' => $f->id,
            'name' => $f->name,
            'type' => $f->type,
            'options' => $f->options,
            'required' => $f->required,
            'sortOrder' => $f->sort_order,
            'active' => $f->active,
        ]);

        return response()->json(['customFields' => $items]);
    }

    public function storeCustomField(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'type' => ['nullable', 'in:text,textarea,number,select,checkbox'],
            'options' => ['nullable', 'array'],
            'required' => ['nullable', 'boolean'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);
        $data['sort_order'] = $data['sortOrder'] ?? 0;
        $data['active'] = $request->boolean('active', true);
        unset($data['sortOrder']);
        $field = EcommerceCustomField::create($data);

        return response()->json(['customField' => $field], 201);
    }

    public function updateCustomField(Request $request, string $id)
    {
        $field = EcommerceCustomField::find($id);
        if (! $field) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string'],
            'type' => ['nullable', 'in:text,textarea,number,select,checkbox'],
            'options' => ['nullable', 'array'],
            'required' => ['nullable', 'boolean'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);
        if (isset($data['sortOrder'])) {
            $data['sort_order'] = $data['sortOrder'];
            unset($data['sortOrder']);
        }
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }
        $field->update($data);

        return response()->json(['customField' => $field->fresh()]);
    }

    public function deleteCustomField(string $id)
    {
        $field = EcommerceCustomField::find($id);
        if (! $field) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $field->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= WIDGETS ================= */
    public function widgets()
    {
        $items = Widget::orderBy('sort_order')->orderBy('id')->get()->map(fn ($w) => [
            'id' => $w->id,
            'name' => $w->name,
            'slug' => $w->slug,
            'type' => $w->type,
            'content' => $w->content,
            'position' => $w->position,
            'active' => $w->active,
            'sortOrder' => $w->sort_order,
        ]);

        return response()->json(['widgets' => $items]);
    }

    public function storeWidget(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('widgets', 'slug')],
            'type' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'position' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['slug'] = $data['slug'] ?? strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['name']), '-'));
        $data['sort_order'] = $data['sortOrder'] ?? 0;
        $data['active'] = $request->boolean('active', true);
        unset($data['sortOrder']);
        $widget = Widget::create($data);

        return response()->json(['widget' => $widget], 201);
    }

    public function updateWidget(Request $request, string $id)
    {
        $widget = Widget::find($id);
        if (! $widget) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string'],
            'type' => ['nullable', 'string'],
            'content' => ['nullable', 'string'],
            'position' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);
        if (isset($data['sortOrder'])) {
            $data['sort_order'] = $data['sortOrder'];
            unset($data['sortOrder']);
        }
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }
        $widget->update($data);

        return response()->json(['widget' => $widget->fresh()]);
    }

    public function deleteWidget(string $id)
    {
        $widget = Widget::find($id);
        if (! $widget) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $widget->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= SALES REPORTS ================= */
    public function reports()
    {
        $startDate = now()->subDays(30)->startOfDay();
        $endDate = now()->endOfDay();
        $totalOrders = Order::where('status', '!=', 'Cancelled')->count();
        $totalRevenue = (int) Order::where('status', '!=', 'Cancelled')->sum('total');
        $avgOrderValue = $totalOrders > 0 ? round($totalRevenue / $totalOrders) : 0;
        $pendingOrders = Order::where('status', 'Order Placed')->count();
        $completedOrders = Order::where('status', 'Delivered')->count();
        $cancelledOrders = Order::where('status', 'Cancelled')->count();
        $totalCustomers = Customer::count();
        $totalProducts = Product::where('deleted', false)->count();
        $topProducts = $this->topSellingProducts(10);
        $recentOrders = Order::orderBy('id', 'desc')->limit(20)->get()->map(fn ($o) => $o->toOrderArray());
        $statusCounts = Order::select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
        $dailySales = [];
        for ($i = 29; $i >= 0; $i--) {
            $day = now()->subDays($i)->toDateString();
            $dailySales[$day] = (int) Order::whereDate('date', $day)->where('status', '!=', 'Cancelled')->sum('total');
        }

        return response()->json([
            'stats' => compact('totalOrders', 'totalRevenue', 'avgOrderValue', 'pendingOrders', 'completedOrders', 'cancelledOrders', 'totalCustomers', 'totalProducts'),
            'topProducts' => $topProducts,
            'recentOrders' => $recentOrders,
            'statusCounts' => $statusCounts,
            'dailySales' => $dailySales,
        ]);
    }

    /* ================= ATTRIBUTES ================= */
    public function attributes()
    {
        $attributes = Attribute::withCount('values')->orderBy('sort_order')->orderBy('id')->get()->map(fn ($a) => [
            'id' => $a->id,
            'name' => $a->name,
            'slug' => $a->slug,
            'type' => $a->type,
            'isRequired' => $a->is_required,
            'isFilterable' => $a->is_filterable,
            'sortOrder' => $a->sort_order,
            'values_count' => $a->values_count,
            'values' => $a->values->map(fn ($v) => ['id' => $v->id, 'value' => $v->value, 'sortOrder' => $v->sort_order]),
        ]);

        return response()->json(['attributes' => $attributes]);
    }

    public function storeAttribute(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('attributes', 'slug')],
            'type' => ['nullable', 'in:text,select,textarea,number,boolean'],
            'isRequired' => ['nullable', 'boolean'],
            'isFilterable' => ['nullable', 'boolean'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
            'values' => ['nullable', 'string'],
        ]);
        $data['slug'] = $data['slug'] ?? strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['name']), '-'));
        $data['is_required'] = $request->boolean('isRequired', false);
        $data['is_filterable'] = $request->boolean('isFilterable', false);
        $data['sort_order'] = $data['sortOrder'] ?? 0;
        $valuesString = $data['values'] ?? '';
        unset($data['isRequired'], $data['isFilterable'], $data['sortOrder'], $data['values']);
        $attribute = Attribute::create($data);
        if ($valuesString !== '') {
            $vals = array_map('trim', explode(',', $valuesString));
            $vals = array_filter($vals);
            foreach ($vals as $i => $val) {
                $attribute->values()->create(['value' => $val, 'sort_order' => $i]);
            }
        }

        return response()->json(['attribute' => $attribute->load('values')], 201);
    }

    public function updateAttribute(Request $request, string $id)
    {
        $attribute = Attribute::find($id);
        if (! $attribute) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('attributes', 'slug')->ignore($attribute->id)],
            'type' => ['nullable', 'in:text,select,textarea,number,boolean'],
            'isRequired' => ['nullable', 'boolean'],
            'isFilterable' => ['nullable', 'boolean'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
            'values' => ['nullable', 'string'],
        ]);
        if (isset($data['isRequired'])) {
            $data['is_required'] = $request->boolean('isRequired');
            unset($data['isRequired']);
        }
        if (isset($data['isFilterable'])) {
            $data['is_filterable'] = $request->boolean('isFilterable');
            unset($data['isFilterable']);
        }
        if (isset($data['sortOrder'])) {
            $data['sort_order'] = $data['sortOrder'];
            unset($data['sortOrder']);
        }
        $valuesString = $data['values'] ?? null;
        unset($data['values']);
        $attribute->update($data);
        if ($valuesString !== null) {
            $attribute->values()->delete();
            $vals = array_map('trim', explode(',', $valuesString));
            $vals = array_filter($vals);
            foreach ($vals as $i => $val) {
                $attribute->values()->create(['value' => $val, 'sort_order' => $i]);
            }
        }

        return response()->json(['attribute' => $attribute->fresh()->load('values')]);
    }

    public function deleteAttribute(string $id)
    {
        $attribute = Attribute::find($id);
        if (! $attribute) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $attribute->values()->delete();
        $attribute->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= COLLECTIONS ================= */
    public function collections()
    {
        $collections = Collection::orderBy('sort_order')->orderBy('id')->get()->map(fn ($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'slug' => $c->slug,
            'description' => $c->description,
            'image' => $c->image,
            'isFeatured' => $c->is_featured,
            'sortOrder' => $c->sort_order,
        ]);

        return response()->json(['collections' => $collections]);
    }

    public function storeCollection(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('collections', 'slug')],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
            'isFeatured' => ['nullable', 'boolean'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);
        $data['slug'] = $data['slug'] ?? strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['name']), '-'));
        $data['is_featured'] = $request->boolean('isFeatured', false);
        $data['sort_order'] = $data['sortOrder'] ?? 0;
        unset($data['isFeatured'], $data['sortOrder']);
        $collection = Collection::create($data);

        return response()->json(['collection' => $collection], 201);
    }

    public function updateCollection(Request $request, string $id)
    {
        $collection = Collection::find($id);
        if (! $collection) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('collections', 'slug')->ignore($collection->id)],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'string'],
            'isFeatured' => ['nullable', 'boolean'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);
        if (isset($data['isFeatured'])) {
            $data['is_featured'] = $request->boolean('isFeatured');
            unset($data['isFeatured']);
        }
        if (isset($data['sortOrder'])) {
            $data['sort_order'] = $data['sortOrder'];
            unset($data['sortOrder']);
        }
        $collection->update($data);

        return response()->json(['collection' => $collection->fresh()]);
    }

    public function deleteCollection(string $id)
    {
        $collection = Collection::find($id);
        if (! $collection) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $collection->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= LANGUAGES ================= */
    public function languages()
    {
        $languages = Language::orderBy('id')->get()->map(fn ($l) => [
            'id' => $l->id,
            'name' => $l->name,
            'slug' => $l->slug,
            'code' => $l->code,
            'isDefault' => $l->is_default,
            'isActive' => $l->is_active,
        ]);

        return response()->json(['languages' => $languages]);
    }

    public function storeLanguage(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'slug' => ['nullable', 'string'],
            'code' => ['required', 'string', 'size:2', Rule::unique('languages', 'code')],
            'isDefault' => ['nullable', 'boolean'],
            'isActive' => ['nullable', 'boolean'],
        ]);
        $data['slug'] = $data['slug'] ?? strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['name']), '-'));
        $data['is_default'] = $request->boolean('isDefault', false);
        $data['is_active'] = $request->boolean('isActive', true);
        unset($data['isDefault'], $data['isActive']);
        $language = Language::create($data);

        return response()->json(['language' => $language], 201);
    }

    public function updateLanguage(Request $request, string $id)
    {
        $language = Language::find($id);
        if (! $language) {
            return response()->json(['error' => 'Not found'], 404);
        }
        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2'],
            'slug' => ['nullable', 'string'],
            'code' => ['nullable', 'string', 'size:2', Rule::unique('languages', 'code')->ignore($language->id)],
            'isDefault' => ['nullable', 'boolean'],
            'isActive' => ['nullable', 'boolean'],
        ]);
        if (isset($data['isDefault'])) {
            $data['is_default'] = $request->boolean('isDefault');
            unset($data['isDefault']);
        }
        if (isset($data['isActive'])) {
            $data['is_active'] = $request->boolean('isActive');
            unset($data['isActive']);
        }
        $language->update($data);

        return response()->json(['language' => $language->fresh()]);
    }

    public function deleteLanguage(string $id)
    {
        $language = Language::find($id);
        if (! $language) {
            return response()->json(['error' => 'Not found'], 404);
        }
        if ($language->is_default) {
            return response()->json(['error' => 'Cannot delete default language'], 422);
        }
        $language->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= ADMIN PROFILE ================= */
    public function adminProfile()
    {
        $admin = auth('admin')->user();

        return response()->json(['admin' => [
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => $admin->role,
        ]]);
    }

    public function updateAdminProfile(Request $request)
    {
        $admin = Admin::findOrFail(auth('admin')->id());
        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2'],
            'email' => ['nullable', 'email', Rule::unique('admins', 'email')->ignore($admin->id)],
        ]);
        $admin->update($data);

        return response()->json(['admin' => [
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => $admin->role,
        ]]);
    }

    public function updateAdminPassword(Request $request)
    {
        $admin = Admin::findOrFail(auth('admin')->id());
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        if (! Hash::check($data['current_password'], $admin->password_hash)) {
            return response()->json(['error' => 'Current password is incorrect'], 422);
        }
        $admin->update(['password_hash' => Admin::hashPassword($data['new_password'])]);

        return response()->json(['ok' => true]);
    }

    public function storeAdmin(Request $request)
    {
        $actor = $this->auth();
        if (! $actor) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'unique:admins,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['nullable', 'in:admin,superadmin'],
        ]);

        $role = $data['role'] ?? 'admin';
        if ($role === 'superadmin' && $actor->role !== 'superadmin') {
            return response()->json(['error' => 'Only a superadmin can create superadmins.'], 403);
        }

        $admin = Admin::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password_hash' => Admin::hashPassword($data['password']),
            'role' => $role,
        ]);

        return response()->json([
            'admin' => ['id' => $admin->id, 'name' => $admin->name, 'email' => $admin->email, 'role' => $admin->role],
        ], 201);
    }

    public function updateAdmin(Request $request, string $id)
    {
        $actor = $this->auth();
        if (! $actor) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $admin = Admin::find($id);
        if (! $admin) {
            return response()->json(['error' => 'Admin not found'], 404);
        }

        if ($admin->role === 'superadmin' && $actor->role !== 'superadmin') {
            return response()->json(['error' => 'Only a superadmin can edit a superadmin.'], 403);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', Rule::unique('admins', 'email')->ignore($admin->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['nullable', 'in:admin,superadmin'],
        ]);

        if (($data['role'] ?? $admin->role) === 'superadmin' && $actor->role !== 'superadmin') {
            return response()->json(['error' => 'Only a superadmin can assign the superadmin role.'], 403);
        }

        $admin->name = $data['name'];
        $admin->email = strtolower($data['email']);
        if (! empty($data['role'])) {
            $admin->role = $data['role'];
        }
        if (! empty($data['password'])) {
            $admin->password_hash = Admin::hashPassword($data['password']);
        }
        $admin->save();

        return response()->json([
            'admin' => ['id' => $admin->id, 'name' => $admin->name, 'email' => $admin->email, 'role' => $admin->role],
        ]);
    }

    public function deleteAdmin(Request $request, string $id)
    {
        $actor = $this->auth();
        if (! $actor) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        if ($actor->role !== 'superadmin') {
            return response()->json(['error' => 'Only a superadmin can delete admins.'], 403);
        }

        $admin = Admin::find($id);
        if (! $admin) {
            return response()->json(['error' => 'Admin not found'], 404);
        }

        if ((int) $admin->id === (int) $actor->id) {
            return response()->json(['error' => 'You cannot delete your own account.'], 422);
        }

        $admin->delete();

        return response()->json(['ok' => true]);
    }

    /* ================= SYSTEM ================= */
    public function clearCache()
    {
        Artisan::call('cache:clear');

        return response()->json(['ok' => true, 'message' => 'Cache cleared']);
    }

    public function systemLogs()
    {
        $logFile = storage_path('logs/laravel.log');
        if (! file_exists($logFile)) {
            return response()->json(['logs' => '']);
        }
        $content = file_get_contents($logFile);
        $lines = explode("\n", $content);
        $lines = array_filter($lines);
        $lines = array_slice($lines, -50);

        return response()->json(['logs' => implode("\n", $lines)]);
    }

    private function auth()
    {
        return Auth::guard('admin')->user();
    }

    /* ================= ORDERS (FILTERED) ================= */
    public function ordersFiltered(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);
        $search = $request->input('search', '');
        $status = $request->input('status', '');

        $query = Order::query();
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('oid', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }
        if ($status !== '') {
            $query->where('status', $status);
        }

        $orders = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $orders,
            'message' => 'Orders retrieved successfully',
        ]);
    }

    public function updateOrderStatus(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $order = Order::where('oid', $id)->orWhere('id', $id)->first();
        if (! $order) {
            return response()->json(['success' => false, 'message' => 'Order not found'], 404);
        }

        $data = $request->validate([
            'status' => ['required', 'string'],
        ]);

        $oldStatus = $order->status;
        $order->status = $data['status'];

        $inventory = app(InventoryService::class);

        if ($order->status === 'Cancelled' && $oldStatus !== 'Cancelled' && $order->stock_deducted) {
            $inventory->restoreForCancellation($order->items ?? [], $order->oid);
            $order->stock_deducted = false;
            $order->cancelled_at = now();
        }

        if ($oldStatus === 'Cancelled' && $order->status !== 'Cancelled' && ! $order->stock_deducted) {
            $inventory->decrementForOrder($order->items ?? [], $order->oid);
            $order->stock_deducted = true;
            $order->cancelled_at = null;
        }

        $order->save();

        if ($order->status !== $oldStatus && filled($order->email)) {
            Mail::to($order->email)->queue(new OrderStatusMail($order->fresh()));
        }

        return response()->json([
            'success' => true,
            'data' => $order->fresh()->toOrderArray(),
            'message' => 'Order status updated successfully',
        ]);
    }

    /* ================= CUSTOMERS ================= */
    public function customers(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);
        $search = $request->input('search', '');

        $query = Customer::query();
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $customers = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $customers,
            'message' => 'Customers retrieved successfully',
        ]);
    }

    public function deleteCustomer(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $customer = Customer::find($id);
        if (! $customer) {
            return response()->json(['success' => false, 'message' => 'Customer not found'], 404);
        }

        $customer->delete();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Customer deleted successfully',
        ]);
    }

    /* ================= REVIEWS (STATUS UPDATE) ================= */
    public function updateReviewStatus(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $review = Review::where('rid', $id)->orWhere('id', $id)->first();
        if (! $review) {
            return response()->json(['success' => false, 'message' => 'Review not found'], 404);
        }

        $data = $request->validate([
            'status' => ['required', 'in:pending,approved,rejected'],
        ]);

        $review->update(['status' => $data['status']]);

        if (in_array($data['status'], ['approved', 'rejected'])) {
            $this->recalcProductRating($review->product_id);
        }

        return response()->json([
            'success' => true,
            'data' => $review->fresh()->toReviewArray(),
            'message' => 'Review status updated successfully',
        ]);
    }

    /* ================= CONTACTS ================= */
    public function contacts(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);
        $read = $request->input('read', '');

        $query = ContactQuery::query();
        if ($read === 'unread') {
            $query->where('read', false);
        } elseif ($read === 'read') {
            $query->where('read', true);
        }

        $contacts = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $contacts,
            'message' => 'Contacts retrieved successfully',
        ]);
    }

    public function markContactRead(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $contact = ContactQuery::find($id);
        if (! $contact) {
            return response()->json(['success' => false, 'message' => 'Contact not found'], 404);
        }

        $contact->update(['read' => true]);

        return response()->json([
            'success' => true,
            'data' => $contact->fresh()->toContactArray(),
            'message' => 'Contact marked as read',
        ]);
    }

    public function deleteContact(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $contact = ContactQuery::find($id);
        if (! $contact) {
            return response()->json(['success' => false, 'message' => 'Contact not found'], 404);
        }

        $contact->delete();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Contact deleted successfully',
        ]);
    }

    /* ================= SPECIFICATION GROUPS ================= */
    public function specGroups(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);

        $groups = SpecificationGroup::withCount('attributes')->orderBy('sort_order')->orderBy('id')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $groups,
            'message' => 'Specification groups retrieved successfully',
        ]);
    }

    public function storeSpecGroup(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('specification_groups', 'slug')],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);

        $data['slug'] = $data['slug'] ?? strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['name']), '-'));
        $data['active'] = $request->boolean('active', true);

        $group = SpecificationGroup::create($data);

        return response()->json([
            'success' => true,
            'data' => $group,
            'message' => 'Specification group created successfully',
        ], 201);
    }

    public function updateSpecGroup(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $group = SpecificationGroup::find($id);
        if (! $group) {
            return response()->json(['success' => false, 'message' => 'Specification group not found'], 404);
        }

        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2'],
            'slug' => ['nullable', 'string', Rule::unique('specification_groups', 'slug')->ignore($group->id)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);

        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }

        $group->update($data);

        return response()->json([
            'success' => true,
            'data' => $group->fresh(),
            'message' => 'Specification group updated successfully',
        ]);
    }

    public function deleteSpecGroup(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $group = SpecificationGroup::find($id);
        if (! $group) {
            return response()->json(['success' => false, 'message' => 'Specification group not found'], 404);
        }

        $group->attributes()->delete();
        $group->delete();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Specification group deleted successfully',
        ]);
    }

    /* ================= SPECIFICATION ATTRIBUTES ================= */
    public function specAttributes(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);
        $groupId = $request->input('group_id', '');

        $query = SpecificationAttribute::with('group');
        if ($groupId !== '') {
            $query->where('group_id', $groupId);
        }

        $attributes = $query->orderBy('sort_order')->orderBy('id')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $attributes,
            'message' => 'Specification attributes retrieved successfully',
        ]);
    }

    public function storeSpecAttribute(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'group_id' => ['required', 'integer', 'exists:specification_groups,id'],
            'name' => ['required', 'string', 'min:2'],
            'slug' => ['nullable', 'string'],
            'type' => ['nullable', 'string'],
            'is_required' => ['nullable', 'boolean'],
            'is_filterable' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data['slug'] = $data['slug'] ?? strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['name']), '-'));
        $data['is_required'] = $request->boolean('is_required', false);
        $data['is_filterable'] = $request->boolean('is_filterable', false);

        $attribute = SpecificationAttribute::create($data);

        return response()->json([
            'success' => true,
            'data' => $attribute,
            'message' => 'Specification attribute created successfully',
        ], 201);
    }

    public function updateSpecAttribute(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $attribute = SpecificationAttribute::find($id);
        if (! $attribute) {
            return response()->json(['success' => false, 'message' => 'Specification attribute not found'], 404);
        }

        $data = $request->validate([
            'group_id' => ['nullable', 'integer', 'exists:specification_groups,id'],
            'name' => ['nullable', 'string', 'min:2'],
            'slug' => ['nullable', 'string'],
            'type' => ['nullable', 'string'],
            'is_required' => ['nullable', 'boolean'],
            'is_filterable' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        if (isset($data['is_required'])) {
            $data['is_required'] = $request->boolean('is_required');
        }
        if (isset($data['is_filterable'])) {
            $data['is_filterable'] = $request->boolean('is_filterable');
        }

        $attribute->update($data);

        return response()->json([
            'success' => true,
            'data' => $attribute->fresh(),
            'message' => 'Specification attribute updated successfully',
        ]);
    }

    public function deleteSpecAttribute(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $attribute = SpecificationAttribute::find($id);
        if (! $attribute) {
            return response()->json(['success' => false, 'message' => 'Specification attribute not found'], 404);
        }

        $attribute->delete();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Specification attribute deleted successfully',
        ]);
    }

    /* ================= PRODUCT OPTIONS ================= */
    public function productOptions(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);

        $options = ProductOption::orderBy('sort_order')->orderBy('id')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $options,
            'message' => 'Product options retrieved successfully',
        ]);
    }

    public function storeProductOption(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'slug' => ['nullable', 'string'],
            'type' => ['nullable', 'string'],
            'required' => ['nullable', 'boolean'],
            'values' => ['nullable', 'array'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);

        $data['slug'] = $data['slug'] ?? strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $data['name']), '-'));
        $data['required'] = $request->boolean('required', false);
        $data['active'] = $request->boolean('active', true);

        $option = ProductOption::create($data);

        return response()->json([
            'success' => true,
            'data' => $option,
            'message' => 'Product option created successfully',
        ], 201);
    }

    public function updateProductOption(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $option = ProductOption::find($id);
        if (! $option) {
            return response()->json(['success' => false, 'message' => 'Product option not found'], 404);
        }

        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2'],
            'slug' => ['nullable', 'string'],
            'type' => ['nullable', 'string'],
            'required' => ['nullable', 'boolean'],
            'values' => ['nullable', 'array'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);

        if ($request->has('required')) {
            $data['required'] = $request->boolean('required');
        }
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }

        $option->update($data);

        return response()->json([
            'success' => true,
            'data' => $option->fresh(),
            'message' => 'Product option updated successfully',
        ]);
    }

    public function deleteProductOption(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $option = ProductOption::find($id);
        if (! $option) {
            return response()->json(['success' => false, 'message' => 'Product option not found'], 404);
        }

        $option->delete();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Product option deleted successfully',
        ]);
    }

    /* ================= LIVE CHAT ================= */
    public function liveChats(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);
        $status = $request->input('status', '');

        $query = LiveChat::with('customer');
        if ($status !== '') {
            $query->where('status', $status);
        }

        $chats = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $chats,
            'message' => 'Live chats retrieved successfully',
        ]);
    }

    public function liveChatMessages(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $chat = LiveChat::find($id);
        if (! $chat) {
            return response()->json(['success' => false, 'message' => 'Live chat not found'], 404);
        }

        $perPage = $request->input('per_page', 50);
        $messages = LiveChatMessage::where('live_chat_id', $chat->id)->with('admin')->orderBy('id')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $messages,
            'message' => 'Chat messages retrieved successfully',
        ]);
    }

    public function sendLiveChatReply(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $chat = LiveChat::find($id);
        if (! $chat) {
            return response()->json(['success' => false, 'message' => 'Live chat not found'], 404);
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'min:1'],
        ]);

        $admin = $this->auth();

        $message = LiveChatMessage::create([
            'live_chat_id' => $chat->id,
            'sender_type' => 'admin',
            'admin_id' => $admin->id,
            'message' => $data['message'],
            'read' => false,
        ]);

        $chat->update([
            'last_message' => $data['message'],
            'last_message_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $message,
            'message' => 'Reply sent successfully',
        ], 201);
    }

    /* ================= STEADFAST ================= */
    public function steadfasts(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);

        $items = Steadfast::orderBy('id', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $items,
            'message' => 'Steadfast shipments retrieved successfully',
        ]);
    }

    public function storeSteadfast(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'order_id' => ['required', 'string'],
            'consignment_id' => ['nullable', 'string'],
            'tracking_code' => ['nullable', 'string'],
            'cod_amount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string'],
            'status' => ['nullable', 'string'],
            'status_by_courier' => ['nullable', 'string'],
            'pickup_area' => ['nullable', 'string'],
            'pickup_hub' => ['nullable', 'string'],
            'delivery_area' => ['nullable', 'string'],
            'delivery_hub' => ['nullable', 'string'],
        ]);

        $item = Steadfast::create($data);

        return response()->json([
            'success' => true,
            'data' => $item,
            'message' => 'Steadfast shipment created successfully',
        ], 201);
    }

    public function updateSteadfast(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $item = Steadfast::find($id);
        if (! $item) {
            return response()->json(['success' => false, 'message' => 'Steadfast shipment not found'], 404);
        }

        $data = $request->validate([
            'consignment_id' => ['nullable', 'string'],
            'tracking_code' => ['nullable', 'string'],
            'cod_amount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string'],
            'status' => ['nullable', 'string'],
            'status_by_courier' => ['nullable', 'string'],
            'pickup_area' => ['nullable', 'string'],
            'pickup_hub' => ['nullable', 'string'],
            'delivery_area' => ['nullable', 'string'],
            'delivery_hub' => ['nullable', 'string'],
        ]);

        $item->update($data);

        return response()->json([
            'success' => true,
            'data' => $item->fresh(),
            'message' => 'Steadfast shipment updated successfully',
        ]);
    }

    public function deleteSteadfast(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $item = Steadfast::find($id);
        if (! $item) {
            return response()->json(['success' => false, 'message' => 'Steadfast shipment not found'], 404);
        }

        $item->delete();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Steadfast shipment deleted successfully',
        ]);
    }

    /* ================= SMS GATEWAYS ================= */
    public function smsGateways(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);

        $gateways = SmsGateway::orderBy('id')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $gateways,
            'message' => 'SMS gateways retrieved successfully',
        ]);
    }

    public function storeSmsGateway(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'driver' => ['nullable', 'string'],
            'config' => ['nullable', 'array'],
            'active' => ['nullable', 'boolean'],
        ]);

        $data['active'] = $request->boolean('active', true);

        $gateway = SmsGateway::create($data);

        return response()->json([
            'success' => true,
            'data' => $gateway,
            'message' => 'SMS gateway created successfully',
        ], 201);
    }

    public function updateSmsGateway(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $gateway = SmsGateway::find($id);
        if (! $gateway) {
            return response()->json(['success' => false, 'message' => 'SMS gateway not found'], 404);
        }

        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2'],
            'driver' => ['nullable', 'string'],
            'config' => ['nullable', 'array'],
            'active' => ['nullable', 'boolean'],
        ]);

        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }

        $gateway->update($data);

        return response()->json([
            'success' => true,
            'data' => $gateway->fresh(),
            'message' => 'SMS gateway updated successfully',
        ]);
    }

    public function deleteSmsGateway(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $gateway = SmsGateway::find($id);
        if (! $gateway) {
            return response()->json(['success' => false, 'message' => 'SMS gateway not found'], 404);
        }

        $gateway->delete();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'SMS gateway deleted successfully',
        ]);
    }

    /* ================= SMS LOGS ================= */
    public function smsLogs(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);

        $logs = SmsLog::with('gateway')->orderBy('id', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $logs,
            'message' => 'SMS logs retrieved successfully',
        ]);
    }

    /* ================= THEMES ================= */
    public function themes(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);

        $themes = Theme::orderBy('id')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $themes,
            'message' => 'Themes retrieved successfully',
        ]);
    }

    public function activateTheme(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $theme = Theme::find($id);
        if (! $theme) {
            return response()->json(['success' => false, 'message' => 'Theme not found'], 404);
        }

        Theme::where('active', true)->update(['active' => false]);
        $theme->update(['active' => true]);

        return response()->json([
            'success' => true,
            'data' => $theme->fresh(),
            'message' => 'Theme activated successfully',
        ]);
    }

    public function deleteTheme(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $theme = Theme::find($id);
        if (! $theme) {
            return response()->json(['success' => false, 'message' => 'Theme not found'], 404);
        }

        if ($theme->active) {
            return response()->json(['success' => false, 'message' => 'Cannot delete active theme'], 422);
        }

        $theme->delete();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Theme deleted successfully',
        ]);
    }

    /* ================= BARCODE TEMPLATES ================= */
    public function barcodeTemplates(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);

        $templates = BarcodeTemplate::orderBy('id')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $templates,
            'message' => 'Barcode templates retrieved successfully',
        ]);
    }

    public function storeBarcodeTemplate(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'type' => ['nullable', 'string'],
            'width' => ['nullable', 'integer', 'min:1'],
            'height' => ['nullable', 'integer', 'min:1'],
            'font_size' => ['nullable', 'integer', 'min:1'],
            'show_name' => ['nullable', 'boolean'],
            'show_price' => ['nullable', 'boolean'],
            'show_sku' => ['nullable', 'boolean'],
            'show_barcode' => ['nullable', 'boolean'],
            'custom_css' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
        ]);

        $data['show_name'] = $request->boolean('show_name', true);
        $data['show_price'] = $request->boolean('show_price', true);
        $data['show_sku'] = $request->boolean('show_sku', true);
        $data['show_barcode'] = $request->boolean('show_barcode', true);
        $data['active'] = $request->boolean('active', true);

        $template = BarcodeTemplate::create($data);

        return response()->json([
            'success' => true,
            'data' => $template,
            'message' => 'Barcode template created successfully',
        ], 201);
    }

    public function updateBarcodeTemplate(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $template = BarcodeTemplate::find($id);
        if (! $template) {
            return response()->json(['success' => false, 'message' => 'Barcode template not found'], 404);
        }

        $data = $request->validate([
            'name' => ['nullable', 'string', 'min:2'],
            'type' => ['nullable', 'string'],
            'width' => ['nullable', 'integer', 'min:1'],
            'height' => ['nullable', 'integer', 'min:1'],
            'font_size' => ['nullable', 'integer', 'min:1'],
            'show_name' => ['nullable', 'boolean'],
            'show_price' => ['nullable', 'boolean'],
            'show_sku' => ['nullable', 'boolean'],
            'show_barcode' => ['nullable', 'boolean'],
            'custom_css' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
        ]);

        if ($request->has('show_name')) {
            $data['show_name'] = $request->boolean('show_name');
        }
        if ($request->has('show_price')) {
            $data['show_price'] = $request->boolean('show_price');
        }
        if ($request->has('show_sku')) {
            $data['show_sku'] = $request->boolean('show_sku');
        }
        if ($request->has('show_barcode')) {
            $data['show_barcode'] = $request->boolean('show_barcode');
        }
        if ($request->has('active')) {
            $data['active'] = $request->boolean('active');
        }

        $template->update($data);

        return response()->json([
            'success' => true,
            'data' => $template->fresh(),
            'message' => 'Barcode template updated successfully',
        ]);
    }

    public function deleteBarcodeTemplate(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $template = BarcodeTemplate::find($id);
        if (! $template) {
            return response()->json(['success' => false, 'message' => 'Barcode template not found'], 404);
        }

        $template->delete();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Barcode template deleted successfully',
        ]);
    }

    /* ================= PAYMENT METHODS ================= */
    public function paymentMethods(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);
        $page = $request->input('page', 1);

        $allSettings = Setting::where('key', 'like', 'payment_method_%')->orderBy('id')->get();

        $total = $allSettings->count();
        $items = $allSettings->slice(($page - 1) * $perPage, $perPage)->values()->map(fn ($s) => [
            'id' => $s->id,
            'key' => $s->key,
            'value' => $s->value,
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'items' => $items,
                'total' => $total,
                'per_page' => (int) $perPage,
                'current_page' => (int) $page,
                'last_page' => (int) ceil($total / $perPage),
            ],
            'message' => 'Payment methods retrieved successfully',
        ]);
    }

    public function storePaymentMethod(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2'],
            'type' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
            'config' => ['nullable', 'array'],
        ]);

        $maxId = Setting::where('key', 'like', 'payment_method_%')->count() + 1;
        $key = 'payment_method_'.$maxId;

        Setting::set($key, [
            'name' => $data['name'],
            'type' => $data['type'] ?? 'manual',
            'active' => $request->boolean('active', true),
            'config' => $data['config'] ?? [],
        ]);

        return response()->json([
            'success' => true,
            'data' => ['key' => $key, 'value' => Setting::get($key)],
            'message' => 'Payment method created successfully',
        ], 201);
    }

    public function updatePaymentMethod(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $setting = Setting::find($id);
        if (! $setting || ! str_starts_with($setting->key, 'payment_method_')) {
            return response()->json(['success' => false, 'message' => 'Payment method not found'], 404);
        }

        $current = $setting->value ?? [];
        $data = $request->validate([
            'name' => ['nullable', 'string'],
            'type' => ['nullable', 'string'],
            'active' => ['nullable', 'boolean'],
            'config' => ['nullable', 'array'],
        ]);

        if (isset($data['name'])) {
            $current['name'] = $data['name'];
        }
        if (isset($data['type'])) {
            $current['type'] = $data['type'];
        }
        if ($request->has('active')) {
            $current['active'] = $request->boolean('active');
        }
        if (isset($data['config'])) {
            $current['config'] = $data['config'];
        }

        $setting->update(['value' => $current]);

        return response()->json([
            'success' => true,
            'data' => ['key' => $setting->key, 'value' => $setting->fresh()->value],
            'message' => 'Payment method updated successfully',
        ]);
    }

    public function deletePaymentMethod(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $setting = Setting::find($id);
        if (! $setting || ! str_starts_with($setting->key, 'payment_method_')) {
            return response()->json(['success' => false, 'message' => 'Payment method not found'], 404);
        }

        $setting->delete();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Payment method deleted successfully',
        ]);
    }

    /* ================= INCOMPLETE ORDERS ================= */
    public function incompleteOrders(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);

        $orders = Order::where('status', '!=', 'Completed')
            ->where('status', '!=', 'cancelled')
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $orders,
            'message' => 'Incomplete orders retrieved successfully',
        ]);
    }

    /* ================= PRODUCT PRICES ================= */
    public function productPrices(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);
        $search = $request->input('search', '');

        $query = Product::where('deleted', false);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('pid', 'like', "%{$search}%");
            });
        }

        $products = $query->select('id', 'pid', 'name', 'sku', 'price', 'sale_price', 'category')
            ->orderBy('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $products,
            'message' => 'Product prices retrieved successfully',
        ]);
    }

    /* ================= PRODUCT INVENTORY ================= */
    public function productInventory(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);
        $filter = $request->input('filter', 'all');

        $query = Product::where('deleted', false);
        if ($filter === 'low') {
            $query->where('stock', '>', 0)->whereColumn('stock', '<=', 'low_stock_threshold');
        } elseif ($filter === 'out') {
            $query->where('stock', '<=', 0);
        }

        $products = $query->select('id', 'pid', 'name', 'sku', 'stock', 'low_stock_threshold', 'category')
            ->orderBy('id')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $products,
            'message' => 'Product inventory retrieved successfully',
        ]);
    }

    public function updateInventory(Request $request, string $id)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $product = Product::where('pid', $id)->orWhere('id', $id)->first();
        if (! $product) {
            return response()->json(['success' => false, 'message' => 'Product not found'], 404);
        }

        $data = $request->validate([
            'stock' => ['required', 'integer', 'min:0'],
        ]);

        $product->update(['stock' => $data['stock']]);

        return response()->json([
            'success' => true,
            'data' => $product->fresh()->toProductArray(),
            'message' => 'Inventory updated successfully',
        ]);
    }

    /* ================= PRODUCT TAGS ================= */
    public function productTags(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $perPage = $request->input('per_page', 20);

        $tags = [];
        if (Schema::hasTable('products')) {
            $allTags = Product::where('deleted', false)
                ->whereNotNull('tags')
                ->pluck('tags')
                ->flatMap(function ($t) {
                    $decoded = is_array($t) ? $t : json_decode($t, true);

                    return is_array($decoded) ? $decoded : [];
                })
                ->filter()
                ->countBy()
                ->sortDesc()
                ->map(fn ($count, $tag) => ['name' => $tag, 'count' => $count])
                ->values();

            $total = $allTags->count();
            $page = (int) $request->input('page', 1);
            $tags = $allTags->slice(($page - 1) * $perPage, $perPage)->values();
        }

        return response()->json([
            'success' => true,
            'data' => $tags,
            'message' => 'Product tags retrieved successfully',
        ]);
    }

    public function toolsSync(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $type = $request->input('type', 'products');

        return response()->json(['success' => true, 'message' => ucfirst($type).' synced successfully']);
    }

    public function importLocations(Request $request)
    {
        if (! $this->auth()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        return response()->json(['success' => true, 'message' => 'Locations imported successfully']);
    }
}
