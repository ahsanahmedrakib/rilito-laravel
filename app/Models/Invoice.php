<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_number',
        'order_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'customer_address',
        'items',
        'subtotal',
        'discount',
        'shipping',
        'total',
        'tax',
        'status',
        'notes',
        'paid_at',
    ];

    protected $casts = [
        'items' => 'array',
        'subtotal' => 'integer',
        'discount' => 'integer',
        'shipping' => 'integer',
        'total' => 'integer',
        'tax' => 'integer',
        'paid_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public static function generateInvoiceNumber(): string
    {
        $lastInvoice = static::orderBy('id', 'desc')->value('invoice_number');

        if ($lastInvoice) {
            $number = (int) str_replace('INV-', '', $lastInvoice);

            return 'INV-'.str_pad($number + 1, 6, '0', STR_PAD_LEFT);
        }

        return 'INV-000001';
    }
}
