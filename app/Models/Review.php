<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = [
        'rid',
        'product_id',
        'product_name',
        'author',
        'rating',
        'title',
        'body',
        'date',
        'verified',
        'status',
    ];

    protected $casts = [
        'rating' => 'integer',
        'verified' => 'boolean',
    ];

    public function toReviewArray(): array
    {
        return [
            'id' => $this->rid,
            'productId' => $this->product_id,
            'productName' => $this->product_name,
            'author' => $this->author,
            'rating' => $this->rating,
            'title' => $this->title,
            'body' => $this->body,
            'date' => $this->date,
            'verified' => $this->verified,
            'status' => $this->status,
        ];
    }
}
