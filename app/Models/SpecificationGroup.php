<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpecificationGroup extends Model
{
    protected $fillable = [
        'name', 'slug', 'sort_order', 'active',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function attributes()
    {
        return $this->hasMany(SpecificationAttribute::class, 'group_id');
    }
}
