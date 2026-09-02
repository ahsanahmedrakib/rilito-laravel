<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'tagline',
        'image',
        'accent',
    ];

    protected $casts = [
        'accent' => 'string',
    ];

    public function productCount(): int
    {
        return Product::where('category', $this->slug)->where('deleted', false)->count();
    }
}
