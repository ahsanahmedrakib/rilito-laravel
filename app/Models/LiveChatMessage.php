<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveChatMessage extends Model
{
    protected $fillable = [
        'live_chat_id', 'sender_type', 'admin_id', 'message', 'read',
    ];

    protected $casts = [
        'read' => 'boolean',
    ];

    public function chat()
    {
        return $this->belongsTo(LiveChat::class, 'live_chat_id');
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class);
    }
}
