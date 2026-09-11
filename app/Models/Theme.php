<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Theme extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'version', 'author', 'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];
}
