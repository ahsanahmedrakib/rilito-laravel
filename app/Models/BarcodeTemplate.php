<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarcodeTemplate extends Model
{
    protected $fillable = [
        'name', 'type', 'width', 'height', 'font_size', 'show_name', 'show_price', 'show_sku', 'show_barcode', 'custom_css', 'active',
    ];

    protected $casts = [
        'show_name' => 'boolean',
        'show_price' => 'boolean',
        'show_sku' => 'boolean',
        'show_barcode' => 'boolean',
        'active' => 'boolean',
    ];
}
