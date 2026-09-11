<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpecificationAttribute extends Model
{
    protected $fillable = [
        'group_id', 'name', 'slug', 'type', 'is_required', 'is_filterable', 'sort_order',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'is_filterable' => 'boolean',
    ];

    public function group()
    {
        return $this->belongsTo(SpecificationGroup::class, 'group_id');
    }
}
