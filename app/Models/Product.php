<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'pid',
        'slug',
        'sku',
        'name',
        'category',
        'price',
        'sale_price',
        'images',
        'description',
        'details',
        'sizes',
        'colors',
        'size_stock',
        'size_guide_image',
        'tags',
        'rating',
        'review_count',
        'stock',
        'low_stock_threshold',
        'is_best_seller',
        'is_new',
        'featured',
        'deleted',
    ];

    protected $casts = [
        'images' => 'array',
        'details' => 'array',
        'sizes' => 'array',
        'colors' => 'array',
        'size_stock' => 'array',
        'tags' => 'array',
        'price' => 'integer',
        'sale_price' => 'integer',
        'rating' => 'float',
        'review_count' => 'integer',
        'stock' => 'integer',
        'low_stock_threshold' => 'integer',
        'is_best_seller' => 'boolean',
        'is_new' => 'boolean',
        'featured' => 'boolean',
        'deleted' => 'boolean',
    ];

    public function effectivePrice(): int
    {
        return $this->sale_price ?? $this->price;
    }

    public function isOutOfStock(): bool
    {
        return $this->stock <= 0;
    }

    public function isLowStock(): bool
    {
        return $this->stock > 0 && $this->stock <= $this->low_stock_threshold;
    }

    public function stockStatus(): string
    {
        if ($this->isOutOfStock()) {
            return 'out_of_stock';
        }
        if ($this->isLowStock()) {
            return 'low_stock';
        }

        return 'in_stock';
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class)->orderBy('id', 'desc');
    }

    public function toProductArray(): array
    {
        $stats = $this->reviewStats();

        return [
            'id' => $this->pid,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'name' => $this->name,
            'category' => $this->category,
            'price' => $this->price,
            'salePrice' => $this->sale_price,
            'images' => $this->images,
            'description' => $this->description,
            'details' => $this->details,
            'sizes' => $this->sizes,
            'colors' => $this->colors,
            'sizeStock' => $this->size_stock,
            'sizeGuideImage' => $this->size_guide_image,
            'tags' => $this->tags,
            'rating' => $stats['rating'],
            'reviewCount' => $stats['review_count'],
            'stock' => $this->stock,
            'lowStockThreshold' => $this->low_stock_threshold,
            'stockStatus' => $this->stockStatus(),
            'isBestSeller' => $this->is_best_seller,
            'isNew' => $this->is_new,
            'featured' => $this->featured,
            'deleted' => $this->deleted,
            'reviews' => [],
        ];
    }

    public function reviewStats(): array
    {
        if ($this->relationLoaded('reviews')) {
            $reviews = $this->reviews->where('status', 'approved');
        } else {
            $reviews = app(Review::class)
                ->where('product_id', $this->pid)
                ->where('status', 'approved')
                ->get(['rating']);
        }
        $count = $reviews->count();
        $rating = $count > 0 ? round($reviews->avg('rating'), 1) : 0.0;

        return ['rating' => $rating, 'review_count' => $count];
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'product_id', 'pid');
    }
}
