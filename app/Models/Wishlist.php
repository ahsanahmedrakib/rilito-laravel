<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Wishlist extends Model
{
    protected $fillable = [
        'customer_id',
        'product_pid',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_pid', 'pid');
    }

    public function toWishlistArray(): array
    {
        return [
            'id' => $this->id,
            'productId' => $this->product_pid,
            'product' => $this->product?->toProductArray(),
        ];
    }
}
