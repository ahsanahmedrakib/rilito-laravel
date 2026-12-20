<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Cart;
use App\Models\ContactQuery;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shipment;
use App\Models\Wishlist;
use App\Support\Rilito;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Seeds a live-site-like dataset: customer accounts, addresses, wishlists,
 * abandoned carts, orders with payments/invoices/shipments/returns,
 * newsletter subscribers and contact queries.
 *
 * Safe to run multiple times - every row is looked up before it is created.
 *
 * Run with: php artisan db:seed --class=LiveDemoSeeder
 */
class LiveDemoSeeder extends Seeder
{
    /** @var array<int, array{name: string, email: string, phone: string, city: string, address: string}> */
    private const CUSTOMERS = [
        ['name' => 'Tanvir Ahmed', 'email' => 'tanvir.ahmed@example.com', 'phone' => '01712345678', 'city' => 'Dhaka', 'address' => 'House 42, Road 7, Dhanmondi'],
        ['name' => 'Nusrat Jahan', 'email' => 'nusrat.jahan@example.com', 'phone' => '01812345678', 'city' => 'Dhaka', 'address' => 'Flat 5B, Green Villa, Uttara Sector 4'],
        ['name' => 'Sabbir Rahman', 'email' => 'sabbir.rahman@example.com', 'phone' => '01912345678', 'city' => 'Chattogram', 'address' => 'Amin Jute Mills Road, Nasirabad'],
        ['name' => 'Farhana Akter', 'email' => 'farhana.akter@example.com', 'phone' => '01612345678', 'city' => 'Sylhet', 'address' => 'Zindabazar, Sylhet Sadar'],
        ['name' => 'Mahir Chowdhury', 'email' => 'mahir.chowdhury@example.com', 'phone' => '01512345678', 'city' => 'Dhaka', 'address' => 'House 9, Block C, Banasree'],
        ['name' => 'Rafiul Hasan', 'email' => 'rafiul.hasan@example.com', 'phone' => '01312345678', 'city' => 'Rajshahi', 'address' => 'Shaheb Bazar, Boalia'],
        ['name' => 'Sumaiya Islam', 'email' => 'sumaiya.islam@example.com', 'phone' => '01412345678', 'city' => 'Khulna', 'address' => 'Khan Jahan Ali Road, Sonadanga'],
        ['name' => 'Imran Kabir', 'email' => 'imran.kabir@example.com', 'phone' => '01798765432', 'city' => 'Barishal', 'address' => 'Nathullabad, Barishal Sadar'],
        ['name' => 'Ayesha Siddika', 'email' => 'ayesha.siddika@example.com', 'phone' => '01887654321', 'city' => 'Dhaka', 'address' => 'House 15, Road 3, Mohammadpur'],
        ['name' => 'Nazmul Hossain', 'email' => 'nazmul.hossain@example.com', 'phone' => '01976543210', 'city' => 'Mymensingh', 'address' => 'Charpara, Mymensingh Sadar'],
        ['name' => 'Tasnim Rahman', 'email' => 'tasnim.rahman@example.com', 'phone' => '01676543210', 'city' => 'Dhaka', 'address' => 'Apartment 3A, Bashundhara R/A'],
        ['name' => 'Arif Islam', 'email' => 'arif.islam@example.com', 'phone' => '01565432109', 'city' => 'Rangpur', 'address' => 'Dhap Bazar, Rangpur Sadar'],
    ];

    private const AREAS = ['Dhanmondi', 'Uttara', 'Mirpur', 'Gulshan', 'Banani', 'Bashundhara', 'Mohammadpur', 'Nasirabad', 'Zindabazar', 'Boalia', 'Sonadanga', 'Charpara'];

    public function run(): void
    {
        mt_srand(20261220);

        $products = Product::where('deleted', false)->get();
        if ($products->isEmpty()) {
            $this->command?->warn('No products found - run RilitoSeeder first.');

            return;
        }

        $this->ensureBkashTestMethod();

        $customers = $this->seedCustomers();
        $this->seedAddresses($customers);
        $this->seedWishlists($customers, $products);
        $this->seedCarts($customers, $products);
        $orders = $this->seedOrders($customers, $products);
        $this->seedNewsletter();
        $this->seedContactQueries();

        $this->command?->info(sprintf(
            'Live demo data ready: %d customers, %d orders.',
            Customer::count(),
            $orders
        ));
    }

