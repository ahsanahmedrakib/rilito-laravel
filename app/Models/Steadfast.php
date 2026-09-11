<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Steadfast extends Model
{
    protected $fillable = [
        'order_id', 'consignment_id', 'tracking_code', 'cod_amount', 'note', 'status', 'status_by_courier', 'pickup_area', 'pickup_hub', 'delivery_area', 'delivery_hub',
    ];
}
