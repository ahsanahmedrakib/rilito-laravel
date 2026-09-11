<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $fillable = [
        'name',
        'file_name',
        'file_type',
        'file_size',
        'path',
        'disk',
        'alt_text',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];
}
