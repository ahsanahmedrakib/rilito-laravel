<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = [
        'code',
        'type',
        'value',
        'active',
        'min_subtotal',
        'usage_limit',
        'used_count',
        'expires_at',
    ];

    protected $casts = [
        'value' => 'integer',
        'active' => 'boolean',
        'min_subtotal' => 'integer',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
        'expires_at' => 'datetime',
    ];

    public static function findValid(string $code): ?self
    {
        $coupon = self::where('code', strtoupper(trim($code)))->first();

        return $coupon && $coupon->isUsable() ? $coupon : null;
    }

    public function isUsable(): bool
    {
        if (! $this->active) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }

        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return false;
        }

        return true;
    }

    public function discountFor(float $subtotal): float
    {
        if ($subtotal < (float) $this->min_subtotal) {
            return 0;
        }

        $discount = $this->type === 'percent'
            ? round($subtotal * ($this->value / 100))
            : (float) $this->value;

        return min($discount, $subtotal);
    }

    public function toCouponArray(): array
    {
        return [
            'code' => $this->code,
            'type' => $this->type,
            'value' => $this->value,
            'active' => $this->active,
            'minSubtotal' => $this->min_subtotal,
            'expiresAt' => $this->expires_at?->toISOString(),
        ];
    }
}
