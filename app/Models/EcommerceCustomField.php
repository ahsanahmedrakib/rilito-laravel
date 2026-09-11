<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcommerceCustomField extends Model
{
    protected $fillable = [
        'name',
        'type',
        'options',
        'required',
        'sort_order',
        'active',
    ];

    protected $casts = [
        'options' => 'array',
        'required' => 'boolean',
        'sort_order' => 'integer',
        'active' => 'boolean',
    ];
}
