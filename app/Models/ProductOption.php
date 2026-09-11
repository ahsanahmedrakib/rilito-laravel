<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductOption extends Model
{
    protected $fillable = [
        'name', 'slug', 'type', 'required', 'values', 'sort_order', 'active',
    ];

    protected $casts = [
        'required' => 'boolean',
        'active' => 'boolean',
        'values' => 'array',
    ];
}
