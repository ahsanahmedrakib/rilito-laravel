<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\StockMovement;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\HttpResponseException;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_restock_increments_stock_and_records_movement(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $service = app(InventoryService::class);

        $service->restock($product, 10, 'Received shipment');

        $this->assertSame(15, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovement::TYPE_RESTOCK,
            'quantity' => 10,
            'before' => 5,
            'after' => 15,
            'note' => 'Received shipment',
        ]);
    }

    public function test_adjust_applies_positive_delta_and_records_movement(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $service = app(InventoryService::class);

        $service->adjust($product, 4, 'Inventory audit');

        $this->assertSame(9, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovement::TYPE_ADJUSTMENT,
            'quantity' => 4,
            'before' => 5,
            'after' => 9,
        ]);
    }

    public function test_adjust_never_drives_stock_below_zero(): void
    {
        $product = Product::factory()->create(['stock' => 2]);
        $service = app(InventoryService::class);

        $service->adjust($product, -10, 'Audit correction');

        $this->assertSame(0, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovement::TYPE_ADJUSTMENT,
            'quantity' => -2,
            'before' => 2,
            'after' => 0,
        ]);
    }

    public function test_decree_for_order_blocks_overselling(): void
    {
        $product = Product::factory()->create(['stock' => 3]);
        $service = app(InventoryService::class);

        $this->expectException(HttpResponseException::class);

        $service->decrementForOrder([
            ['productId' => $product->pid, 'qty' => 5],
        ], 'ORDER-1');
    }

    public function test_restore_for_cancellation_adds_stock_and_records_movement(): void
    {
        $product = Product::factory()->create(['stock' => 3]);
        $service = app(InventoryService::class);

        $service->decrementForOrder([
            ['productId' => $product->pid, 'qty' => 2],
        ], 'ORDER-1');
        $service->restoreForCancellation([
            ['productId' => $product->pid, 'qty' => 2],
        ], 'ORDER-1');

        $this->assertSame(3, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovement::TYPE_CANCELLATION,
            'quantity' => 2,
            'reference_id' => 'ORDER-1',
        ]);
    }

    public function test_product_stock_status_states(): void
    {
        $out = Product::factory()->outOfStock()->create();
        $low = Product::factory()->lowStock()->create();
        $ok = Product::factory()->create(['stock' => 50]);

        $this->assertSame('out_of_stock', $out->stockStatus());
        $this->assertTrue($out->isOutOfStock());
        $this->assertFalse($out->isLowStock());

        $this->assertSame('low_stock', $low->stockStatus());
        $this->assertTrue($low->isLowStock());

        $this->assertSame('in_stock', $ok->stockStatus());
    }
}
