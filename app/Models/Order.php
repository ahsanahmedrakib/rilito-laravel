<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'customer_id',
        'oid',
        'items',
        'subtotal',
        'shipping',
        'tax',
        'discount',
        'coupon_code',
        'total',
        'name',
        'phone',
        'email',
        'address',
        'city',
        'area',
        'payment',
        'payment_status',
        'transaction_id',
        'status',
        'date',
        'tracking',
        'stock_deducted',
        'cancelled_at',
    ];

    protected $casts = [
        'items' => 'array',
        'subtotal' => 'integer',
        'shipping' => 'integer',
        'tax' => 'integer',
        'discount' => 'integer',
        'total' => 'integer',
        'tracking' => 'array',
        'stock_deducted' => 'boolean',
        'cancelled_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class)->latest();
    }

    public function isCancellable(): bool
    {
        return $this->cancelled_at === null
            && ! in_array($this->status, ['Shipped', 'Delivered', 'Cancelled', 'Returned'], true);
    }

    public function toOrderArray(): array
    {
        return [
            'id' => $this->oid,
            'items' => $this->items,
            'subtotal' => $this->subtotal,
            'shipping' => $this->shipping,
            'tax' => $this->tax,
            'discount' => $this->discount,
            'couponCode' => $this->coupon_code,
            'total' => $this->total,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'city' => $this->city,
            'area' => $this->area,
            'payment' => $this->payment,
            'paymentStatus' => $this->payment_status,
            'transactionId' => $this->transaction_id,
            'status' => $this->status,
            'date' => $this->date,
            'tracking' => $this->tracking,
            'cancellable' => $this->isCancellable(),
            'returnable' => $this->status === 'Delivered' && ! $this->returns()->exists(),
        ];
    }

    public static function generateOrderId(): string
    {
        return 'RIL-'.strtoupper(substr(base_convert(microtime(true) * 10000, 10, 36), -6)).rand(10, 99);
    }
}
