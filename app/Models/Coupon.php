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
    ];

    protected $casts = [
        'value' => 'integer',
        'active' => 'boolean',
    ];

    public function toCouponArray(): array
    {
        return [
            'code' => $this->code,
            'type' => $this->type,
            'value' => $this->value,
            'active' => $this->active,
        ];
    }
}
