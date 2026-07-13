<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    protected $fillable = [
        'category_id', 'name', 'description', 'price',
        'image_url', 'is_available', 'is_signature', 'sort_order',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'is_signature' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
