<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'oid',
        'items',
        'subtotal',
        'shipping',
        'discount',
        'total',
        'name',
        'phone',
        'email',
        'address',
        'city',
        'area',
        'payment',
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
        'discount' => 'integer',
        'total' => 'integer',
        'tracking' => 'array',
        'stock_deducted' => 'boolean',
    ];

    public function toOrderArray(): array
    {
        return [
            'id' => $this->oid,
            'items' => $this->items,
            'subtotal' => $this->subtotal,
            'shipping' => $this->shipping,
            'discount' => $this->discount,
            'total' => $this->total,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'city' => $this->city,
            'area' => $this->area,
            'payment' => $this->payment,
            'transactionId' => $this->transaction_id,
            'status' => $this->status,
            'date' => $this->date,
            'tracking' => $this->tracking,
        ];
    }

    public static function generateOrderId(): string
    {
        return 'RIL-'.strtoupper(substr(base_convert(microtime(true) * 10000, 10, 36), -6)).rand(10, 99);
    }
}