    private function ensureBkashTestMethod(): void
    {
        $exists = Setting::where('key', 'like', 'payment_method_%')->get()
            ->contains(fn (Setting $setting) => ($setting->value['type'] ?? null) === 'bkash');

        if (! $exists) {
            Setting::set('payment_method_bkash', [
                'name' => 'bKash',
                'type' => 'bkash',
                'active' => true,
                'config' => ['test_mode' => true],
            ]);
        }
    }

    /**
     * @return Collection<int, Customer>
     */
    private function seedCustomers(): Collection
    {
        $cities = array_values(Rilito::DELIVERY_CITIES);

        return collect(self::CUSTOMERS)->map(function (array $data, int $index) use ($cities) {
            return Customer::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'password_hash' => Customer::hashPassword('password'),
                    'address' => $data['address'].', '.$data['city'],
                    'city' => $data['city'] ?: $cities[$index % count($cities)],
                ]
            );
        })->values();
    }

    /**
     * @param  Collection<int, Customer>  $customers
     */
    private function seedAddresses(Collection $customers): void
    {
        foreach ($customers as $i => $customer) {
            $addresses = [
                ['label' => 'Home', 'is_default' => true, 'address' => $customer->address, 'city' => $customer->city, 'area' => self::AREAS[$i % count(self::AREAS)]],
                ['label' => 'Office', 'is_default' => false, 'address' => 'Level '.(2 + $i % 8).', '.self::AREAS[($i + 3) % count(self::AREAS)].' Tower, '.$customer->city, 'city' => $customer->city, 'area' => self::AREAS[($i + 3) % count(self::AREAS)]],
            ];

            foreach ($addresses as $address) {
                Address::firstOrCreate(
                    ['customer_id' => $customer->id, 'label' => $address['label']],
                    array_merge($address, [
                        'name' => $customer->name,
                        'phone' => $customer->phone,
                    ])
                );
            }
        }
    }

    /**
     * @param  Collection<int, Customer>  $customers
     * @param  Collection<int, Product>  $products
     */
    private function seedWishlists(Collection $customers, Collection $products): void
    {
        foreach ($customers as $customer) {
            foreach ($products->random(mt_rand(2, 4)) as $product) {
                Wishlist::firstOrCreate([
                    'customer_id' => $customer->id,
                    'product_pid' => $product->pid,
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, Customer>  $customers
     * @param  Collection<int, Product>  $products
     */
    private function seedCarts(Collection $customers, Collection $products): void
    {
        foreach ($customers->take(4) as $customer) {
            $items = [];
            foreach ($products->random(mt_rand(1, 3)) as $product) {
                $items[] = $this->cartItem($product, mt_rand(1, 2));
            }

            Cart::firstOrCreate(['customer_id' => $customer->id], ['items' => $items]);
        }
    }

    /**
     * @param  Collection<int, Customer>  $customers
     * @param  Collection<int, Product>  $products
     */
    private function seedOrders(Collection $customers, Collection $products): int
    {
        $cities = Rilito::DELIVERY_CITIES;
        $created = 0;
        $coupon = Coupon::where('code', 'RILITO10')->first();

        for ($i = 1; $i <= 60; $i++) {
            $oid = 'RIL-'.strtoupper(base_convert(1790000000 + $i * 8647, 10, 36));

            if (Order::where('oid', $oid)->exists()) {
                continue;
            }

            $age = mt_rand(0, 150);
            $date = now()->subDays($age)->setTime(mt_rand(8, 21), mt_rand(0, 59));
            $status = $this->statusForAge($age);
            $payment = $this->weighted(['cod' => 46, 'bkash' => 26, 'qr' => 16, 'sslcommerz' => 12]);
            $paymentStatus = $this->paymentStatusFor($payment, $status, $age);
            $customer = mt_rand(1, 100) <= 85 ? $customers->random() : null;

            $items = [];
            foreach ($products->random(mt_rand(1, 3)) as $product) {
                $items[] = $this->orderItem($product, mt_rand(1, 2));
            }

            $subtotal = (int) array_sum(array_map(fn (array $item) => $item['price'] * $item['qty'], $items));
            $shipping = $subtotal >= Rilito::FREE_SHIPPING_THRESHOLD ? 0 : Rilito::SHIPPING_FEE;
            $useCoupon = $coupon && mt_rand(1, 100) <= 25;
            $discount = $useCoupon ? (int) round($subtotal * 0.10) : 0;
            $total = max(0, $subtotal + $shipping - $discount);
            $city = $customer?->city ?: $cities[array_rand($cities)];
            $area = self::AREAS[array_rand(self::AREAS)];

            $tracking = null;
            if (in_array($status, ['Shipped', 'Out for Delivery', 'Delivered', 'Returned'], true)) {
                $tracking = [
                    'courier' => 'Steadfast Courier',
                    'trackingId' => (string) (2400000000 + $i * 137),
                    'note' => $status === 'Delivered' ? 'Parcel delivered to the customer.' : 'Parcel handed to the courier.',
                ];
            }

            $transactionId = $payment === 'qr'
                ? strtoupper(substr(md5($oid), 0, 10))
                : '';

            $order = Order::create([
                'customer_id' => $customer?->id,
                'oid' => $oid,
                'items' => $items,
                'subtotal' => $subtotal,
                'shipping' => (int) $shipping,
                'tax' => 0,
                'discount' => $discount,
                'coupon_code' => $useCoupon ? $coupon->code : '',
                'total' => $total,
                'name' => $customer?->name ?: 'Walk-in Customer',
                'phone' => $customer?->phone ?: '01'.mt_rand(300000000, 999999999),
                'email' => $customer?->email ?: '',
                'address' => $customer?->address ?: 'House '.mt_rand(1, 90).', Road '.mt_rand(1, 20).', '.$area,
                'city' => $city,
                'area' => $area,
                'payment' => $payment,
                'payment_status' => $paymentStatus,
                'transaction_id' => $transactionId,
                'status' => $status,
                'date' => $date->toISOString(),
                'tracking' => $tracking,
                'stock_deducted' => false,
            ]);
            $order->forceFill(['created_at' => $date, 'updated_at' => $date])->save();

            if ($useCoupon) {
                $coupon->increment('used_count');
            }

            $this->seedPaymentTransactions($order, $paymentStatus, $date);
            $this->seedInvoice($order, $paymentStatus, $date);

            if ($tracking) {
                Shipment::firstOrCreate(['order_id' => $order->id], [
                    'tracking_number' => $tracking['trackingId'],
                    'carrier' => 'Steadfast Courier',
                    'status' => $status === 'Delivered' || $status === 'Returned' ? 'delivered' : 'in_transit',
                    'estimated_delivery' => $date->copy()->addDays(3)->toDateString(),
                    'actual_delivery' => in_array($status, ['Delivered', 'Returned'], true) ? $date->copy()->addDays(2)->toDateString() : null,
                    'notes' => $tracking['note'],
                ]);
            }

            if ($status === 'Returned' || ($status === 'Delivered' && mt_rand(1, 100) <= 6)) {
                OrderReturn::firstOrCreate(['order_id' => $order->id], [
                    'reason' => $this->pick(['Size did not fit', 'Colour differs from the photo', 'Item arrived damaged', 'Changed my mind']),
                    'status' => $this->pick(['pending', 'approved', 'resolved']),
                    'resolution' => 'Exchange requested by the customer.',
                    'refund_amount' => $status === 'Returned' ? $order->total : 0,
                ]);
            }

            $created++;
        }

        return $created;
    }

    private function statusForAge(int $age): string
    {
        if ($age <= 2) {
            return $this->weighted(['Order Placed' => 60, 'Confirmed' => 40]);
        }
        if ($age <= 6) {
            return $this->weighted(['Confirmed' => 35, 'Processing' => 40, 'Shipped' => 25]);
        }
        if ($age <= 14) {
            return $this->weighted(['Shipped' => 30, 'Out for Delivery' => 25, 'Delivered' => 45]);
        }

        return $this->weighted(['Delivered' => 80, 'Returned' => 5, 'Cancelled' => 7, 'Shipped' => 8]);
    }

    private function paymentStatusFor(string $payment, string $status, int $age): string
    {
        if ($status === 'Cancelled') {
            return in_array($payment, ['bkash', 'sslcommerz'], true) ? 'failed' : 'pending';
        }

        if ($payment === 'cod') {
            return $status === 'Delivered' ? 'paid' : 'pending';
        }

        if ($payment === 'qr') {
            if ($age <= 3) {
                return 'awaiting_verification';
            }

            return $this->weighted(['paid' => 85, 'failed' => 10, 'awaiting_verification' => 5]);
        }

        // bkash / sslcommerz
        if ($status === 'Order Placed') {
            return $this->weighted(['pending' => 40, 'failed' => 20, 'paid' => 40]);
        }

        return $this->weighted(['paid' => 82, 'failed' => 12, 'pending' => 6]);
    }

    private function seedPaymentTransactions(Order $order, string $paymentStatus, \DateTimeInterface $date): void
    {
        $statusMap = [
            'paid' => 'completed',
            'failed' => 'failed',
            'pending' => 'pending',
            'awaiting_verification' => 'awaiting_verification',
        ];

        $rows = [];
        if ($paymentStatus === 'failed') {
            $rows[] = ['suffix' => 1, 'status' => 'failed', 'amount' => $order->total, 'message' => 'Payment declined by the gateway.'];
            if (mt_rand(1, 2) === 1) {
                $rows[] = ['suffix' => 2, 'status' => 'completed', 'amount' => $order->total, 'message' => 'Retried and paid successfully.'];
            }
        } else {
            $rows[] = ['suffix' => 1, 'status' => $statusMap[$paymentStatus] ?? 'pending', 'amount' => $order->total, 'message' => $paymentStatus === 'paid' ? 'Payment received.' : 'Waiting for the customer.'];
        }

        foreach ($rows as $row) {
            $transactionId = 'LIVE-'.$order->oid.'-'.$row['suffix'];
            if (PaymentTransaction::where('transaction_id', $transactionId)->exists()) {
                continue;
            }

            $transaction = new PaymentTransaction([
                'order_id' => $order->id,
                'transaction_id' => $transactionId,
                'payment_method' => $order->payment,
                'amount' => $row['amount'],
                'currency' => 'BDT',
                'status' => $row['status'],
                'metadata' => [
                    'orderId' => $order->oid,
                    'gateway' => in_array($order->payment, ['bkash', 'sslcommerz'], true) ? $order->payment : 'manual',
                    'gatewayMessage' => $row['message'],
                    'demo' => true,
                ],
            ]);
            $transaction->created_at = $date;
            $transaction->updated_at = $date;
            $transaction->save();
        }
    }

    private function seedInvoice(Order $order, string $paymentStatus, \DateTimeInterface $date): void
    {
        $invoiceNumber = 'INV-L'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
        if (Invoice::where('invoice_number', $invoiceNumber)->exists()) {
            return;
        }

        $invoice = new Invoice([
            'invoice_number' => $invoiceNumber,
            'order_id' => $order->id,
            'customer_name' => $order->name,
            'customer_email' => $order->email,
            'customer_phone' => $order->phone,
            'customer_address' => $order->address.', '.$order->city,
            'items' => $order->items,
            'subtotal' => $order->subtotal,
            'discount' => $order->discount,
            'shipping' => $order->shipping,
            'total' => $order->total,
            'tax' => $order->tax,
            'status' => $paymentStatus === 'paid' ? 'paid' : ($order->status === 'Cancelled' ? 'cancelled' : 'pending'),
            'notes' => 'Auto-generated demo invoice.',
            'paid_at' => $paymentStatus === 'paid' ? $date : null,
        ]);
        $invoice->created_at = $date;
        $invoice->updated_at = $date;
        $invoice->save();
    }

    private function seedNewsletter(): void
    {
        $subscribers = [
            ['name' => 'Rumana Haque', 'email' => 'rumana.haque@example.com'],
            ['name' => 'Shakib Al Hasan', 'email' => 'shakib.hasan@example.com'],
            ['name' => 'Jannatul Ferdous', 'email' => 'jannatul.ferdous@example.com'],
            ['name' => 'Mehedi Hasan', 'email' => 'mehedi.hasan@example.com'],
            ['name' => 'Sadia Afrin', 'email' => 'sadia.afrin@example.com'],
            ['name' => 'Rezaul Karim', 'email' => 'rezaul.karim@example.com'],
            ['name' => 'Lubna Yasmin', 'email' => 'lubna.yasmin@example.com'],
            ['name' => 'Fahim Shahriar', 'email' => 'fahim.shahriar@example.com'],
        ];

        foreach ($subscribers as $index => $subscriber) {
            NewsletterSubscriber::firstOrCreate(
                ['email' => $subscriber['email']],
                [
                    'name' => $subscriber['name'],
                    'active' => true,
                    'subscribed_at' => now()->subDays(5 + $index * 9),
                ]
            );
        }

        NewsletterSubscriber::firstOrCreate(
            ['email' => 'unsubscribed@example.com'],
            [
                'name' => 'Old Subscriber',
                'active' => false,
                'subscribed_at' => now()->subMonths(6),
                'unsubscribed_at' => now()->subMonth(),
            ]
        );
    }

    private function seedContactQueries(): void
    {
        $queries = [
            ['name' => 'Tanvir Ahmed', 'phone' => '01712345678', 'email' => 'tanvir.ahmed@example.com', 'subject' => 'Order query', 'message' => 'I ordered a panjabi last week but the tracking page still shows "Confirmed". Can you check the courier status?', 'read' => false],
            ['name' => 'Nusrat Jahan', 'phone' => '01812345678', 'email' => 'nusrat.jahan@example.com', 'subject' => 'Exchange or return', 'message' => 'The oversized tee I received is one size bigger. Can I exchange it for an M?', 'read' => false],
            ['name' => 'Sabbir Rahman', 'phone' => '01912345678', 'email' => 'sabbir.rahman@example.com', 'subject' => 'Payment issue', 'message' => 'My bKash payment failed twice but the money was deducted once. Please check.', 'read' => true],
            ['name' => 'Farhana Akter', 'phone' => '01612345678', 'email' => 'farhana.akter@example.com', 'subject' => 'Product question', 'message' => 'Is the winter puffer jacket available in navy blue, size XL?', 'read' => true],
        ];

        foreach ($queries as $query) {
            ContactQuery::firstOrCreate(
                ['email' => $query['email'], 'subject' => $query['subject']],
                $query
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function orderItem(Product $product, int $qty): array
    {
        $sizes = (array) ($product->sizes ?? []);
        $colors = (array) ($product->colors ?? []);
        $size = (string) ($sizes[0] ?? '');
        $color = (string) (($colors[0]['name'] ?? $colors[0] ?? '') ?: '');

        return [
            'key' => $product->pid.'__'.$size.'__'.$color,
            'productId' => $product->pid,
            'slug' => $product->slug,
            'name' => $product->name,
            'image' => (string) (($product->images ?? [])[0] ?? ''),
            'price' => $product->effectivePrice(),
            'size' => $size,
            'color' => $color,
            'qty' => $qty,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cartItem(Product $product, int $qty): array
    {
        return $this->orderItem($product, $qty);
    }

    /**
     * @param  array<string, int>  $weights
     */
    private function weighted(array $weights): string
    {
        $total = array_sum($weights);
        $roll = mt_rand(1, $total);

        foreach ($weights as $value => $weight) {
            $roll -= $weight;
            if ($roll <= 0) {
                return $value;
            }
        }

        return (string) array_key_first($weights);
    }

    /**
     * @param  array<int, string>  $values
     */
    private function pick(array $values): string
    {
        return $values[array_rand($values)];
    }
}
