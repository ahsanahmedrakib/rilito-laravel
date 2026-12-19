<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DemoOrderSeeder extends Seeder
{
    /**
     * Create realistic recent orders so the dashboard charts have data.
     */
    public function run(): void
    {
        $products = Product::where('deleted', false)->get();
        if ($products->isEmpty()) {
            $this->command?->warn('No products found - run the product seeder first.');

            return;
        }

        $customers = Customer::all();
        $statuses = ['Order Placed', 'Processing', 'Shipped', 'Delivered', 'Delivered'];
        $payments = ['cod', 'cod', 'cod', 'qr', 'bkash', 'sslcommerz'];
        $cities = ['Dhaka', 'Chattogram', 'Sylhet', 'Khulna', 'Rajshahi'];

        for ($i = 0; $i < 18; $i++) {
            $picked = $products->random(random_int(1, min(3, $products->count())));

            $items = $picked->map(function (Product $product) {
                $qty = random_int(1, 3);
                $sizes = (array) ($product->sizes ?? []);

                return [
                    'key' => $product->pid.'__'.($sizes[0] ?? '').'__',
                    'productId' => $product->pid,
                    'slug' => $product->slug,
                    'name' => $product->name,
                    'image' => (string) (($product->images ?? [])[0] ?? ''),
                    'price' => $product->effectivePrice(),
                    'size' => $sizes[0] ?? '',
                    'color' => '',
                    'qty' => $qty,
                ];
            })->values()->all();

            $subtotal = array_sum(array_map(fn (array $item) => $item['price'] * $item['qty'], $items));
            $shipping = $subtotal >= 2000 ? 0 : 100;
            $status = $statuses[array_rand($statuses)];
            $payment = $payments[array_rand($payments)];
            $customer = $customers->isNotEmpty() ? $customers->random() : null;
            $paid = in_array($payment, ['bkash', 'sslcommerz'], true) || ($payment === 'cod' && $status === 'Delivered');
            $date = now()->subDays(random_int(0, 13))->setTime(random_int(8, 21), random_int(0, 59));

            $order = Order::create([
                'customer_id' => $customer?->id,
                'oid' => 'RIL-'.strtoupper(substr(md5(uniqid((string) $i, true)), 0, 8)),
                'items' => $items,
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'tax' => 0,
                'discount' => 0,
                'total' => $subtotal + $shipping,
                'name' => $customer?->name ?? 'Walk-in Customer',
                'phone' => $customer?->phone ?? '017'.random_int(10000000, 99999999),
                'email' => $customer?->email ?? '',
                'address' => 'House '.random_int(1, 90).', Road '.random_int(1, 20),
                'city' => $cities[array_rand($cities)],
                'area' => 'Demo Area',
                'payment' => $payment,
                'payment_status' => $paid ? 'paid' : 'pending',
                'transaction_id' => '',
                'status' => $status,
                'date' => $date->toISOString(),
                'tracking' => null,
                'stock_deducted' => false,
            ]);

            if (in_array($payment, ['bkash', 'sslcommerz'], true)) {
                PaymentTransaction::create([
                    'order_id' => $order->id,
                    'transaction_id' => 'DEMO-'.$order->oid,
                    'payment_method' => $payment,
                    'amount' => $order->total,
                    'currency' => 'BDT',
                    'status' => 'completed',
                    'metadata' => ['orderId' => $order->oid, 'demo' => true],
                ]);
            }
        }

        $this->command?->info('Created 18 demo orders across the last 14 days.');
    }
}
