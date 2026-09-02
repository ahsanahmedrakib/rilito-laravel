<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderStockTest extends TestCase
{
    use RefreshDatabase;

    private function orderPayload(Product $product, int $qty = 1, array $overrides = []): array
    {
        return array_merge([
            'items' => [[
                'key' => $product->pid.'-S',
                'productId' => $product->pid,
                'slug' => $product->slug,
                'name' => $product->name,
                'image' => '',
                'price' => $product->price,
                'size' => 'S',
                'color' => '',
                'qty' => $qty,
            ]],
            'name' => 'Test Customer',
            'phone' => '01712345678',
            'email' => 'customer@example.com',
            'address' => '123 Main Street',
            'city' => 'Dhaka',
            'area' => 'Gulshan',
            'payment' => 'cod',
        ], $overrides);
    }

    public function test_placing_order_decrements_stock_and_queues_confirmation_email(): void
    {
        Mail::fake();
        $product = Product::factory()->create(['stock' => 10]);

        $response = $this->postJson('/api/orders', $this->orderPayload($product, 3));

        $response->assertStatus(201);
        $this->assertSame(7, $product->fresh()->stock);

        $order = Order::first();
        $this->assertTrue($order->stock_deducted);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovement::TYPE_SALE,
            'quantity' => -3,
            'reference_id' => $order->oid,
        ]);

        Mail::assertQueued(OrderConfirmationMail::class);
    }

    public function test_order_placement_rejects_when_insufficient_stock(): void
    {
        Mail::fake();
        $product = Product::factory()->create(['stock' => 2]);

        $response = $this->postJson('/api/orders', $this->orderPayload($product, 5));

        $response->assertStatus(409);
        $this->assertSame(2, $product->fresh()->stock);
        $this->assertDatabaseCount('orders', 0);
        Mail::assertNothingQueued();
    }
}
