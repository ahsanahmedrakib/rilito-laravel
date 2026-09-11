<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsLog extends Model
{
    protected $fillable = [
        'sms_gateway_id', 'to', 'message', 'status', 'response',
    ];

    public function gateway()
    {
        return $this->belongsTo(SmsGateway::class);
    }
}
