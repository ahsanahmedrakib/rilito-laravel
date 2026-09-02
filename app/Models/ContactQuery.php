<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactQuery extends Model
{
    protected $table = 'contact_queries';

    protected $fillable = [
        'name',
        'phone',
        'email',
        'subject',
        'message',
        'read',
    ];

    protected $casts = [
        'read' => 'boolean',
    ];

    public function toContactArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'phone' => $this->phone,
            'email' => $this->email,
            'subject' => $this->subject,
            'message' => $this->message,
            'read' => $this->read,
            'date' => $this->created_at ? $this->created_at->toISOString() : '',
        ];
    }
}
