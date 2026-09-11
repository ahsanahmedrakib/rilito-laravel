<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveChat extends Model
{
    protected $fillable = [
        'visitor_name', 'visitor_email', 'visitor_ip', 'visitor_agent', 'customer_id', 'status', 'last_message', 'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function messages()
    {
        return $this->hasMany(LiveChatMessage::class, 'live_chat_id');
    }
}
