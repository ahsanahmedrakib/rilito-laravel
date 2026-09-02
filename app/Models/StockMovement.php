<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'product_id',
        'type',
        'quantity',
        'before',
        'after',
        'reference_type',
        'reference_id',
        'note',
    ];

    public const TYPE_SALE = 'sale';

    public const TYPE_RESTOCK = 'restock';

    public const TYPE_ADJUSTMENT = 'adjustment';

    public const TYPE_CANCELLATION = 'cancellation';

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function toMovementArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'quantity' => $this->quantity,
            'before' => $this->before,
            'after' => $this->after,
            'referenceType' => $this->reference_type,
            'referenceId' => $this->reference_id,
            'note' => $this->note,
            'date' => $this->created_at ? $this->created_at->toISOString() : '',
        ];
    }
}
