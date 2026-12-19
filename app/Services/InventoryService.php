<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * Decrement stock for an order. Throws an exception if any item exceeds
     * available stock so we never oversell.
     *
     * @param  array<int, array{productId?: string, qty: int, size?: string}>  $items
     */
    public function decrementForOrder(array $items, string $orderId): void
    {
        DB::transaction(function () use ($items, $orderId) {
            foreach ($items as $item) {
                $product = $this->findProduct($item['productId'] ?? '', true);

                if (! $product) {
                    continue;
                }

                $qty = max(1, (int) ($item['qty'] ?? 1));
                $size = trim((string) ($item['size'] ?? ''));

                $this->assertSufficientStock($product, $qty);
                $this->assertSizeStock($product, $size, $qty);

                $before = $product->stock;
                $product->stock = max(0, $before - $qty);

                $sizeStock = $product->size_stock ?? [];
                if ($size !== '' && array_key_exists($size, $sizeStock)) {
                    $sizeStock[$size] = max(0, (int) $sizeStock[$size] - $qty);
                    $product->size_stock = $sizeStock;
                }
                $product->save();

                $this->record(
                    $product,
                    StockMovement::TYPE_SALE,
                    -$qty,
                    $before,
                    'order',
                    $orderId,
                    "Sale for order {$orderId}"
                );
            }
        });
    }

    /**
     * Restore stock when an order is cancelled, so inventory is not lost.
     *
     * @param  array<int, array{productId?: string, qty: int, size?: string}>  $items
     */
    public function restoreForCancellation(array $items, string $orderId): void
    {
        DB::transaction(function () use ($items, $orderId) {
            foreach ($items as $item) {
                $product = $this->findProduct($item['productId'] ?? '', true);

                if (! $product) {
                    continue;
                }

                $qty = max(1, (int) ($item['qty'] ?? 1));
                $size = trim((string) ($item['size'] ?? ''));

                $before = $product->stock;
                $product->stock = $before + $qty;

                $sizeStock = $product->size_stock ?? [];
                if ($size !== '' && array_key_exists($size, $sizeStock)) {
                    $sizeStock[$size] = (int) $sizeStock[$size] + $qty;
                    $product->size_stock = $sizeStock;
                }
                $product->save();

                $this->record(
                    $product,
                    StockMovement::TYPE_CANCELLATION,
                    $qty,
                    $before,
                    'order',
                    $orderId,
                    "Cancellation restock for order {$orderId}"
                );
            }
        });
    }

    /**
     * Manually restock a product by a positive quantity.
     */
    public function restock(Product $product, int $quantity, string $note = ''): void
    {
        $quantity = abs($quantity);
        if ($quantity <= 0) {
            return;
        }

        DB::transaction(function () use ($product, $quantity, $note) {
            $before = $product->stock;
            $product->increment('stock', $quantity);
            $this->record($product, StockMovement::TYPE_RESTOCK, $quantity, $before, null, null, $note);
        });
    }

    /**
     * Apply a manual adjustment (positive or negative) and record the movement.
     */
    public function adjust(Product $product, int $delta, string $note = ''): void
    {
        if ($delta === 0) {
            return;
        }

        DB::transaction(function () use ($product, $delta, $note) {
            $product = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $before = $product->stock;
            $after = max(0, $before + $delta);
            $actualDelta = $after - $before;

            if ($actualDelta === 0) {
                return;
            }

            $product->update(['stock' => $after]);
            $this->record($product, StockMovement::TYPE_ADJUSTMENT, $actualDelta, $before, null, null, $note);
        });
    }

    /**
     * Verify that every item has enough stock to satisfy the requested
     * quantity, without mutating anything. Aborts with 409 if any item would
     * oversell. Called before an order is created.
     *
     * @param  array<int, array{productId?: string, qty: int, size?: string}>  $items
     */
    public function assertStockForItems(array $items): void
    {
        foreach ($items as $item) {
            $product = $this->findProduct($item['productId'] ?? '');

            if (! $product) {
                continue;
            }

            $qty = max(1, (int) ($item['qty'] ?? 1));
            $size = trim((string) ($item['size'] ?? ''));

            $this->assertSufficientStock($product, $qty);
            $this->assertSizeStock($product, $size, $qty);
        }
    }

    private function findProduct(string $identifier, bool $lock = false): ?Product
    {
        if ($identifier === '') {
            return null;
        }

        $query = Product::where('pid', $identifier)->orWhere('id', $identifier);
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    private function assertSufficientStock(Product $product, int $qty): void
    {
        if ($product->stock < $qty) {
            abort(response()->json([
                'error' => "Insufficient stock for {$product->name}. Only {$product->stock} left.",
            ], 409));
        }
    }

    private function assertSizeStock(Product $product, string $size, int $qty): void
    {
        $sizeStock = $product->size_stock ?? [];
        if ($size === '' || ! array_key_exists($size, $sizeStock)) {
            return;
        }

        $available = (int) $sizeStock[$size];
        if ($available < $qty) {
            abort(response()->json([
                'error' => "Insufficient stock for {$product->name} (size {$size}). Only {$available} left.",
            ], 409));
        }
    }

    private function record(
        Product $product,
        string $type,
        int $quantity,
        int $before,
        ?string $referenceType,
        ?string $referenceId,
        string $note
    ): void {
        StockMovement::create([
            'product_id' => $product->id,
            'type' => $type,
            'quantity' => $quantity,
            'before' => max(0, $before),
            'after' => max(0, $product->stock),
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'note' => $note,
        ]);
    }
}
